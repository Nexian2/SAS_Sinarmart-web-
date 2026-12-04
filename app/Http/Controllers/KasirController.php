<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

final class KasirController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $userId = (int) Auth::id();

        $statement = $pdo->prepare(
            "SELECT * FROM shift
             WHERE kasir_id = :kasir AND terkunci = 0 AND waktu_tutup IS NULL
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute(['kasir' => $userId]);
        $shift = $statement->fetch() ?: null;

        $products = [];
        $categories = [];
        $shiftStats = ['tunai' => 0, 'qris' => 0, 'transfer' => 0, 'jumlah' => 0, 'total' => 0];

        if ($shift) {
            $products = $pdo->query(
                "SELECT kode, nama, kategori, satuan, harga_jual, stok, stok_minimum
                 FROM barang
                 WHERE aktif = 1
                 ORDER BY nama ASC"
            )->fetchAll();

            $categories = $pdo->query(
                "SELECT DISTINCT kategori FROM barang WHERE aktif = 1 ORDER BY kategori ASC"
            )->fetchAll(PDO::FETCH_COLUMN);

            $statement = $pdo->prepare(
                "SELECT COALESCE(SUM(CASE WHEN metode_bayar = 'tunai' THEN total ELSE 0 END), 0) AS tunai,
                        COALESCE(SUM(CASE WHEN metode_bayar = 'qris' THEN total ELSE 0 END), 0) AS qris,
                        COALESCE(SUM(CASE WHEN metode_bayar = 'transfer' THEN total ELSE 0 END), 0) AS transfer,
                        COUNT(*) AS jumlah,
                        COALESCE(SUM(total), 0) AS total
                 FROM transaksi
                 WHERE shift_id = :shift AND status = 'lunas'"
            );
            $statement->execute(['shift' => $shift['id']]);
            $shiftStats = array_merge($shiftStats, $statement->fetch() ?: []);
        }

        $statement = $pdo->prepare(
            "SELECT t.id, t.no_transaksi, t.waktu, t.total, t.metode_bayar, t.status
             FROM transaksi t
             WHERE t.shift_id = :shift
             ORDER BY t.waktu DESC LIMIT 5"
        );
        $statement->execute(['shift' => $shift['id'] ?? 0]);
        $recentTransactions = $statement->fetchAll();

        $this->render('kasir.pos', [
            'title'              => 'Kasir — Sinar Mart',
            'shift'              => $shift,
            'products'           => $products,
            'categories'         => $categories,
            'shiftStats'         => $shiftStats,
            'recentTransactions' => $recentTransactions,
            'checkoutToken'      => bin2hex(random_bytes(24)),
        ]);
    }

    public function checkout(): void
    {
        $pdo = Database::connection();
        $isAjax = $this->expectsJson();

        try {
            $transactionId = Database::transaction(function (PDO $pdo) use ($isAjax): int {
                $userId = (int) Auth::id();

                $statement = $pdo->prepare(
                    "SELECT * FROM shift
                     WHERE kasir_id = :kasir AND terkunci = 0 AND waktu_tutup IS NULL
                     ORDER BY id DESC LIMIT 1 FOR UPDATE"
                );
                $statement->execute(['kasir' => $userId]);
                $shift = $statement->fetch();

                if (!$shift) {
                    throw new RuntimeException('Shift kasir belum dibuka atau sudah ditutup');
                }

                $rawItems = json_decode((string) $this->input('items', '[]'), true);
                if (!is_array($rawItems) || $rawItems === []) {
                    throw new RuntimeException('Keranjang masih kosong');
                }

                $quantities = [];
                foreach ($rawItems as $rawItem) {
                    if (!is_array($rawItem)) {
                        continue;
                    }

                    $kode = trim((string) ($rawItem['kode'] ?? ''));
                    $jumlah = (int) ($rawItem['jumlah'] ?? 0);

                    if ($kode === '' || $jumlah <= 0) {
                        continue;
                    }

                    $quantities[$kode] = ($quantities[$kode] ?? 0) + $jumlah;
                }

                if ($quantities === []) {
                    throw new RuntimeException('Tidak ada barang valid di keranjang');
                }

                $method = (string) $this->input('metode_bayar', 'tunai');
                if (!in_array($method, ['tunai', 'qris', 'transfer'], true)) {
                    throw new RuntimeException('Metode pembayaran tidak valid');
                }

                $reference = trim((string) $this->input('referensi_bayar', ''));
                if ($method !== 'tunai') {
                    if ($reference === '') {
                        throw new RuntimeException('Nomor referensi pembayaran non-tunai harus diisi');
                    }
                    if (strlen($reference) < 3 || strlen($reference) > 100) {
                        throw new RuntimeException('Nomor referensi harus 3-100 karakter');
                    }
                } else {
                    $reference = '';
                }

                $items = [];
                $subtotal = 0.0;
                $lockProduct = $pdo->prepare(
                    'SELECT kode, nama, harga_jual, harga_beli, stok, aktif
                     FROM barang WHERE kode = :kode FOR UPDATE'
                );

                foreach ($quantities as $kode => $jumlah) {
                    $lockProduct->execute(['kode' => $kode]);
                    $product = $lockProduct->fetch();

                    if (!$product || (int) $product['aktif'] !== 1) {
                        throw new RuntimeException('Barang ' . $kode . ' tidak aktif atau tidak ditemukan');
                    }

                    if ((int) $product['stok'] < $jumlah) {
                        throw new RuntimeException(
                            'Jumlah melebihi stok yang tersedia untuk ' . $product['nama'] .
                            ' (tersisa ' . (int) $product['stok'] . ')'
                        );
                    }

                    $lineTotal = (float) $product['harga_jual'] * $jumlah;
                    $subtotal += $lineTotal;
                    $items[] = [
                        'kode'         => $product['kode'],
                        'nama'         => $product['nama'],
                        'jumlah'       => $jumlah,
                        'harga_satuan' => (float) $product['harga_jual'],
                        'harga_beli'   => (float) $product['harga_beli'],
                        'subtotal'     => $lineTotal,
                    ];
                }

                $subtotal = round($subtotal, 2);
                $discount = $subtotal > 100000 ? round($subtotal * 0.05, 2) : 0.0;
                $total = round($subtotal - $discount, 2);

                if ($method === 'tunai') {
                    $nominalRaw = preg_replace('/[^0-9]/', '', (string) $this->input('nominal_bayar', '0'));
                    $nominal = (float) ($nominalRaw === '' ? 0 : $nominalRaw);
                } else {
                    $nominal = $total;
                }

                if ($nominal < $total) {
                    throw new RuntimeException(
                        'Nominal pembayaran kurang dari total belanja (' . rupiah($total) . ')'
                    );
                }

                $change = round($nominal - $total, 2);
                $idempotencyKey = (string) $this->input('kunci_idempoten', '');

                if (
                    strlen($idempotencyKey) < 8
                    || strlen($idempotencyKey) > 64
                    || !preg_match('/^[A-Za-z0-9\-_.]+$/', $idempotencyKey)
                ) {
                    throw new RuntimeException('Kunci idempoten tidak valid. Muat ulang halaman kasir');
                }

                $existing = $pdo->prepare('SELECT id FROM transaksi WHERE kunci_idempoten = :kunci LIMIT 1');
                $existing->execute(['kunci' => $idempotencyKey]);
                $existingId = $existing->fetchColumn();

                if ($existingId !== false) {
                    return (int) $existingId;
                }

                $dateKey = date('Ymd');
                $last = $pdo->prepare(
                    "SELECT no_transaksi FROM transaksi
                     WHERE no_transaksi LIKE :prefix
                     ORDER BY id DESC LIMIT 1 FOR UPDATE"
                );
                $last->execute(['prefix' => 'TRX-' . $dateKey . '-%']);
                $lastNumber = $last->fetchColumn();
                $sequence = $lastNumber ? ((int) substr((string) $lastNumber, -4)) + 1 : 1;
                $noTransaksi = 'TRX-' . $dateKey . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

                $insert = $pdo->prepare(
                    'INSERT INTO transaksi
                     (no_transaksi, kunci_idempoten, shift_id, waktu, subtotal, diskon, total,
                      metode_bayar, nominal_bayar, referensi_bayar, kembalian, status)
                     VALUES (:no, :kunci, :shift, :waktu, :subtotal, :diskon, :total,
                             :metode, :nominal, :referensi, :kembalian, :status)'
                );
                $insert->execute([
                    'no'         => $noTransaksi,
                    'kunci'      => $idempotencyKey,
                    'shift'      => $shift['id'],
                    'waktu'      => date('Y-m-d H:i:s'),
                    'subtotal'   => $subtotal,
                    'diskon'     => $discount,
                    'total'      => $total,
                    'metode'     => $method,
                    'nominal'    => $nominal,
                    'referensi'  => $reference !== '' ? $reference : null,
                    'kembalian'  => $change,
                    'status'     => 'lunas',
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

                return $transactionId;
            });
        } catch (RuntimeException $exception) {
            if ($isAjax) {
                $this->json(['ok' => false, 'message' => $exception->getMessage()], 422);
            }
            $this->flash('danger', $exception->getMessage());
            $this->redirect('kasir');
        } catch (PDOException $exception) {
            $message = config('app.debug') ? $exception->getMessage() : 'Transaksi gagal disimpan. Stok mungkin tidak mencukupi';
            if ($isAjax) {
                $this->json(['ok' => false, 'message' => $message], 422);
            }
            $this->flash('danger', $message);
            $this->redirect('kasir');
        }

        if ($isAjax) {
            $this->json([
                'ok'       => true,
                'message'  => 'Pembayaran berhasil',
                'redirect' => url('kasir/struk/' . $transactionId),
            ]);
        }

        $this->flash('success', 'Pembayaran berhasil disimpan');
        $this->redirect('kasir/struk/' . $transactionId);
    }

    public function receipt(string $id): void
    {
        $pdo = Database::connection();
        $userId = (int) Auth::id();

        $statement = $pdo->prepare(
            "SELECT t.*, s.kasir_id, s.modal_awal, s.waktu_buka,
                    p.nama AS kasir, p.username
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             JOIN pengguna p ON p.id = s.kasir_id
             WHERE t.id = :id"
        );
        $statement->execute(['id' => $id]);
        $transaction = $statement->fetch();

        if (!$transaction) {
            $this->notFound('Transaksi tidak ditemukan');
        }

        if (Auth::role() === 'kasir' && (int) $transaction['kasir_id'] !== $userId) {
            http_response_code(403);
            \App\Core\View::render('errors.403', ['title' => 'Akses Ditolak']);
            return;
        }

        $statement = $pdo->prepare(
            "SELECT dt.*, b.nama, b.satuan
             FROM detail_transaksi dt
             JOIN barang b ON b.kode = dt.kode_barang
             WHERE dt.transaksi_id = :id
             ORDER BY dt.id ASC"
        );
        $statement->execute(['id' => $id]);
        $items = $statement->fetchAll();

        $this->render('kasir.struk', [
            'title'       => 'Struk ' . $transaction['no_transaksi'] . ' — Sinar Mart',
            'transaction' => $transaction,
            'items'       => $items,
        ], 'print');
    }
}