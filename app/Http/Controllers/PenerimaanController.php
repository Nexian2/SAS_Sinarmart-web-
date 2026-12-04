<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;

final class PenerimaanController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $status = (string) $this->query('status', 'semua');
        $search = (string) $this->query('q', '');

        $conditions = [];
        $params = [];

        if (Auth::role() === 'pemasok') {
            $conditions[] = 'p.pemasok_id = :supplier_id';
            $params['supplier_id'] = Auth::supplierId() ?? 0;
        }

        if (in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $conditions[] = 'p.status_verifikasi = :status';
            $params['status'] = $status;
        }

        if ($search !== '') {
            $conditions[] = '(p.no_faktur LIKE :search OR pm.nama LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $statement = $pdo->prepare(
            "SELECT p.*, pm.nama AS pemasok,
                    pembuat.nama AS pembuat,
                    verifikator.nama AS verifikator,
                    (SELECT COUNT(*) FROM detail_penerimaan d WHERE d.penerimaan_id = p.id) AS jumlah_baris,
                    (SELECT COALESCE(SUM(d.jumlah_faktur), 0) FROM detail_penerimaan d WHERE d.penerimaan_id = p.id) AS total_item,
                    (SELECT COALESCE(SUM(d.jumlah_faktur * b.harga_beli), 0)
                       FROM detail_penerimaan d JOIN barang b ON b.kode = d.kode_barang
                      WHERE d.penerimaan_id = p.id) AS nilai
             FROM penerimaan p
             JOIN pemasok pm ON pm.id = p.pemasok_id
             JOIN pengguna pembuat ON pembuat.id = p.dibuat_oleh
             LEFT JOIN pengguna verifikator ON verifikator.id = p.diverifikasi_oleh
             {$where}
             ORDER BY p.tanggal DESC, p.id DESC"
        );
        $statement->execute($params);
        $receipts = $statement->fetchAll();

        $summaryStatement = $pdo->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN p.status_verifikasi = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
                    SUM(CASE WHEN p.status_verifikasi = 'disetujui' THEN 1 ELSE 0 END) AS disetujui
             FROM penerimaan p
             {$where}"
        );
        $summaryStatement->execute($params);
        $summary = $summaryStatement->fetch();

        $this->render('penerimaan.index', [
            'title'    => 'Penerimaan Barang — Sinar Mart',
            'receipts' => $receipts,
            'summary'  => $summary,
            'filters'  => ['status' => $status, 'q' => $search],
        ]);
    }

    public function create(): void
    {
        $pdo = Database::connection();
        $suppliers = $pdo->query('SELECT * FROM pemasok ORDER BY nama ASC')->fetchAll();
        $products = $pdo->query(
            'SELECT kode, nama, satuan, harga_beli, stok FROM barang WHERE aktif = 1 ORDER BY nama ASC'
        )->fetchAll();

        $sequence = (int) $pdo->query(
            "SELECT COUNT(*) FROM penerimaan WHERE DATE(tanggal) = CURDATE()"
        )->fetchColumn() + 1;

        $poId = (string) $this->query('po_id', '');
        $prefillPo = null;
        $prefillRows = [];

        if ($poId !== '') {
            $statement = $pdo->prepare(
                "SELECT po.*, pm.nama AS pemasok
                 FROM pesanan_pembelian po
                 JOIN pemasok pm ON pm.id = po.pemasok_id
                 WHERE po.id = :id AND po.status = 'menunggu_penerimaan'"
            );
            $statement->execute(['id' => $poId]);
            $prefillPo = $statement->fetch() ?: null;

            if ($prefillPo) {
                $statement = $pdo->prepare(
                    "SELECT d.kode_barang, d.jumlah, d.harga_beli, b.nama
                     FROM detail_pesanan_pembelian d
                     JOIN barang b ON b.kode = d.kode_barang
                     WHERE d.po_id = :id
                     ORDER BY d.id ASC"
                );
                $statement->execute(['id' => $poId]);
                foreach ($statement->fetchAll() as $item) {
                    $prefillRows[] = [
                        'kode'    => $item['kode_barang'],
                        'faktur'  => (string) $item['jumlah'],
                        'baik'    => (string) $item['jumlah'],
                        'rusak'   => '0',
                        'catatan' => '',
                    ];
                }
            }
        }

        $this->render('penerimaan.create', [
            'title'       => 'Catat Penerimaan Barang — Sinar Mart',
            'suppliers'   => $suppliers,
            'products'    => $products,
            'suggested'   => 'FKT-' . date('Ymd') . '-' . str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'today'       => date('Y-m-d'),
            'prefillPo'   => $prefillPo,
            'prefillRows' => $prefillRows,
        ]);
    }

    public function store(): void
    {
        $pdo = Database::connection();

        $noFaktur = strtoupper((string) $this->input('no_faktur', ''));
        $pemasokId = (string) $this->input('pemasok_id', '');
        $tanggal = (string) $this->input('tanggal', date('Y-m-d'));
        $statusBayar = (string) $this->input('status_bayar', 'tunai');
        $jatuhTempo = (string) $this->input('jatuh_tempo', '');
        $poId = (string) $this->input('po_id', '');
        $kodeBarang = $_POST['kode_barang'] ?? [];
        $jumlahFaktur = $_POST['jumlah_faktur'] ?? [];
        $jumlahBaik = $_POST['jumlah_baik'] ?? [];
        $jumlahRusak = $_POST['jumlah_rusak'] ?? [];
        $catatan = $_POST['catatan'] ?? [];

        $errors = [];

        if ($noFaktur === '') {
            $errors[] = 'Nomor faktur harus diisi';
        }

        $check = $pdo->prepare('SELECT COUNT(*) FROM penerimaan WHERE no_faktur = :no');
        $check->execute(['no' => $noFaktur]);
        if ((int) $check->fetchColumn() > 0) {
            $errors[] = 'Nomor faktur sudah dipakai';
        }

        $checkSupplier = $pdo->prepare('SELECT COUNT(*) FROM pemasok WHERE id = :id');
        $checkSupplier->execute(['id' => $pemasokId]);
        if ((int) $checkSupplier->fetchColumn() === 0) {
            $errors[] = 'Pemasok tidak valid';
        }

        [$validDate] = $this->validateDate($tanggal);
        if (!$validDate) {
            $errors[] = 'Tanggal penerimaan tidak valid';
        }

        if (!in_array($statusBayar, ['tunai', 'utang'], true)) {
            $errors[] = 'Status pembayaran tidak valid';
        }

        if ($statusBayar === 'utang') {
            [$validDue] = $this->validateDate($jatuhTempo);
            if (!$validDue) {
                $errors[] = 'Tanggal jatuh tempo harus diisi untuk pembayaran utang';
            }
        } else {
            $jatuhTempo = '';
        }

        if ($poId !== '') {
            $checkPo = $pdo->prepare(
                "SELECT COUNT(*) FROM pesanan_pembelian WHERE id = :id AND status = 'menunggu_penerimaan'"
            );
            $checkPo->execute(['id' => $poId]);
            if ((int) $checkPo->fetchColumn() === 0) {
                $errors[] = 'Pesanan pembelian tidak ditemukan atau sudah diterima';
            }
        }

        if (!is_array($kodeBarang) || count($kodeBarang) === 0) {
            $errors[] = 'Catat minimal satu barang';
        }

        $items = [];
        $seenCodes = [];

        if (is_array($kodeBarang)) {
            foreach ($kodeBarang as $index => $kode) {
                $kode = trim((string) $kode);
                if ($kode === '') {
                    continue;
                }

                $faktur = (int) ($jumlahFaktur[$index] ?? 0);
                $baik = (int) ($jumlahBaik[$index] ?? 0);
                $rusak = (int) ($jumlahRusak[$index] ?? 0);
                $note = trim((string) ($catatan[$index] ?? ''));

                if (isset($seenCodes[$kode])) {
                    $errors[] = 'Barang yang sama tidak boleh dicatat dua kali dalam satu faktur';
                }
                $seenCodes[$kode] = true;

                if ($faktur <= 0) {
                    $errors[] = 'Jumlah faktur tiap barang harus lebih dari 0';
                }

                if ($baik < 0 || $rusak < 0) {
                    $errors[] = 'Jumlah baik dan rusak tidak boleh negatif';
                }

                if ($baik + $rusak > $faktur) {
                    $errors[] = 'Jumlah baik + rusak tidak boleh melebihi jumlah faktur';
                }

                $productStatement = $pdo->prepare('SELECT kode, nama, harga_beli FROM barang WHERE kode = :kode');
                $productStatement->execute(['kode' => $kode]);
                $product = $productStatement->fetch();

                if (!$product) {
                    $errors[] = 'Barang ' . $kode . ' tidak ditemukan';
                    continue;
                }

                $items[] = [
                    'kode'    => $kode,
                    'nama'    => $product['nama'],
                    'harga'   => (float) $product['harga_beli'],
                    'faktur'  => $faktur,
                    'baik'    => $baik,
                    'rusak'   => $rusak,
                    'catatan' => $note,
                ];
            }
        }

        if ($items === []) {
            $errors[] = 'Catat minimal satu barang';
        }

        if ($errors !== []) {
            foreach (array_unique($errors) as $error) {
                $this->flash('danger', $error);
            }
            $this->rememberOld($_POST);
            $this->redirect('penerimaan/create');
        }

        try {
            $receiptId = Database::transaction(function (PDO $pdo) use (
                $noFaktur,
                $pemasokId,
                $tanggal,
                $statusBayar,
                $jatuhTempo,
                $poId,
                $items
            ): int {
                $statement = $pdo->prepare(
                    'INSERT INTO penerimaan
                     (no_faktur, pemasok_id, tanggal, status_verifikasi, status_bayar,
                      status_pelunasan, dibayar_pada, jatuh_tempo, po_id, dibuat_oleh)
                     VALUES (:no_faktur, :pemasok, :tanggal, :status_verifikasi, :status_bayar,
                             :status_pelunasan, :dibayar_pada, :jatuh_tempo, :po_id, :dibuat_oleh)'
                );
                $statement->execute([
                    'no_faktur'         => $noFaktur,
                    'pemasok'           => $pemasokId,
                    'tanggal'           => $tanggal . ' ' . date('H:i:s'),
                    'status_verifikasi' => 'menunggu',
                    'status_bayar'      => $statusBayar,
                    'status_pelunasan'  => $statusBayar === 'tunai' ? 'lunas' : 'belum_lunas',
                    'dibayar_pada'      => $statusBayar === 'tunai' ? date('Y-m-d H:i:s') : null,
                    'jatuh_tempo'       => $jatuhTempo !== '' ? $jatuhTempo : null,
                    'po_id'             => $poId !== '' ? $poId : null,
                    'dibuat_oleh'       => Auth::id(),
                ]);

                $receiptId = (int) $pdo->lastInsertId();
                $detail = $pdo->prepare(
                    'INSERT INTO detail_penerimaan
                     (penerimaan_id, kode_barang, jumlah_faktur, jumlah_baik, jumlah_rusak, catatan)
                     VALUES (:penerimaan, :kode, :faktur, :baik, :rusak, :catatan)'
                );

                foreach ($items as $item) {
                    $detail->execute([
                        'penerimaan' => $receiptId,
                        'kode'       => $item['kode'],
                        'faktur'     => $item['faktur'],
                        'baik'       => $item['baik'],
                        'rusak'      => $item['rusak'],
                        'catatan'    => $item['catatan'] !== '' ? $item['catatan'] : null,
                    ]);
                }

                return $receiptId;
            });
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal menyimpan penerimaan: ' . $this->safeMessage($exception));
            $this->rememberOld($_POST);
            $this->redirect('penerimaan/create');
        }

        $this->flash('success', 'Penerimaan ' . $noFaktur . ' dicatat. Stok belum bertambah sampai diverifikasi pemilik');
        $this->redirect('penerimaan/' . $receiptId);
    }

    public function show(string $id): void
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare(
            "SELECT p.*, pm.nama AS pemasok, pm.kontak,
                    pembuat.nama AS pembuat,
                    verifikator.nama AS verifikator,
                    po.no_po
             FROM penerimaan p
             JOIN pemasok pm ON pm.id = p.pemasok_id
             JOIN pengguna pembuat ON pembuat.id = p.dibuat_oleh
             LEFT JOIN pengguna verifikator ON verifikator.id = p.diverifikasi_oleh
             LEFT JOIN pesanan_pembelian po ON po.id = p.po_id
             WHERE p.id = :id"
        );
        $statement->execute(['id' => $id]);
        $receipt = $statement->fetch();

        if (!$receipt) {
            $this->notFound('Penerimaan tidak ditemukan');
        }

        if (Auth::role() === 'pemasok' && (int) $receipt['pemasok_id'] !== (int) (Auth::supplierId() ?? 0)) {
            http_response_code(403);
            \App\Core\View::render('errors.403', ['title' => 'Akses Ditolak']);
            return;
        }

        $statement = $pdo->prepare(
            "SELECT d.*, b.nama, b.satuan, b.harga_beli, b.stok,
                    (d.jumlah_rusak * b.harga_beli) AS nilai_rusak
             FROM detail_penerimaan d
             JOIN barang b ON b.kode = d.kode_barang
             WHERE d.penerimaan_id = :id
             ORDER BY d.id ASC"
        );
        $statement->execute(['id' => $id]);
        $items = $statement->fetchAll();

        $totalFaktur = array_sum(array_column($items, 'jumlah_faktur'));
        $totalBaik = array_sum(array_column($items, 'jumlah_baik'));
        $totalRusak = array_sum(array_column($items, 'jumlah_rusak'));
        $totalLoss = array_sum(array_column($items, 'nilai_rusak'));

        $this->render('penerimaan.show', [
            'title'       => 'Detail Penerimaan — Sinar Mart',
            'receipt'     => $receipt,
            'items'       => $items,
            'totalFaktur' => $totalFaktur,
            'totalBaik'   => $totalBaik,
            'totalRusak'  => $totalRusak,
            'totalLoss'   => $totalLoss,
        ]);
    }

    public function verify(string $id): void
    {
        $action = (string) $this->input('aksi', 'setuju');
        $reason = trim((string) $this->input('alasan', ''));

        if (!in_array($action, ['setuju', 'tolak'], true)) {
            $this->flash('danger', 'Aksi verifikasi tidak valid');
            $this->redirect('penerimaan/' . $id);
        }

        $pdo = Database::connection();

        try {
            [$status, $totalBaik, $totalRusak, $totalLoss] = Database::transaction(
                function (PDO $pdo) use ($id, $action, $reason): array {
                    $statement = $pdo->prepare(
                        "SELECT * FROM penerimaan WHERE id = :id FOR UPDATE"
                    );
                    $statement->execute(['id' => $id]);
                    $receipt = $statement->fetch();

                    if (!$receipt) {
                        throw new \RuntimeException('Penerimaan tidak ditemukan');
                    }

                    if ($receipt['status_verifikasi'] !== 'menunggu') {
                        throw new \RuntimeException('Penerimaan ini sudah diverifikasi');
                    }

                    $statement = $pdo->prepare(
                        "SELECT d.*, b.harga_beli
                         FROM detail_penerimaan d
                         JOIN barang b ON b.kode = d.kode_barang
                         WHERE d.penerimaan_id = :id"
                    );
                    $statement->execute(['id' => $id]);
                    $items = $statement->fetchAll();

                    if ($items === []) {
                        throw new \RuntimeException('Penerimaan tanpa detail tidak bisa diverifikasi');
                    }

                    if ($action === 'tolak') {
                        $pdo->prepare(
                            "UPDATE penerimaan
                             SET status_verifikasi = 'ditolak', diverifikasi_oleh = :verifikator
                             WHERE id = :id"
                        )->execute(['verifikator' => Auth::id(), 'id' => $id]);

                        $pdo->prepare(
                            "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                             VALUES (:pengguna, 'penerimaan', 'TOLAK_PENERIMAAN', 'menunggu', 'ditolak', :alasan)"
                        )->execute([
                            'pengguna' => Auth::id(),
                            'alasan'   => $reason !== '' ? $reason : 'Verifikasi penerimaan ditolak pemilik',
                        ]);

                        return ['ditolak', 0, 0, 0];
                    }

                    $updateStock = $pdo->prepare(
                        'UPDATE barang SET stok = stok + :jumlah WHERE kode = :kode'
                    );
                    $totalBaik = 0;
                    $totalRusak = 0;
                    $totalLoss = 0.0;

                    foreach ($items as $item) {
                        $baik = (int) $item['jumlah_baik'];
                        $rusak = (int) $item['jumlah_rusak'];
                        $totalBaik += $baik;
                        $totalRusak += $rusak;
                        $totalLoss += $rusak * (float) $item['harga_beli'];

                        if ($baik > 0) {
                            $updateStock->execute(['jumlah' => $baik, 'kode' => $item['kode_barang']]);
                        }
                    }

                    $pdo->prepare(
                        "UPDATE penerimaan
                         SET status_verifikasi = 'disetujui', diverifikasi_oleh = :verifikator
                         WHERE id = :id"
                    )->execute(['verifikator' => Auth::id(), 'id' => $id]);

                    if (!empty($receipt['po_id'])) {
                        $pdo->prepare(
                            "UPDATE pesanan_pembelian
                             SET status = 'diterima'
                             WHERE id = :po AND status = 'menunggu_penerimaan'"
                        )->execute(['po' => $receipt['po_id']]);
                    }

                    $pdo->prepare(
                        "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                         VALUES (:pengguna, 'barang', 'PENERIMAAN', NULL, :baru, :alasan)"
                    )->execute([
                        'pengguna' => Auth::id(),
                        'baru'     => '+' . $totalBaik . ' unit baik; ' . $totalRusak . ' rusak (kerugian ' . rupiah($totalLoss) . ') dari penerimaan #' . $id,
                        'alasan'   => $reason !== '' ? $reason : 'Verifikasi penerimaan disetujui',
                    ]);

                    return ['disetujui', $totalBaik, $totalRusak, $totalLoss];
                }
            );
        } catch (\RuntimeException $exception) {
            $this->flash('danger', $exception->getMessage());
            $this->redirect('penerimaan/' . $id);
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal memverifikasi penerimaan: ' . $this->safeMessage($exception));
            $this->redirect('penerimaan/' . $id);
        }

        if ($status === 'disetujui') {
            $this->flash(
                'success',
                'Penerimaan disetujui. Stok bertambah ' . $totalBaik . ' unit baik; ' .
                $totalRusak . ' unit rusak dicatat sebagai kerugian ' . rupiah($totalLoss)
            );
        } else {
            $this->flash('warning', 'Penerimaan ditolak. Stok tidak berubah');
        }

        $this->redirect('penerimaan/' . $id);
    }

    public function utang(): void
    {
        $pdo = Database::connection();
        $status = (string) $this->query('status', 'belum_lunas');
        if (!in_array($status, ['belum_lunas', 'lunas', 'semua'], true)) {
            $status = 'belum_lunas';
        }

        $conditions = ["p.status_bayar = 'utang'", "p.status_verifikasi <> 'ditolak'"];
        $params = [];
        if ($status !== 'semua') {
            $conditions[] = 'p.status_pelunasan = :status';
            $params['status'] = $status;
        }

        $statement = $pdo->prepare(
            "SELECT p.*, pm.nama AS pemasok, pm.kontak,
                    (SELECT COALESCE(SUM(d.jumlah_faktur * b.harga_beli), 0)
                       FROM detail_penerimaan d
                       JOIN barang b ON b.kode = d.kode_barang
                      WHERE d.penerimaan_id = p.id) AS nilai,
                    DATEDIFF(p.jatuh_tempo, CURDATE()) AS sisa_hari
             FROM penerimaan p
             JOIN pemasok pm ON pm.id = p.pemasok_id
             WHERE " . implode(' AND ', $conditions) . "
             ORDER BY p.status_pelunasan ASC, p.jatuh_tempo ASC, p.id ASC"
        );
        $statement->execute($params);
        $debts = $statement->fetchAll();

        $summary = [
            'total_utang' => 0.0,
            'jumlah_belum' => 0,
            'jatuh_tempo_dekat' => 0,
            'lewat_tempo' => 0,
            'sudah_lunas' => 0,
        ];
        $supplierDebts = [];

        foreach ($debts as $debt) {
            if ($debt['status_pelunasan'] === 'lunas') {
                $summary['sudah_lunas']++;
                continue;
            }

            $summary['jumlah_belum']++;
            $summary['total_utang'] += (float) $debt['nilai'];

            $days = $debt['sisa_hari'] === null ? null : (int) $debt['sisa_hari'];
            if ($days !== null && $days < 0) {
                $summary['lewat_tempo']++;
            } elseif ($days !== null && $days <= 30) {
                $summary['jatuh_tempo_dekat']++;
            }

            $supplierId = (int) $debt['pemasok_id'];
            if (!isset($supplierDebts[$supplierId])) {
                $supplierDebts[$supplierId] = [
                    'nama'     => $debt['pemasok'],
                    'kontak'   => $debt['kontak'],
                    'jumlah'   => 0,
                    'total'    => 0.0,
                    'tempo'    => null,
                ];
            }
            $supplierDebts[$supplierId]['jumlah']++;
            $supplierDebts[$supplierId]['total'] += (float) $debt['nilai'];
            if ($debt['jatuh_tempo'] !== null) {
                if ($supplierDebts[$supplierId]['tempo'] === null || $debt['jatuh_tempo'] < $supplierDebts[$supplierId]['tempo']) {
                    $supplierDebts[$supplierId]['tempo'] = $debt['jatuh_tempo'];
                }
            }
        }

        uasort($supplierDebts, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        $this->render('penerimaan.utang', [
            'title'         => 'Utang Dagang Toko — Sinar Mart',
            'debts'         => $debts,
            'summary'       => $summary,
            'supplierDebts' => $supplierDebts,
            'filter'        => $status,
        ]);
    }

    public function payDebt(string $id): void
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'SELECT p.*, pm.nama AS pemasok
             FROM penerimaan p
             JOIN pemasok pm ON pm.id = p.pemasok_id
             WHERE p.id = :id'
        );
        $statement->execute(['id' => $id]);
        $debt = $statement->fetch();

        if (!$debt) {
            $this->flash('danger', 'Faktur utang tidak ditemukan');
            $this->redirect('utang');
        }

        if ($debt['status_bayar'] !== 'utang') {
            $this->flash('warning', 'Faktur ini bukan transaksi utang dagang');
            $this->redirect('utang');
        }

        if ($debt['status_pelunasan'] === 'lunas') {
            $this->flash('info', 'Utang faktur ' . $debt['no_faktur'] . ' sudah lunas');
            $this->redirect('utang');
        }

        try {
            Database::transaction(function (PDO $pdo) use ($id, $debt): void {
                $pdo->prepare(
                    "UPDATE penerimaan
                     SET status_pelunasan = 'lunas', dibayar_pada = :waktu
                     WHERE id = :id"
                )->execute(['waktu' => date('Y-m-d H:i:s'), 'id' => $id]);

                $pdo->prepare(
                    "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                     VALUES (:pengguna, 'penerimaan', 'BAYAR_UTANG', 'belum_lunas', 'lunas', :alasan)"
                )->execute([
                    'pengguna' => Auth::id(),
                    'alasan'   => 'Pelunasan utang faktur ' . $debt['no_faktur'] . ' kepada ' . $debt['pemasok'],
                ]);
            });
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal mencatat pelunasan: ' . $this->safeMessage($exception));
            $this->redirect('utang');
        }

        $this->flash('success', 'Utang faktur ' . $debt['no_faktur'] . ' ditandai lunas');
        $this->redirect('utang');
    }

    public function supplierReturns(): void
    {
        $pdo = Database::connection();

        $statement = $pdo->query(
            "SELECT d.id, d.jumlah_rusak, d.status_klaim, d.catatan,
                    p.id AS penerimaan_id, p.no_faktur, p.tanggal,
                    pm.nama AS pemasok,
                    b.kode AS kode_barang, b.nama, b.satuan, b.harga_beli,
                    (d.jumlah_rusak * b.harga_beli) AS nilai
             FROM detail_penerimaan d
             JOIN penerimaan p ON p.id = d.penerimaan_id
             JOIN pemasok pm ON pm.id = p.pemasok_id
             JOIN barang b ON b.kode = d.kode_barang
             WHERE d.jumlah_rusak > 0 AND p.status_verifikasi = 'disetujui'
             ORDER BY (d.status_klaim = 'belum_diklaim') DESC, p.tanggal DESC, d.id ASC"
        );
        $rows = $statement->fetchAll();

        $summary = [
            'total_unit' => 0,
            'total_nilai' => 0.0,
            'belum_diklaim' => 0,
        ];

        foreach ($rows as $row) {
            $summary['total_unit'] += (int) $row['jumlah_rusak'];
            $summary['total_nilai'] += (float) $row['nilai'];
            if ($row['status_klaim'] === 'belum_diklaim') {
                $summary['belum_diklaim']++;
            }
        }

        $this->render('penerimaan.retur_pemasok', [
            'title'   => 'Retur Pemasok — Sinar Mart',
            'rows'    => $rows,
            'summary' => $summary,
        ]);
    }

    public function claimSupplierReturn(string $id): void
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            "SELECT d.*, p.no_faktur, p.status_verifikasi, pm.nama AS pemasok, b.nama
             FROM detail_penerimaan d
             JOIN penerimaan p ON p.id = d.penerimaan_id
             JOIN pemasok pm ON pm.id = p.pemasok_id
             JOIN barang b ON b.kode = d.kode_barang
             WHERE d.id = :id"
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        if (!$row || (int) $row['jumlah_rusak'] <= 0 || $row['status_verifikasi'] !== 'disetujui') {
            $this->flash('danger', 'Baris retur pemasok tidak ditemukan atau belum disetujui pemilik');
            $this->redirect('retur-pemasok');
        }

        if ($row['status_klaim'] === 'diklaim') {
            $this->flash('info', 'Barang rusak ini sudah ditandai diklaim ke pemasok');
            $this->redirect('retur-pemasok');
        }

        try {
            Database::transaction(function (PDO $pdo) use ($id, $row): void {
                $pdo->prepare(
                    "UPDATE detail_penerimaan SET status_klaim = 'diklaim' WHERE id = :id"
                )->execute(['id' => $id]);

                $pdo->prepare(
                    "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                     VALUES (:pengguna, 'detail_penerimaan', 'KLAIM_RETUR_PEMASOK', 'belum_diklaim', 'diklaim', :alasan)"
                )->execute([
                    'pengguna' => Auth::id(),
                    'alasan'   => $row['no_faktur'] . ': ' . $row['jumlah_rusak'] . ' ' . $row['nama'] . ' diklaim ke ' . $row['pemasok'],
                ]);
            });
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal menandai klaim retur: ' . $this->safeMessage($exception));
            $this->redirect('retur-pemasok');
        }

        $this->flash('success', 'Barang rusak dari faktur ' . $row['no_faktur'] . ' ditandai sudah diklaim ke pemasok');
        $this->redirect('retur-pemasok');
    }

    private function safeMessage(PDOException $exception): string
    {
        return config('app.debug') ? $exception->getMessage() : 'terjadi kesalahan di database';
    }
}