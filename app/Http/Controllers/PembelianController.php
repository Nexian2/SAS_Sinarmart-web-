<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

final class PembelianController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $status = (string) $this->query('status', 'semua');
        $search = (string) $this->query('q', '');

        $conditions = [];
        $params = [];

        if (in_array($status, ['menunggu_penerimaan', 'diterima', 'dibatalkan'], true)) {
            $conditions[] = 'po.status = :status';
            $params['status'] = $status;
        }

        if ($search !== '') {
            $conditions[] = '(po.no_po LIKE :search OR pm.nama LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $statement = $pdo->prepare(
            "SELECT po.*, pm.nama AS pemasok, pengguna.nama AS pembuat,
                    (SELECT COUNT(*) FROM detail_pesanan_pembelian d WHERE d.po_id = po.id) AS jumlah_baris,
                    (SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_pesanan_pembelian d WHERE d.po_id = po.id) AS total_unit,
                    (SELECT COALESCE(SUM(d.jumlah * d.harga_beli), 0)
                       FROM detail_pesanan_pembelian d WHERE d.po_id = po.id) AS nilai
             FROM pesanan_pembelian po
             JOIN pemasok pm ON pm.id = po.pemasok_id
             JOIN pengguna ON pengguna.id = po.dibuat_oleh
             {$where}
             ORDER BY po.tanggal DESC, po.id DESC"
        );
        $statement->execute($params);
        $orders = $statement->fetchAll();

        $summary = ['total' => 0, 'menunggu_penerimaan' => 0, 'diterima' => 0, 'dibatalkan' => 0];
        foreach ($pdo->query("SELECT status, COUNT(*) AS n FROM pesanan_pembelian GROUP BY status")->fetchAll() as $row) {
            $summary['total'] += (int) $row['n'];
            $summary[$row['status']] = (int) $row['n'];
        }

        $suggestions = $pdo->query(
            "SELECT kode, nama, satuan, stok, stok_minimum,
                    GREATEST(stok_minimum * 2 - stok, 1) AS saran
             FROM barang
             WHERE aktif = 1 AND stok <= stok_minimum
             ORDER BY (stok_minimum - stok) DESC, nama ASC"
        )->fetchAll();

        $this->render('pembelian.index', [
            'title'       => 'Pengadaan PO — Sinar Mart',
            'orders'      => $orders,
            'summary'     => $summary,
            'suggestions' => $suggestions,
            'filters'     => ['status' => $status, 'q' => $search],
        ]);
    }

    public function create(): void
    {
        $pdo = Database::connection();
        $suppliers = $pdo->query('SELECT id, nama, kontak FROM pemasok ORDER BY nama ASC')->fetchAll();
        $products = $pdo->query(
            'SELECT kode, nama, satuan, harga_beli, stok, stok_minimum
             FROM barang WHERE aktif = 1 ORDER BY nama ASC'
        )->fetchAll();

        $suggestions = $pdo->query(
            "SELECT kode, nama, satuan, stok, stok_minimum,
                    GREATEST(stok_minimum * 2 - stok, 1) AS saran
             FROM barang
             WHERE aktif = 1 AND stok <= stok_minimum
             ORDER BY (stok_minimum - stok) DESC, nama ASC"
        )->fetchAll();

        // P2b: buat PO langsung dari daftar stok di bawah minimum.
        // Contoh: pembelian/create?barang=B005&jumlah=16
        $prefill = [];
        $prefillCode = trim((string) $this->query('barang', ''));
        if ($prefillCode !== '') {
            $prefillQty = (int) $this->query('jumlah', 0);
            if ($prefillQty <= 0) {
                foreach ($suggestions as $suggestion) {
                    if ($suggestion['kode'] === $prefillCode) {
                        $prefillQty = (int) $suggestion['saran'];
                        break;
                    }
                }
            }
            $prefill[] = [
                'kode'   => $prefillCode,
                'jumlah' => (string) max(1, $prefillQty),
            ];
        }

        $this->render('pembelian.create', [
            'title'       => 'Buat Pengadaan PO — Sinar Mart',
            'suppliers'   => $suppliers,
            'products'    => $products,
            'suggestions' => $suggestions,
            'prefill'     => $prefill,
            'suggested'   => $this->nextNumber($pdo),
            'today'       => date('Y-m-d'),
        ]);
    }

    public function store(): void
    {
        $pdo = Database::connection();

        $pemasokId = (string) $this->input('pemasok_id', '');
        $tanggal = (string) $this->input('tanggal', date('Y-m-d'));
        $catatan = trim((string) $this->input('catatan', ''));
        $kodeBarang = $_POST['kode_barang'] ?? [];
        $jumlah = $_POST['jumlah'] ?? [];

        $errors = [];

        $checkSupplier = $pdo->prepare('SELECT COUNT(*) FROM pemasok WHERE id = :id');
        $checkSupplier->execute(['id' => $pemasokId]);
        if ((int) $checkSupplier->fetchColumn() === 0) {
            $errors[] = 'Pemasok tidak valid';
        }

        [$validDate] = $this->validateDate($tanggal);
        if (!$validDate) {
            $errors[] = 'Tanggal pesanan tidak valid';
        }

        if (!is_array($kodeBarang) || count($kodeBarang) === 0) {
            $errors[] = 'Pesan minimal satu barang';
        }

        $items = [];
        $seen = [];

        if (is_array($kodeBarang)) {
            foreach ($kodeBarang as $index => $kode) {
                $kode = trim((string) $kode);
                if ($kode === '') {
                    continue;
                }

                $qty = (int) ($jumlah[$index] ?? 0);

                if (isset($seen[$kode])) {
                    $errors[] = 'Barang yang sama tidak boleh dipesan dua kali';
                }
                $seen[$kode] = true;

                if ($qty <= 0) {
                    $errors[] = 'Jumlah pesanan tiap barang harus lebih dari 0';
                }

                $productStatement = $pdo->prepare('SELECT kode, nama, harga_beli FROM barang WHERE kode = :kode AND aktif = 1');
                $productStatement->execute(['kode' => $kode]);
                $product = $productStatement->fetch();

                if (!$product) {
                    $errors[] = 'Barang ' . $kode . ' tidak ditemukan atau nonaktif';
                    continue;
                }

                $items[] = [
                    'kode'     => $kode,
                    'nama'     => $product['nama'],
                    'jumlah'   => $qty,
                    'harga'    => (float) $product['harga_beli'],
                ];
            }
        }

        if ($items === []) {
            $errors[] = 'Pesan minimal satu barang';
        }

        if ($errors !== []) {
            foreach (array_unique($errors) as $error) {
                $this->flash('danger', $error);
            }
            $this->rememberOld($_POST);
            $this->redirect('pembelian/create');
        }

        try {
            $poId = Database::transaction(function (PDO $pdo) use ($pemasokId, $tanggal, $catatan, $items): int {
                $number = $this->nextNumber($pdo);
                $totalUnit = array_sum(array_column($items, 'jumlah'));
                $totalValue = 0.0;
                foreach ($items as $item) {
                    $totalValue += $item['harga'] * $item['jumlah'];
                }

                $insert = $pdo->prepare(
                    'INSERT INTO pesanan_pembelian (no_po, pemasok_id, tanggal, status, catatan, dibuat_oleh)
                     VALUES (:no, :pemasok, :tanggal, :status, :catatan, :pembuat)'
                );
                $insert->execute([
                    'no'       => $number,
                    'pemasok'  => $pemasokId,
                    'tanggal'  => $tanggal,
                    'status'   => 'menunggu_penerimaan',
                    'catatan'  => $catatan !== '' ? $catatan : null,
                    'pembuat'  => Auth::id(),
                ]);

                $poId = (int) $pdo->lastInsertId();
                $detail = $pdo->prepare(
                    'INSERT INTO detail_pesanan_pembelian (po_id, kode_barang, jumlah, harga_beli)
                     VALUES (:po, :kode, :jumlah, :harga)'
                );

                foreach ($items as $item) {
                    $detail->execute([
                        'po'     => $poId,
                        'kode'   => $item['kode'],
                        'jumlah' => $item['jumlah'],
                        'harga'  => $item['harga'],
                    ]);
                }

                $pdo->prepare(
                    "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                     VALUES (:pengguna, 'pesanan_pembelian', 'BUAT_PO', NULL, :baru, :alasan)"
                )->execute([
                    'pengguna' => Auth::id(),
                    'baru'     => $number . ' - ' . $totalUnit . ' unit - ' . rupiah($totalValue),
                    'alasan'   => 'PO dibuat dan menunggu penerimaan barang',
                ]);

                return $poId;
            });
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal menyimpan pengadaan PO: ' . $this->safeMessage($exception));
            $this->rememberOld($_POST);
            $this->redirect('pembelian/create');
        }

        $this->flash('success', 'Pesanan pembelian berhasil dibuat dan menunggu penerimaan barang');
        $this->redirect('pembelian/' . $poId);
    }

    public function show(string $id): void
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            "SELECT po.*, pm.nama AS pemasok, pm.kontak, pengguna.nama AS pembuat
             FROM pesanan_pembelian po
             JOIN pemasok pm ON pm.id = po.pemasok_id
             JOIN pengguna ON pengguna.id = po.dibuat_oleh
             WHERE po.id = :id"
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();

        if (!$order) {
            $this->notFound('Pesanan pembelian tidak ditemukan');
        }

        $statement = $pdo->prepare(
            "SELECT d.*, b.nama, b.satuan, b.stok
             FROM detail_pesanan_pembelian d
             JOIN barang b ON b.kode = d.kode_barang
             WHERE d.po_id = :id
             ORDER BY d.id ASC"
        );
        $statement->execute(['id' => $id]);
        $items = $statement->fetchAll();

        $totalUnit = array_sum(array_column($items, 'jumlah'));
        $totalValue = 0.0;
        foreach ($items as $item) {
            $totalValue += (float) $item['harga_beli'] * (int) $item['jumlah'];
        }

        $statement = $pdo->prepare(
            "SELECT p.id, p.no_faktur, p.tanggal, p.status_verifikasi
             FROM penerimaan p
             WHERE p.po_id = :id
             ORDER BY p.tanggal DESC, p.id DESC"
        );
        $statement->execute(['id' => $id]);
        $receipts = $statement->fetchAll();

        $this->render('pembelian.show', [
            'title'      => 'Detail Pengadaan PO — Sinar Mart',
            'order'      => $order,
            'items'      => $items,
            'totalUnit'  => $totalUnit,
            'totalValue' => $totalValue,
            'receipts'   => $receipts,
        ]);
    }

    /**
     * Daftar pesanan restok yang ditujukan khusus ke pemasok yang sedang login.
     */
    public function supplierOrders(): void
    {
        $pdo = Database::connection();
        $supplierId = Auth::supplierId() ?? 0;

        $statement = $pdo->prepare('SELECT id, nama, kontak FROM pemasok WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $supplierId]);
        $supplier = $statement->fetch() ?: null;

        $statement = $pdo->prepare(
            "SELECT po.*, pengguna.nama AS pembuat,
                    (SELECT COUNT(*) FROM detail_pesanan_pembelian d WHERE d.po_id = po.id) AS jumlah_baris,
                    (SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_pesanan_pembelian d WHERE d.po_id = po.id) AS total_unit,
                    (SELECT COALESCE(SUM(d.jumlah * d.harga_beli), 0)
                       FROM detail_pesanan_pembelian d WHERE d.po_id = po.id) AS nilai,
                    (SELECT COUNT(*) FROM penerimaan p WHERE p.po_id = po.id) AS jumlah_penerimaan
             FROM pesanan_pembelian po
             JOIN pengguna ON pengguna.id = po.dibuat_oleh
             WHERE po.pemasok_id = :supplier
             ORDER BY po.tanggal DESC, po.id DESC"
        );
        $statement->execute(['supplier' => $supplierId]);
        $orders = $statement->fetchAll();

        $items = [];
        if ($orders !== []) {
            $ids = array_map(static fn (array $row): int => (int) $row['id'], $orders);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $statement = $pdo->prepare(
                "SELECT d.po_id, d.kode_barang, d.jumlah, d.harga_beli, b.nama, b.satuan
                 FROM detail_pesanan_pembelian d
                 JOIN barang b ON b.kode = d.kode_barang
                 WHERE d.po_id IN ({$placeholders})
                 ORDER BY d.id ASC"
            );
            $statement->execute($ids);
            foreach ($statement->fetchAll() as $row) {
                $items[(int) $row['po_id']][] = $row;
            }
        }

        foreach ($orders as &$order) {
            $order['items'] = $items[(int) $order['id']] ?? [];
        }
        unset($order);

        $summary = ['total' => count($orders), 'menunggu' => 0, 'dikonfirmasi' => 0, 'nilai' => 0.0];
        foreach ($orders as $order) {
            $summary['nilai'] += (float) $order['nilai'];
            if ($order['konfirmasi_pemasok'] === 'dikonfirmasi') {
                $summary['dikonfirmasi']++;
            } elseif ($order['status'] === 'menunggu_penerimaan') {
                $summary['menunggu']++;
            }
        }

        $this->render('pembelian.pemasok_pesanan', [
            'title'    => 'Pesanan Restok — Sinar Mart',
            'supplier' => $supplier,
            'orders'   => $orders,
            'summary'  => $summary,
        ]);
    }

    /**
     * Konfirmasi pengiriman oleh pemasok, termasuk nomor faktur dan catatan.
     */
    public function confirmSupplierOrder(string $id): void
    {
        $pdo = Database::connection();
        $supplierId = Auth::supplierId() ?? 0;
        $faktur = trim((string) $this->input('faktur_pemasok', ''));
        $catatan = trim((string) $this->input('catatan_pemasok', ''));

        if (mb_strlen($faktur) > 50) {
            $this->flash('danger', 'Nomor faktur maksimal 50 karakter');
            $this->redirect('pemasok/pesanan');
        }

        if (mb_strlen($catatan) > 255) {
            $this->flash('danger', 'Catatan maksimal 255 karakter');
            $this->redirect('pemasok/pesanan');
        }

        try {
            Database::transaction(function (PDO $pdo) use ($id, $supplierId, $faktur, $catatan): void {
                $statement = $pdo->prepare(
                    'SELECT * FROM pesanan_pembelian WHERE id = :id AND pemasok_id = :supplier FOR UPDATE'
                );
                $statement->execute(['id' => $id, 'supplier' => $supplierId]);
                $order = $statement->fetch();

                if (!$order) {
                    throw new RuntimeException('Pesanan restok tidak ditemukan untuk akun pemasok ini');
                }

                if ($order['konfirmasi_pemasok'] === 'dikonfirmasi') {
                    throw new RuntimeException('Pesanan ini sudah dikonfirmasi sebelumnya');
                }

                if ($order['status'] !== 'menunggu_penerimaan') {
                    throw new RuntimeException('Pesanan ini tidak lagi menunggu pengiriman');
                }

                $pdo->prepare(
                    "UPDATE pesanan_pembelian
                     SET konfirmasi_pemasok = 'dikonfirmasi',
                         dikonfirmasi_pada = NOW(),
                         faktur_pemasok = :faktur,
                         catatan_pemasok = :catatan
                     WHERE id = :id"
                )->execute([
                    'faktur'   => $faktur !== '' ? $faktur : null,
                    'catatan'  => $catatan !== '' ? $catatan : null,
                    'id'       => $id,
                ]);

                $pdo->prepare(
                    "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                     VALUES (:pengguna, 'pesanan_pembelian', 'KONFIRMASI_PEMASOK', 'belum', 'dikonfirmasi', :alasan)"
                )->execute([
                    'pengguna' => Auth::id(),
                    'alasan'   => trim(
                        'Konfirmasi pengiriman ' . $order['no_po']
                        . ($faktur !== '' ? ' - faktur ' . $faktur : '')
                        . ($catatan !== '' ? ' - ' . $catatan : '')
                    ),
                ]);
            });
        } catch (RuntimeException $exception) {
            $this->flash('danger', $exception->getMessage());
            $this->redirect('pemasok/pesanan');
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal menyimpan konfirmasi: ' . $this->safeMessage($exception));
            $this->redirect('pemasok/pesanan');
        }

        $this->flash('success', 'Konfirmasi pengiriman berhasil disimpan');
        $this->redirect('pemasok/pesanan');
    }

    private function nextNumber(PDO $pdo): string
    {
        $prefix = 'PO-' . date('Ymd') . '-';
        $statement = $pdo->prepare(
            'SELECT no_po FROM pesanan_pembelian WHERE no_po LIKE :prefix ORDER BY id DESC LIMIT 1'
        );
        $statement->execute(['prefix' => $prefix . '%']);
        $last = $statement->fetchColumn();
        $sequence = $last ? ((int) substr((string) $last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function safeMessage(PDOException $exception): string
    {
        return config('app.debug') ? $exception->getMessage() : 'terjadi kesalahan di database';
    }
}