<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

final class ReturController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $isOwner = Auth::role() === 'pemilik';
        $status = (string) $this->query('status', 'semua');

        $conditions = [];
        $params = [];

        if (!$isOwner) {
            $conditions[] = 's.kasir_id = :kasir';
            $params['kasir'] = Auth::id();
        }

        if (in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $conditions[] = 'r.status = :status';
            $params['status'] = $status;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $statement = $pdo->prepare(
            "SELECT r.*, t.no_transaksi, t.waktu AS waktu_transaksi,
                    b.nama AS barang, b.satuan, b.harga_beli, b.harga_jual,
                    kasir.nama AS kasir, penyetuju.nama AS penyetuju,
                    (r.jumlah * b.harga_jual) AS nilai_retur,
                    (r.jumlah * b.harga_beli) AS nilai_rugi
             FROM retur r
             JOIN transaksi t ON t.id = r.transaksi_id
             JOIN shift s ON s.id = t.shift_id
             JOIN pengguna kasir ON kasir.id = s.kasir_id
             LEFT JOIN pengguna penyetuju ON penyetuju.id = r.disetujui_oleh
             JOIN barang b ON b.kode = r.kode_barang
             {$where}
             ORDER BY r.id DESC"
        );
        $statement->execute($params);
        $returns = $statement->fetchAll();

        $summarySql = "SELECT COUNT(*) AS total,
                              SUM(CASE WHEN r.status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
                              SUM(CASE WHEN r.status = 'disetujui' THEN 1 ELSE 0 END) AS disetujui,
                              COALESCE(SUM(CASE WHEN r.status = 'disetujui' AND r.layak_jual = 0 THEN r.jumlah * b.harga_beli ELSE 0 END), 0) AS kerugian
                       FROM retur r
                       JOIN transaksi t ON t.id = r.transaksi_id
                       JOIN shift s ON s.id = t.shift_id
                       JOIN barang b ON b.kode = r.kode_barang
                       {$where}";
        $summary = $pdo->prepare($summarySql);
        $summary->execute($params);
        $summaryData = $summary->fetch();

        $this->render('retur.index', [
            'title'   => 'Retur Barang — Sinar Mart',
            'returns' => $returns,
            'summary' => $summaryData,
            'filters' => ['status' => $status],
            'isOwner' => $isOwner,
        ]);
    }

    public function create(): void
    {
        $pdo = Database::connection();
        $isOwner = Auth::role() === 'pemilik';

        $params = ['batas' => $this->returThreshold($pdo)];
        $condition = '';

        if (!$isOwner) {
            $condition = ' AND s.kasir_id = :kasir';
            $params['kasir'] = Auth::id();
        }

        $statement = $pdo->prepare(
            "SELECT t.id, t.no_transaksi, t.waktu, t.total, p.nama AS kasir
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             JOIN pengguna p ON p.id = s.kasir_id
             WHERE t.status = 'lunas' AND t.waktu >= :batas
             {$condition}
             ORDER BY t.waktu DESC
             LIMIT 50"
        );
        $statement->execute($params);
        $transactions = $statement->fetchAll();

        $details = [];
        if ($transactions !== []) {
            $ids = array_column($transactions, 'id');
            $in = implode(',', array_fill(0, count($ids), '?'));

            $statement = $pdo->prepare(
                "SELECT dt.transaksi_id, dt.kode_barang, b.nama, b.satuan, dt.jumlah,
                        dt.harga_satuan,
                        COALESCE((SELECT SUM(r2.jumlah) FROM retur r2
                                  WHERE r2.transaksi_id = dt.transaksi_id
                                    AND r2.kode_barang = dt.kode_barang
                                    AND r2.status IN ('menunggu','disetujui')), 0) AS sudah_retur
                 FROM detail_transaksi dt
                 JOIN barang b ON b.kode = dt.kode_barang
                 WHERE dt.transaksi_id IN ({$in})
                 ORDER BY b.nama ASC"
            );
            $statement->execute($ids);

            foreach ($statement->fetchAll() as $row) {
                $sisa = (int) $row['jumlah'] - (int) $row['sudah_retur'];
                if ($sisa <= 0) {
                    continue;
                }

                $details[(int) $row['transaksi_id']][] = [
                    'kode'   => $row['kode_barang'],
                    'nama'   => $row['nama'],
                    'satuan' => $row['satuan'],
                    'jumlah' => $sisa,
                    'harga'  => (float) $row['harga_satuan'],
                ];
            }
        }

        // Hanya transaksi yang masih memiliki barang untuk diretur.
        $transactions = array_values(array_filter(
            $transactions,
            static fn (array $transaction): bool => isset($details[(int) $transaction['id']])
        ));

        $this->render('retur.create', [
            'title'        => 'Ajukan Retur — Sinar Mart',
            'transactions' => $transactions,
            'details'      => $details,
        ]);
    }

    public function store(): void
    {
        $pdo = Database::connection();
        $transactionId = (string) $this->input('transaksi_id', '');
        $kode = (string) $this->input('kode_barang', '');
        $jumlah = (int) $this->input('jumlah', 0);
        $alasan = trim((string) $this->input('alasan', ''));
        $tindakan = (string) $this->input('tindakan', 'uang_kembali');
        $layakJual = (int) $this->input('layak_jual', 0) === 1 ? 1 : 0;

        if (!in_array($tindakan, ['uang_kembali', 'tukar_barang'], true)) {
            $this->flash('danger', 'Tindakan retur tidak valid');
            $this->redirect('retur/create');
        }

        if (mb_strlen($alasan) < 5) {
            $this->flash('danger', 'Alasan retur harus diisi minimal 5 karakter');
            $this->redirect('retur/create');
        }

        try {
            $returnId = Database::transaction(function (PDO $pdo) use (
                $transactionId,
                $kode,
                $jumlah,
                $alasan,
                $tindakan,
                $layakJual
            ): int {
                $statement = $pdo->prepare(
                    "SELECT t.*, s.kasir_id
                     FROM transaksi t JOIN shift s ON s.id = t.shift_id
                     WHERE t.id = :id FOR UPDATE"
                );
                $statement->execute(['id' => $transactionId]);
                $transaction = $statement->fetch();

                if (!$transaction) {
                    throw new RuntimeException('Transaksi tidak ditemukan');
                }

                if (Auth::role() === 'kasir' && (int) $transaction['kasir_id'] !== (int) Auth::id()) {
                    throw new RuntimeException('Retur hanya bisa diajukan untuk transaksi dari shift sendiri');
                }

                if ($transaction['status'] !== 'lunas') {
                    throw new RuntimeException('Transaksi yang ditandai duplikat tidak bisa diretur');
                }

                // Retur maksimal 2 hari setelah pembelian.
                $threshold = $this->returThreshold($pdo);
                if (strtotime($transaction['waktu']) < strtotime($threshold)) {
                    throw new RuntimeException('Batas waktu retur 2 hari setelah pembelian sudah terlampaui');
                }

                $detail = $pdo->prepare(
                    "SELECT dt.*, b.nama
                     FROM detail_transaksi dt JOIN barang b ON b.kode = dt.kode_barang
                     WHERE dt.transaksi_id = :transaksi AND dt.kode_barang = :kode"
                );
                $detail->execute(['transaksi' => $transactionId, 'kode' => $kode]);
                $line = $detail->fetch();

                if (!$line) {
                    throw new RuntimeException('Barang tidak ditemukan di transaksi itu');
                }

                $returned = $pdo->prepare(
                    "SELECT COALESCE(SUM(jumlah), 0) FROM retur
                     WHERE transaksi_id = :transaksi AND kode_barang = :kode
                       AND status IN ('menunggu','disetujui')"
                );
                $returned->execute(['transaksi' => $transactionId, 'kode' => $kode]);
                $alreadyReturned = (int) $returned->fetchColumn();
                $remaining = (int) $line['jumlah'] - $alreadyReturned;

                if ($jumlah <= 0) {
                    throw new RuntimeException('Jumlah retur harus lebih dari 0');
                }

                if ($jumlah > $remaining) {
                    throw new RuntimeException('Jumlah retur melebihi sisa barang yang bisa diretur (' . $remaining . ')');
                }

                $sequence = (int) $pdo->query(
                    "SELECT COUNT(*) FROM retur WHERE no_retur LIKE 'RTR-" . date('Ymd') . "-%'"
                )->fetchColumn() + 1;
                $noRetur = 'RTR-' . date('Ymd') . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

                $check = $pdo->prepare('SELECT COUNT(*) FROM retur WHERE no_retur = :no');
                $check->execute(['no' => $noRetur]);
                if ((int) $check->fetchColumn() > 0) {
                    $noRetur = 'RTR-' . date('YmdHis') . '-' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
                }

                $insert = $pdo->prepare(
                    "INSERT INTO retur
                     (no_retur, transaksi_id, kode_barang, jumlah, alasan, tindakan, layak_jual, status)
                     VALUES (:no, :transaksi, :kode, :jumlah, :alasan, :tindakan, :layak, 'menunggu')"
                );
                $insert->execute([
                    'no'        => $noRetur,
                    'transaksi' => $transactionId,
                    'kode'      => $kode,
                    'jumlah'    => $jumlah,
                    'alasan'    => $alasan,
                    'tindakan'  => $tindakan,
                    'layak'     => $layakJual,
                ]);

                $returnId = (int) $pdo->lastInsertId();

                $pdo->prepare(
                    "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                     VALUES (:pengguna, 'retur', 'AJUKAN_RETUR', NULL, :baru, :alasan)"
                )->execute([
                    'pengguna' => Auth::id(),
                    'baru'     => $noRetur . ' — ' . $kode . ' x' . $jumlah,
                    'alasan'   => $transaction['no_transaksi'] . ': ' . $alasan,
                ]);

                return $returnId;
            });
        } catch (RuntimeException $exception) {
            $this->flash('danger', $exception->getMessage());
            $this->redirect('retur/create');
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal mengajukan retur: ' . (config('app.debug') ? $exception->getMessage() : 'kesalahan database'));
            $this->redirect('retur/create');
        }

        $this->flash('success', 'Pengajuan retur berhasil dicatat dan menunggu persetujuan pemilik');
        $this->redirect('retur');
    }

    /**
     * Batas bawah waktu transaksi yang masih boleh diretur: 2 hari sebelum
     * titik acuan. Titik acuan memakai waktu sekarang, atau transaksi
     * terbaru bila data contoh bertanggal di depan jam sistem.
     */
    private function returThreshold(PDO $pdo): string
    {
        $anchor = $pdo->query(
            'SELECT GREATEST(NOW(), COALESCE(MAX(waktu), NOW())) FROM transaksi'
        )->fetchColumn();

        return date('Y-m-d H:i:s', strtotime((string) $anchor . ' -2 days'));
    }

    public function verify(string $id): void
    {
        $action = (string) $this->input('aksi', 'setuju');
        $reason = trim((string) $this->input('alasan', ''));

        if (!in_array($action, ['setuju', 'tolak'], true)) {
            $this->flash('danger', 'Aksi retur tidak valid');
            $this->redirect('retur');
        }

        $pdo = Database::connection();

        try {
            [$status, $layakJual, $jumlah, $barang, $loss] = Database::transaction(
                function (PDO $pdo) use ($id, $action, $reason): array {
                    $statement = $pdo->prepare(
                        "SELECT r.*, t.no_transaksi, t.waktu AS waktu_transaksi,
                                b.nama, b.harga_beli, b.harga_jual
                         FROM retur r
                         JOIN transaksi t ON t.id = r.transaksi_id
                         JOIN barang b ON b.kode = r.kode_barang
                         WHERE r.id = :id FOR UPDATE"
                    );
                    $statement->execute(['id' => $id]);
                    $return = $statement->fetch();

                    if (!$return) {
                        throw new RuntimeException('Retur tidak ditemukan');
                    }

                    if ($return['status'] !== 'menunggu') {
                        throw new RuntimeException('Retur ini sudah diverifikasi');
                    }

                    if ($action === 'tolak') {
                        $pdo->prepare(
                            "UPDATE retur SET status = 'ditolak', disetujui_oleh = :pengguna WHERE id = :id"
                        )->execute(['pengguna' => Auth::id(), 'id' => $id]);

                        $pdo->prepare(
                            "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                             VALUES (:pengguna, 'retur', 'TOLAK_RETUR', 'menunggu', 'ditolak', :alasan)"
                        )->execute([
                            'pengguna' => Auth::id(),
                            'alasan'   => $return['no_retur'] . ': ' . ($reason !== '' ? $reason : 'Retur ditolak pemilik'),
                        ]);

                        return ['ditolak', (int) $return['layak_jual'], (int) $return['jumlah'], $return['nama'], 0.0];
                    }

                    if (strtotime($return['waktu_transaksi']) < strtotime($this->returThreshold($pdo))) {
                        throw new RuntimeException('Retur melewati batas 2 hari dan tidak bisa disetujui');
                    }

                    $layak = (int) $return['layak_jual'];
                    $loss = 0.0;

                    if ($layak === 1) {
                        $pdo->prepare('UPDATE barang SET stok = stok + :jumlah WHERE kode = :kode')
                            ->execute(['jumlah' => (int) $return['jumlah'], 'kode' => $return['kode_barang']]);
                    } else {
                        $loss = (float) $return['harga_beli'] * (int) $return['jumlah'];
                    }

                    $pdo->prepare(
                        "UPDATE retur SET status = 'disetujui', disetujui_oleh = :pengguna WHERE id = :id"
                    )->execute(['pengguna' => Auth::id(), 'id' => $id]);

                    $pdo->prepare(
                        "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                         VALUES (:pengguna, 'retur', 'SETUJUI_RETUR', 'menunggu', 'disetujui', :alasan)"
                    )->execute([
                        'pengguna' => Auth::id(),
                        'alasan'   => $return['no_retur'] . ': ' .
                            ($layak === 1
                                ? '+' . (int) $return['jumlah'] . ' unit kembali ke stok layak jual'
                                : 'barang rusak, kerugian ' . rupiah($loss)) .
                            ($reason !== '' ? ' — ' . $reason : ''),
                    ]);

                    return ['disetujui', $layak, (int) $return['jumlah'], $return['nama'], $loss];
                }
            );
        } catch (RuntimeException $exception) {
            $this->flash('danger', $exception->getMessage());
            $this->redirect('retur');
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal memproses retur: ' . (config('app.debug') ? $exception->getMessage() : 'kesalahan database'));
            $this->redirect('retur');
        }

        if ($status === 'disetujui') {
            if ($layakJual === 1) {
                $this->flash('success', 'Retur disetujui. ' . $jumlah . ' ' . $barang . ' kembali ke stok layak jual');
            } else {
                $this->flash('warning', 'Retur disetujui. ' . $jumlah . ' ' . $barang . ' dicatat sebagai kerugian ' . rupiah($loss));
            }
        } else {
            $this->flash('warning', 'Pengajuan retur ditolak');
        }

        $this->redirect('retur');
    }
}