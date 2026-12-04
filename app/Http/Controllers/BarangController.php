<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;

final class BarangController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $search = (string) $this->query('q', '');
        $kategori = (string) $this->query('kategori', '');
        $status = (string) $this->query('status', 'semua');
        $stockFilter = (string) $this->query('stok', '');
        $page = max(1, (int) $this->query('halaman', 1));
        $perPage = 15;

        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(kode LIKE :search OR nama LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        if ($kategori !== '') {
            $conditions[] = 'kategori = :kategori';
            $params['kategori'] = $kategori;
        }

        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $conditions[] = 'aktif = :aktif';
            $params['aktif'] = $status === 'aktif' ? 1 : 0;
        }

        if ($stockFilter === 'menipis') {
            $conditions[] = 'aktif = 1 AND stok <= stok_minimum';
        } elseif ($stockFilter === 'habis') {
            $conditions[] = 'aktif = 1 AND stok <= 0';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $countStatement = $pdo->prepare('SELECT COUNT(*) FROM barang' . $where);
        $countStatement->execute($params);
        $total = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $statement = $pdo->prepare(
            'SELECT * FROM barang' . $where . ' ORDER BY kode ASC LIMIT :limit OFFSET :offset'
        );

        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $items = $statement->fetchAll();

        $categories = $pdo->query("SELECT DISTINCT kategori FROM barang ORDER BY kategori ASC")->fetchAll(PDO::FETCH_COLUMN);

        $summary = $pdo->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN aktif = 1 AND stok <= stok_minimum THEN 1 ELSE 0 END) AS menipis,
                    COALESCE(SUM(CASE WHEN aktif = 1 THEN stok ELSE 0 END), 0) AS unit,
                    COALESCE(SUM(CASE WHEN aktif = 1 THEN stok * harga_beli ELSE 0 END), 0) AS nilai
             FROM barang"
        )->fetch();

        $this->render('barang.index', [
            'title'      => 'Data Barang — Sinar Mart',
            'items'      => $items,
            'categories' => $categories,
            'summary'    => $summary,
            'filters'    => [
                'q'        => $search,
                'kategori' => $kategori,
                'status'   => $status,
                'stok'     => $stockFilter,
            ],
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ]);
    }

    public function create(): void
    {
        $pdo = Database::connection();
        $categories = $pdo->query("SELECT DISTINCT kategori FROM barang ORDER BY kategori ASC")->fetchAll(PDO::FETCH_COLUMN);

        $this->render('barang.form', [
            'title'      => 'Tambah Barang — Sinar Mart',
            'item'       => [
                'kode'         => '',
                'nama'         => '',
                'kategori'     => '',
                'satuan'       => 'pcs',
                'harga_beli'   => '',
                'harga_jual'   => '',
                'stok'         => '0',
                'stok_minimum' => '0',
                'aktif'        => 1,
            ],
            'categories' => $categories,
            'mode'       => 'create',
        ]);
    }

    public function store(): void
    {
        $data = $this->formData();
        [$valid, $errors] = $this->validate($data);

        if (!$valid) {
            $this->rememberOld($data);
            foreach ($errors as $error) {
                $this->flash('danger', $error);
            }
            $this->redirect('barang/create');
        }

        $pdo = Database::connection();

        try {
            $statement = $pdo->prepare(
                'INSERT INTO barang (kode, nama, kategori, satuan, harga_beli, harga_jual, stok, stok_minimum, aktif)
                 VALUES (:kode, :nama, :kategori, :satuan, :harga_beli, :harga_jual, :stok, :stok_minimum, 1)'
            );
            $statement->execute([
                'kode'         => $data['kode'],
                'nama'         => $data['nama'],
                'kategori'     => $data['kategori'],
                'satuan'       => $data['satuan'],
                'harga_beli'   => $data['harga_beli'],
                'harga_jual'   => $data['harga_jual'],
                'stok'         => $data['stok'],
                'stok_minimum' => $data['stok_minimum'],
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $this->flash('danger', 'Kode barcode sudah dipakai');
            } else {
                $this->flash('danger', 'Gagal menyimpan barang: ' . $this->safeMessage($exception));
            }
            $this->rememberOld($data);
            $this->redirect('barang/create');
        }

        $this->audit('barang', 'TAMBAH_BARANG', null, $data['kode'] . ' — ' . $data['nama'], 'Barang baru ditambahkan');
        $this->flash('success', 'Barang ' . $data['kode'] . ' berhasil ditambahkan');
        $this->redirect('barang');
    }

    public function edit(string $kode): void
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT * FROM barang WHERE kode = :kode LIMIT 1');
        $statement->execute(['kode' => $kode]);
        $item = $statement->fetch();

        if (!$item) {
            $this->notFound('Barang tidak ditemukan');
        }

        $categories = $pdo->query("SELECT DISTINCT kategori FROM barang ORDER BY kategori ASC")->fetchAll(PDO::FETCH_COLUMN);

        $this->render('barang.form', [
            'title'      => 'Ubah Barang — Sinar Mart',
            'item'       => $item,
            'categories' => $categories,
            'mode'       => 'edit',
        ]);
    }

    public function update(string $kode): void
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT * FROM barang WHERE kode = :kode LIMIT 1');
        $statement->execute(['kode' => $kode]);
        $item = $statement->fetch();

        if (!$item) {
            $this->notFound('Barang tidak ditemukan');
        }

        $data = $this->formData();
        $data['kode'] = $kode;
        [$valid, $errors] = $this->validate($data, $item);

        if (!$valid) {
            $this->rememberOld($data);
            foreach ($errors as $error) {
                $this->flash('danger', $error);
            }
            $this->redirect('barang/' . urlencode($kode) . '/edit');
        }

        $priceChanged = (float) $item['harga_beli'] !== (float) $data['harga_beli']
            || (float) $item['harga_jual'] !== (float) $data['harga_jual'];
        $stockChanged = (int) $item['stok'] !== (int) $data['stok'];

        if (($priceChanged || $stockChanged) && $data['alasan'] === '') {
            $this->flash('danger', 'Perubahan harga atau stok harus disertai alasan agar tercatat di jejak perubahan');
            $this->rememberOld($data);
            $this->redirect('barang/' . urlencode($kode) . '/edit');
        }

        try {
            $pdo->prepare('SET @pengguna_id = :id, @alasan_ubah = :alasan')
                ->execute([
                    'id'     => Auth::id(),
                    'alasan' => $data['alasan'] !== '' ? $data['alasan'] : null,
                ]);

            $statement = $pdo->prepare(
                'UPDATE barang
                 SET nama = :nama, kategori = :kategori, satuan = :satuan,
                     harga_beli = :harga_beli, harga_jual = :harga_jual,
                     stok = :stok, stok_minimum = :stok_minimum
                 WHERE kode = :kode'
            );
            $statement->execute([
                'nama'         => $data['nama'],
                'kategori'     => $data['kategori'],
                'satuan'       => $data['satuan'],
                'harga_beli'   => $data['harga_beli'],
                'harga_jual'   => $data['harga_jual'],
                'stok'         => $data['stok'],
                'stok_minimum' => $data['stok_minimum'],
                'kode'         => $kode,
            ]);
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal memperbarui barang: ' . $this->safeMessage($exception));
            $this->rememberOld($data);
            $this->redirect('barang/' . urlencode($kode) . '/edit');
        }

        if (!$priceChanged && !$stockChanged) {
            $this->audit('barang', 'UBAH_DATA', $item['nama'], $data['nama'], 'Perubahan data barang');
        } elseif ($stockChanged) {
            $this->audit(
                'barang',
                'PENYESUAIAN_STOK',
                (string) $item['stok'],
                (string) $data['stok'],
                $data['alasan']
            );
        }

        $this->flash('success', 'Data barang ' . $kode . ' berhasil diperbarui');
        $this->redirect('barang');
    }

    public function toggle(string $kode): void
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT * FROM barang WHERE kode = :kode LIMIT 1');
        $statement->execute(['kode' => $kode]);
        $item = $statement->fetch();

        if (!$item) {
            $this->notFound('Barang tidak ditemukan');
        }

        $newStatus = (int) $item['aktif'] === 1 ? 0 : 1;
        $reason = trim((string) $this->input('alasan', ''));

        if ($newStatus === 0 && $reason === '') {
            $this->flash('danger', 'Alasan penonaktifan harus diisi');
            $this->redirect('barang');
        }

        $pdo->prepare('UPDATE barang SET aktif = :aktif WHERE kode = :kode')
            ->execute(['aktif' => $newStatus, 'kode' => $kode]);

        $this->audit(
            'barang',
            $newStatus === 1 ? 'AKTIFKAN_BARANG' : 'NONAKTIFKAN_BARANG',
            (string) $item['aktif'],
            (string) $newStatus,
            $reason !== '' ? $reason : 'Perubahan status barang'
        );

        $this->flash(
            'success',
            'Barang ' . $kode . ' berhasil ' . ($newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan')
        );
        $this->redirect('barang');
    }

    private function formData(): array
    {
        return [
            'kode'         => strtoupper((string) $this->input('kode', '')),
            'nama'         => (string) $this->input('nama', ''),
            'kategori'     => (string) $this->input('kategori', ''),
            'satuan'       => (string) $this->input('satuan', ''),
            'harga_beli'   => (string) $this->input('harga_beli', '0'),
            'harga_jual'   => (string) $this->input('harga_jual', '0'),
            'stok'         => (string) $this->input('stok', '0'),
            'stok_minimum' => (string) $this->input('stok_minimum', '0'),
            'alasan'       => (string) $this->input('alasan', ''),
        ];
    }

    private function validate(array $data, ?array $existing = null): array
    {
        $errors = [];

        if ($data['kode'] === '') {
            $errors[] = 'Kode barang harus diisi';
        } elseif (mb_strlen($data['kode']) > 10) {
            $errors[] = 'Kode barang maksimal 10 karakter';
        } elseif (!preg_match('/^[A-Z0-9\-_.]+$/', $data['kode'])) {
            $errors[] = 'Kode barang hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung';
        }

        if ($data['nama'] === '') {
            $errors[] = 'Nama barang harus diisi';
        } elseif (mb_strlen($data['nama']) > 150) {
            $errors[] = 'Nama barang maksimal 150 karakter';
        }

        if ($data['kategori'] === '') {
            $errors[] = 'Kategori harus diisi';
        }

        if ($data['satuan'] === '') {
            $errors[] = 'Satuan harus diisi';
        }

        if (!is_numeric($data['harga_beli']) || (float) $data['harga_beli'] < 0) {
            $errors[] = 'Harga beli harus berupa angka dan tidak boleh negatif';
        }

        if (!is_numeric($data['harga_jual']) || (float) $data['harga_jual'] < 0) {
            $errors[] = 'Harga jual harus berupa angka dan tidak boleh negatif';
        } elseif (is_numeric($data['harga_beli']) && (float) $data['harga_jual'] < (float) $data['harga_beli']) {
            $errors[] = 'Harga jual tidak boleh lebih rendah dari harga beli';
        }

        if (!preg_match('/^\d+$/', $data['stok'])) {
            $errors[] = 'Stok harus bilangan bulat 0 atau lebih';
        }

        if (!preg_match('/^\d+$/', $data['stok_minimum'])) {
            $errors[] = 'Stok minimum harus bilangan bulat 0 atau lebih';
        }

        if ($existing === null) {
            $check = Database::connection()->prepare('SELECT COUNT(*) FROM barang WHERE kode = :kode');
            $check->execute(['kode' => $data['kode']]);
            if ((int) $check->fetchColumn() > 0) {
                $errors[] = 'Kode barcode sudah dipakai. Kode harus unik';
            }
        }

        return [$errors === [], $errors];
    }

    private function audit(string $table, string $action, ?string $old, ?string $new, ?string $reason): void
    {
        Database::connection()->prepare(
            'INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
             VALUES (:pengguna, :tabel, :aksi, :lama, :baru, :alasan)'
        )->execute([
            'pengguna' => Auth::id(),
            'tabel'    => $table,
            'aksi'     => $action,
            'lama'     => $old,
            'baru'     => $new,
            'alasan'   => $reason,
        ]);
    }

    private function safeMessage(PDOException $exception): string
    {
        if (str_contains($exception->getMessage(), 'CHECK constraint')) {
            return 'data melanggar aturan validasi database';
        }

        return config('app.debug') ? $exception->getMessage() : 'terjadi kesalahan di database';
    }
}