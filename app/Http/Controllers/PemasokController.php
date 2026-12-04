<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDOException;

final class PemasokController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $search = (string) $this->query('q', '');

        $sql = "SELECT pm.*,
                       (SELECT COUNT(*) FROM penerimaan p WHERE p.pemasok_id = pm.id) AS jumlah_penerimaan,
                       (SELECT COALESCE(SUM(d.jumlah_faktur), 0)
                          FROM penerimaan p JOIN detail_penerimaan d ON d.penerimaan_id = p.id
                         WHERE p.pemasok_id = pm.id) AS total_barang
                FROM pemasok pm";
        $conditions = [];
        $params = [];

        if (Auth::role() === 'pemasok') {
            $conditions[] = 'pm.id = :supplier_id';
            $params['supplier_id'] = Auth::supplierId() ?? 0;
        }

        if ($search !== '') {
            $conditions[] = '(pm.nama LIKE :search OR pm.kontak LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY pm.nama ASC';
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $suppliers = $statement->fetchAll();

        $this->render('pemasok.index', [
            'title'     => 'Pemasok — Sinar Mart',
            'suppliers' => $suppliers,
            'search'    => $search,
        ]);
    }

    public function create(): void
    {
        $this->render('pemasok.form', [
            'title'    => 'Tambah Pemasok — Sinar Mart',
            'supplier' => ['id' => null, 'nama' => '', 'kontak' => ''],
            'mode'     => 'create',
        ]);
    }

    public function store(): void
    {
        $nama = (string) $this->input('nama', '');
        $kontak = (string) $this->input('kontak', '');

        if ($nama === '') {
            $this->flash('danger', 'Nama pemasok harus diisi');
            $this->rememberOld(['nama' => $nama, 'kontak' => $kontak]);
            $this->redirect('pemasok/create');
        }

        try {
            $statement = Database::connection()->prepare(
                'INSERT INTO pemasok (nama, kontak) VALUES (:nama, :kontak)'
            );
            $statement->execute(['nama' => $nama, 'kontak' => $kontak ?: null]);
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal menambah pemasok');
            $this->redirect('pemasok/create');
        }

        $this->flash('success', 'Pemasok ' . $nama . ' berhasil ditambahkan');
        $this->redirect('pemasok');
    }

    public function edit(string $id): void
    {
        $statement = Database::connection()->prepare('SELECT * FROM pemasok WHERE id = :id');
        $statement->execute(['id' => $id]);
        $supplier = $statement->fetch();

        if (!$supplier) {
            $this->notFound('Pemasok tidak ditemukan');
        }

        $this->render('pemasok.form', [
            'title'    => 'Ubah Pemasok — Sinar Mart',
            'supplier' => $supplier,
            'mode'     => 'edit',
        ]);
    }

    public function update(string $id): void
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT * FROM pemasok WHERE id = :id');
        $statement->execute(['id' => $id]);
        $supplier = $statement->fetch();

        if (!$supplier) {
            $this->notFound('Pemasok tidak ditemukan');
        }

        $nama = (string) $this->input('nama', '');
        $kontak = (string) $this->input('kontak', '');

        if ($nama === '') {
            $this->flash('danger', 'Nama pemasok harus diisi');
            $this->redirect('pemasok/' . $id . '/edit');
        }

        $pdo->prepare('UPDATE pemasok SET nama = :nama, kontak = :kontak WHERE id = :id')
            ->execute(['nama' => $nama, 'kontak' => $kontak ?: null, 'id' => $id]);

        $pdo->prepare(
            'INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
             VALUES (:pengguna, :tabel, :aksi, :lama, :baru, :alasan)'
        )->execute([
            'pengguna' => Auth::id(),
            'tabel'    => 'pemasok',
            'aksi'     => 'UBAH_PEMASOK',
            'lama'     => $supplier['nama'] . ' / ' . ($supplier['kontak'] ?? '-'),
            'baru'     => $nama . ' / ' . ($kontak ?: '-'),
            'alasan'   => 'Pembaruan data pemasok',
        ]);

        $this->flash('success', 'Data pemasok berhasil diperbarui');
        $this->redirect('pemasok');
    }
}