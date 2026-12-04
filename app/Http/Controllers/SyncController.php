<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;
use Throwable;

final class SyncController extends Controller
{
    /**
     * Sinkronisasi transaksi offline dari aplikasi desktop (PBTG) ke web.
     *
     * Endpoint: POST /api/sinkronisasi
     * Header  : X-Sync-Key: <SYNC_API_KEY>
     *
     * Body JSON:
     * {
     *   "transaksi": [
     *     {
     *       "kunci_idempoten": "KUNCI-RINA-0007",
     *       "no_transaksi": "TRX-20261205-0007",
     *       "shift_id": 1,
     *       "kasir": "rina",
     *       "waktu": "2026-12-05 10:15:00",
     *       "metode_bayar": "tunai",
     *       "referensi_bayar": "",
     *       "nominal_bayar": 120000,
     *       "items": [{"kode": "BRG-001", "jumlah": 5}]
     *     }
     *   ]
     * }
     */
    public function store(): void
    {
        $token = (string) (request()->header('X-Sync-Key') ?? $this->input('token', ''));
        $expected = (string) env('SYNC_API_KEY', 'sinar-mart-sync-2026');

        if ($token === '' || !hash_equals($expected, $token)) {
            $this->json([
                'ok'      => false,
                'message' => 'Token sinkronisasi tidak valid',
            ], 401);
        }

        $payload = request()->json()->all();
        if ($payload === []) {
            $payload = request()->all();
        }

        $transactions = $payload['transaksi'] ?? $payload['transactions'] ?? null;

        if ($transactions === null && isset($payload['kunci_idempoten'])) {
            $transactions = [$payload];
        }

        if (!is_array($transactions) || $transactions === []) {
            $this->json([
                'ok'      => false,
                'message' => 'Payload harus berisi array "transaksi" minimal satu baris',
            ], 422);
        }

        $results = [];
        $saved = 0;
        $duplicates = 0;
        $failed = 0;

        foreach (array_values($transactions) as $index => $transaction) {
            if (!is_array($transaction)) {
                $results[] = [
                    'index'   => $index,
                    'status'  => 'gagal',
                    'message' => 'Format transaksi tidak valid',
                ];
                $failed++;
                continue;
            }

            try {
                $result = Database::transaction(
                    fn (PDO $pdo): array => $this->syncOne($pdo, $transaction)
                );

                $results[] = array_merge(['index' => $index], $result);

                if (($result['status'] ?? '') === 'tersimpan') {
                    $saved++;
                } else {
                    $duplicates++;
                }
            } catch (PDOException $exception) {
                $failed++;
                $results[] = [
                    'index'   => $index,
                    'status'  => 'gagal',
                    'message' => config('app.debug')
                        ? $exception->getMessage()
                        : 'Transaksi gagal disinkronkan karena kesalahan database',
                ];
            } catch (Throwable $exception) {
                $failed++;
                $results[] = [
                    'index'   => $index,
                    'status'  => 'gagal',
                    'message' => $exception->getMessage(),
                ];
            }
        }

        $this->json([
            'ok'         => $failed === 0,
            'message'    => $failed === 0
                ? ($duplicates > 0
                    ? 'Sinkronisasi selesai. Transaksi duplikat otomatis dilewati'
                    : 'Sinkronisasi selesai. Semua transaksi berhasil diproses')
                : 'Sinkronisasi selesai dengan sebagian transaksi gagal',
            'diterima'   => count($transactions),
            'tersimpan'  => $saved,
            'duplikat'   => $duplicates,
            'gagal'      => $failed,
            'hasil'      => $results,
        ], $failed === 0 ? 200 : 207);
    }

    /**
     * @return array{status: string, id?: int, no_transaksi?: string, message: string}
     */
    private function syncOne(PDO $pdo, array $payload): array
    {
        $key = trim((string) ($payload['kunci_idempoten'] ?? $payload['kunci'] ?? ''));
        $noTransaksi = strtoupper(trim((string) ($payload['no_transaksi'] ?? '')));

        if ($key === '' && $noTransaksi === '') {
            throw new \RuntimeException('kunci_idempoten atau no_transaksi harus diisi');
        }

        if ($key !== '' && (
            strlen($key) < 8
            || strlen($key) > 64
            || !preg_match('/^[A-Za-z0-9\-_.]+$/', $key)
        )) {
            throw new \RuntimeException('Format kunci_idempoten tidak valid (8-64 karakter)');
        }

        // Idempotensi: kunci atau nomor transaksi yang sudah ada tidak disimpan ulang.
        $existing = null;
        if ($key !== '') {
            $statement = $pdo->prepare(
                'SELECT id, no_transaksi FROM transaksi WHERE kunci_idempoten = :kunci LIMIT 1'
            );
            $statement->execute(['kunci' => $key]);
            $existing = $statement->fetch() ?: null;
        }

        if ($existing === null && $noTransaksi !== '') {
            $statement = $pdo->prepare(
                'SELECT id, no_transaksi FROM transaksi WHERE no_transaksi = :no LIMIT 1'
            );
            $statement->execute(['no' => $noTransaksi]);
            $existing = $statement->fetch() ?: null;
        }

        if ($existing !== null) {
            return [
                'status'       => 'duplikat',
                'id'           => (int) $existing['id'],
                'no_transaksi' => $existing['no_transaksi'],
                'message'      => 'Transaksi sudah ada di web; sinkronisasi dilewati agar tidak duplikat',
            ];
        }

        $rawItems = $payload['items'] ?? $payload['detail'] ?? [];
        if (!is_array($rawItems) || $rawItems === []) {
            throw new \RuntimeException('Transaksi harus punya minimal satu item');
        }

        $shift = $this->resolveShift($pdo, $payload);
        $method = (string) ($payload['metode_bayar'] ?? 'tunai');
        if (!in_array($method, ['tunai', 'qris', 'transfer'], true)) {
            throw new \RuntimeException('Metode pembayaran tidak valid');
        }

        $reference = trim((string) ($payload['referensi_bayar'] ?? ''));
        if ($method !== 'tunai' && $reference === '') {
            throw new \RuntimeException('Referensi pembayaran non-tunai harus diisi');
        }

        $items = [];
        $subtotal = 0.0;
        $lockProduct = $pdo->prepare(
            'SELECT kode, nama, harga_jual, harga_beli, stok, aktif
             FROM barang WHERE kode = :kode FOR UPDATE'
        );

        foreach ($rawItems as $rawItem) {
            if (!is_array($rawItem)) {
                continue;
            }

            $kode = trim((string) ($rawItem['kode'] ?? $rawItem['kode_barang'] ?? ''));
            $jumlah = (int) ($rawItem['jumlah'] ?? 0);

            if ($kode === '' || $jumlah <= 0) {
                continue;
            }

            $lockProduct->execute(['kode' => $kode]);
            $product = $lockProduct->fetch();

            if (!$product || (int) $product['aktif'] !== 1) {
                throw new \RuntimeException('Barang ' . $kode . ' tidak aktif atau tidak ditemukan');
            }

            if ((int) $product['stok'] < $jumlah) {
                throw new \RuntimeException(
                    'Stok ' . $product['nama'] . ' tidak mencukupi (tersisa ' . (int) $product['stok'] . ')'
                );
            }

            $hargaSatuan = isset($rawItem['harga_satuan']) && is_numeric($rawItem['harga_satuan'])
                ? (float) $rawItem['harga_satuan']
                : (float) $product['harga_jual'];

            $lineTotal = round($hargaSatuan * $jumlah, 2);
            $subtotal += $lineTotal;

            $items[] = [
                'kode'         => $product['kode'],
                'jumlah'       => $jumlah,
                'harga_satuan' => $hargaSatuan,
                'harga_beli'   => (float) $product['harga_beli'],
            ];
        }

        if ($items === []) {
            throw new \RuntimeException('Tidak ada item valid di transaksi');
        }

        $subtotal = round($subtotal, 2);
        $discount = isset($payload['diskon']) && is_numeric($payload['diskon'])
            ? round((float) $payload['diskon'], 2)
            : ($subtotal > 100000 ? round($subtotal * 0.05, 2) : 0.0);
        $total = isset($payload['total']) && is_numeric($payload['total'])
            ? round((float) $payload['total'], 2)
            : round($subtotal - $discount, 2);

        if ($total < 0 || $discount < 0) {
            throw new \RuntimeException('Nilai transaksi tidak valid');
        }

        $nominal = isset($payload['nominal_bayar']) && is_numeric($payload['nominal_bayar'])
            ? round((float) $payload['nominal_bayar'], 2)
            : $total;

        if ($nominal < $total) {
            throw new \RuntimeException('Nominal pembayaran kurang dari total belanja');
        }

        $change = round($nominal - $total, 2);
        $status = (string) ($payload['status'] ?? 'lunas');
        if (!in_array($status, ['lunas', 'diduga_duplikat'], true)) {
            $status = 'lunas';
        }

        if ($noTransaksi === '' || !preg_match('/^TRX-\d{8}-\d{4}$/', $noTransaksi)) {
            $noTransaksi = $this->nextNumber($pdo);
        }

        if ($key === '') {
            $key = 'SYNC-' . strtoupper(bin2hex(random_bytes(8)));
        }

        $waktu = (string) ($payload['waktu'] ?? '');
        $timestamp = strtotime($waktu);
        if ($timestamp === false) {
            $timestamp = time();
        }

        $insert = $pdo->prepare(
            'INSERT INTO transaksi
             (no_transaksi, kunci_idempoten, shift_id, waktu, subtotal, diskon, total,
              metode_bayar, nominal_bayar, referensi_bayar, kembalian, status)
             VALUES (:no, :kunci, :shift, :waktu, :subtotal, :diskon, :total,
                     :metode, :nominal, :referensi, :kembalian, :status)'
        );
        $insert->execute([
            'no'         => $noTransaksi,
            'kunci'      => $key,
            'shift'      => $shift['id'],
            'waktu'      => date('Y-m-d H:i:s', $timestamp),
            'subtotal'   => $subtotal,
            'diskon'     => $discount,
            'total'      => $total,
            'metode'     => $method,
            'nominal'    => $nominal,
            'referensi'  => $reference !== '' ? $reference : null,
            'kembalian'  => $change,
            'status'     => $status,
        ]);

        $transactionId = (int) $pdo->lastInsertId();

        $detail = $pdo->prepare(
            'INSERT INTO detail_transaksi
             (transaksi_id, kode_barang, jumlah, harga_satuan, harga_beli)
             VALUES (:transaksi, :kode, :jumlah, :harga_satuan, :harga_beli)'
        );

        foreach ($items as $item) {
            $detail->execute([
                'transaksi'    => $transactionId,
                'kode'         => $item['kode'],
                'jumlah'       => $item['jumlah'],
                'harga_satuan' => $item['harga_satuan'],
                'harga_beli'   => $item['harga_beli'],
            ]);
        }

        $pdo->prepare(
            "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
             VALUES (:pengguna, 'transaksi', 'SINKRON_OFFLINE', NULL, :baru, :alasan)"
        )->execute([
            'pengguna' => $shift['kasir_id'],
            'baru'     => $noTransaksi,
            'alasan'   => 'Sinkronisasi offline-to-online dari desktop; kunci idempoten ' . $key,
        ]);

        return [
            'status'       => 'tersimpan',
            'id'           => $transactionId,
            'no_transaksi' => $noTransaksi,
            'message'      => 'Transaksi berhasil disinkronkan tanpa duplikasi',
        ];
    }

    /**
     * @return array{id: int, kasir_id: int}
     */
    private function resolveShift(PDO $pdo, array $payload): array
    {
        $shiftId = (int) ($payload['shift_id'] ?? 0);

        if ($shiftId > 0) {
            $statement = $pdo->prepare('SELECT id, kasir_id FROM shift WHERE id = :id');
            $statement->execute(['id' => $shiftId]);
            $shift = $statement->fetch();

            if (!$shift) {
                throw new \RuntimeException('Shift ' . $shiftId . ' tidak ditemukan di server web');
            }

            return $shift;
        }

        $kasir = trim((string) ($payload['kasir'] ?? $payload['username'] ?? ''));
        if ($kasir === '') {
            throw new \RuntimeException('shift_id atau username kasir harus disertakan');
        }

        $statement = $pdo->prepare(
            "SELECT s.id, s.kasir_id
             FROM shift s
             JOIN pengguna p ON p.id = s.kasir_id
             WHERE p.username = :kasir
             ORDER BY s.waktu_buka DESC
             LIMIT 1"
        );
        $statement->execute(['kasir' => $kasir]);
        $shift = $statement->fetch();

        if (!$shift) {
            throw new \RuntimeException('Kasir ' . $kasir . ' belum memiliki shift di server web');
        }

        return $shift;
    }

    private function nextNumber(PDO $pdo): string
    {
        $dateKey = date('Ymd');
        $statement = $pdo->prepare(
            "SELECT no_transaksi FROM transaksi
             WHERE no_transaksi LIKE :prefix
             ORDER BY id DESC LIMIT 1 FOR UPDATE"
        );
        $statement->execute(['prefix' => 'TRX-' . $dateKey . '-%']);
        $last = $statement->fetchColumn();
        $sequence = $last ? ((int) substr((string) $last, -4)) + 1 : 1;

        return 'TRX-' . $dateKey . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}