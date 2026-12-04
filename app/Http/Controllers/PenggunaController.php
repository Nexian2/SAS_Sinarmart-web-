<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;

final class PenggunaController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $users = $pdo->query(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM shift s WHERE s.kasir_id = p.id) AS jumlah_shift,
                    (SELECT MAX(s.waktu_buka) FROM shift s WHERE s.kasir_id = p.id) AS shift_terakhir
             FROM pengguna p
             ORDER BY FIELD(p.peran, 'pemilik', 'admin_gudang', 'kasir', 'pemasok'), p.nama ASC"
        )->fetchAll();

        $roleCounts = ['pemilik' => 0, 'admin_gudang' => 0, 'kasir' => 0, 'pemasok' => 0, 'nonaktif' => 0];
        foreach ($users as $user) {
            if ((int) $user['aktif'] === 0) {
                $roleCounts['nonaktif']++;
            } else {
                $roleCounts[$user['peran']]++;
            }
        }

        $this->render('pengguna.index', [
            'title'      => 'Kelola Pengguna — Sinar Mart',
            'users'      => $users,
            'roleCounts' => $roleCounts,
        ]);
    }

    public function create(): void
    {
        $this->render('pengguna.form', [
            'title' => 'Tambah Pengguna — Sinar Mart',
            'user'  => [
                'id'             => null,
                'nama'           => '',
                'username'       => '',
                'peran'          => 'kasir',
                'jenis_kelamin'  => 'P',
                'aktif'          => 1,
            ],
            'mode'  => 'create',
        ]);
    }

    public function store(): void
    {
        $nama = (string) $this->input('nama', '');
        $username = strtolower((string) $this->input('username', ''));
        $password = (string) $this->input('password', '');
        $passwordConfirm = (string) $this->input('password_confirm', '');
        $peran = (string) $this->input('peran', 'kasir');
        $jenisKelamin = (string) $this->input('jenis_kelamin', 'L');
        $aktif = (int) $this->input('aktif', 0) === 1 ? 1 : 0;

        $errors = $this->validateUser($nama, $username, $peran, $password, $passwordConfirm, true);

        if (!in_array($jenisKelamin, ['L', 'P'], true)) {
            $errors[] = 'Avatar pengguna tidak valid';
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->flash('danger', $error);
            }
            $this->rememberOld($_POST);
            $this->redirect('pengguna/create');
        }

        try {
            Database::connection()->prepare(
                'INSERT INTO pengguna (nama, username, password_hash, peran, jenis_kelamin, aktif)
                 VALUES (:nama, :username, :hash, :peran, :jenis_kelamin, :aktif)'
            )->execute([
                'nama'           => $nama,
                'username'       => $username,
                'hash'           => password_hash($password, PASSWORD_BCRYPT),
                'peran'          => $peran,
                'jenis_kelamin'  => $jenisKelamin,
                'aktif'          => $aktif,
            ]);
        } catch (PDOException $exception) {
            $this->flash('danger', $exception->getCode() === '23000'
                ? 'Username sudah dipakai. Pilih username lain'
                : 'Gagal menambah pengguna');
            $this->rememberOld($_POST);
            $this->redirect('pengguna/create');
        }

        $this->audit('TAMBAH_AKUN', null, $nama . ' (' . $username . ') sebagai ' . role_label($peran), 'Akun baru dibuat');
        $this->flash('success', 'Pengguna ' . $nama . ' berhasil ditambahkan');
        $this->redirect('pengguna');
    }

    public function edit(string $id): void
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT * FROM pengguna WHERE id = :id');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        if (!$user) {
            $this->notFound('Pengguna tidak ditemukan');
        }

        $this->render('pengguna.form', [
            'title' => 'Ubah Pengguna — Sinar Mart',
            'user'  => $user,
            'mode'  => 'edit',
        ]);
    }

    public function update(string $id): void
    {
        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT * FROM pengguna WHERE id = :id');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        if (!$user) {
            $this->notFound('Pengguna tidak ditemukan');
        }

        $nama = (string) $this->input('nama', '');
        $username = strtolower((string) $this->input('username', ''));
        $password = (string) $this->input('password', '');
        $passwordConfirm = (string) $this->input('password_confirm', '');
        $peran = (string) $this->input('peran', $user['peran']);
        $jenisKelamin = (string) $this->input('jenis_kelamin', $user['jenis_kelamin'] ?? 'L');
        $aktif = (int) $this->input('aktif', 0) === 1 ? 1 : 0;

        if ((int) $id === (int) Auth::id()) {
            $aktif = 1;
            $peran = 'pemilik';
        }

        $errors = $this->validateUser(
            $nama,
            $username,
            $peran,
            $password,
            $passwordConfirm,
            false,
            (int) $id
        );

        if (!in_array($jenisKelamin, ['L', 'P'], true)) {
            $errors[] = 'Avatar pengguna tidak valid';
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                $this->flash('danger', $error);
            }
            $this->redirect('pengguna/' . $id . '/edit');
        }

        $hash = $password !== '' ? password_hash($password, PASSWORD_BCRYPT) : $user['password_hash'];

        try {
            $pdo->prepare(
                'UPDATE pengguna SET nama = :nama, username = :username, password_hash = :hash,
                        peran = :peran, jenis_kelamin = :jenis_kelamin, aktif = :aktif
                 WHERE id = :id'
            )->execute([
                'nama'           => $nama,
                'username'       => $username,
                'hash'           => $hash,
                'peran'          => $peran,
                'jenis_kelamin'  => $jenisKelamin,
                'aktif'          => $aktif,
                'id'             => $id,
            ]);
        } catch (PDOException $exception) {
            $this->flash('danger', $exception->getCode() === '23000'
                ? 'Username sudah dipakai'
                : 'Gagal memperbarui pengguna');
            $this->redirect('pengguna/' . $id . '/edit');
        }

        $changes = [];
        if ($user['nama'] !== $nama) {
            $changes[] = 'nama: ' . $user['nama'] . ' → ' . $nama;
        }
        if ($user['username'] !== $username) {
            $changes[] = 'username: ' . $user['username'] . ' → ' . $username;
        }
        if ($user['peran'] !== $peran) {
            $changes[] = 'peran: ' . role_label($user['peran']) . ' → ' . role_label($peran);
        }
        if (($user['jenis_kelamin'] ?? 'L') !== $jenisKelamin) {
            $changes[] = 'avatar: ' . (($user['jenis_kelamin'] ?? 'L') === 'P' ? 'perempuan' : 'laki-laki')
                . ' → ' . ($jenisKelamin === 'P' ? 'perempuan' : 'laki-laki');
        }
        if ((int) $user['aktif'] !== $aktif) {
            $changes[] = 'status: ' . ((int) $user['aktif'] === 1 ? 'aktif' : 'nonaktif') . ' → ' . ($aktif === 1 ? 'aktif' : 'nonaktif');
        }
        if ($password !== '') {
            $changes[] = 'password diganti';
        }

        $this->audit(
            'UBAH_AKUN',
            $user['username'],
            $nama . ' (' . $username . ')',
            $changes === [] ? 'Tidak ada perubahan data' : implode('; ', $changes)
        );

        $this->flash('success', 'Data pengguna berhasil diperbarui');
        $this->redirect('pengguna');
    }

    public function deactivate(string $id): void
    {
        if ((int) $id === (int) Auth::id()) {
            $this->flash('danger', 'Tidak bisa menonaktifkan akun sendiri');
            $this->redirect('pengguna');
        }

        $pdo = Database::connection();
        $statement = $pdo->prepare('SELECT * FROM pengguna WHERE id = :id');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        if (!$user) {
            $this->notFound('Pengguna tidak ditemukan');
        }

        if ((int) $user['aktif'] === 0) {
            $this->flash('warning', 'Akun itu sudah nonaktif');
            $this->redirect('pengguna');
        }

        $pdo->prepare('UPDATE pengguna SET aktif = 0 WHERE id = :id')->execute(['id' => $id]);
        $this->audit('NONAKTIFKAN_AKUN', $user['username'], 'nonaktif', 'Akun dinonaktifkan (tidak dihapus)');

        $this->flash('success', 'Akun ' . $user['nama'] . ' dinonaktifkan');
        $this->redirect('pengguna');
    }

    private function validateUser(
        string $nama,
        string $username,
        string $peran,
        string $password,
        string $passwordConfirm,
        bool $requirePassword,
        ?int $exceptId = null
    ): array {
        $errors = [];

        if ($nama === '') {
            $errors[] = 'Nama harus diisi';
        }

        if (!preg_match('/^[a-z0-9_.-]{3,50}$/', $username)) {
            $errors[] = 'Username 3–50 karakter, hanya huruf kecil, angka, titik, garis bawah, atau tanda hubung';
        } else {
            $sql = 'SELECT COUNT(*) FROM pengguna WHERE username = :username';
            $params = ['username' => $username];
            if ($exceptId !== null) {
                $sql .= ' AND id <> :id';
                $params['id'] = $exceptId;
            }
            $check = Database::connection()->prepare($sql);
            $check->execute($params);
            if ((int) $check->fetchColumn() > 0) {
                $errors[] = 'Username sudah dipakai';
            }
        }

        if (!in_array($peran, ['pemilik', 'admin_gudang', 'kasir', 'pemasok'], true)) {
            $errors[] = 'Peran tidak valid';
        }

        if ($requirePassword && $password === '') {
            $errors[] = 'Password harus diisi untuk akun baru';
        }

        if ($password !== '' && mb_strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter';
        }

        if ($password !== '' && $password !== $passwordConfirm) {
            $errors[] = 'Konfirmasi password tidak cocok';
        }

        return $errors;
    }

    private function audit(string $action, ?string $old, ?string $new, ?string $reason): void
    {
        Database::connection()->prepare(
            'INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
             VALUES (:pengguna, :tabel, :aksi, :lama, :baru, :alasan)'
        )->execute([
            'pengguna' => Auth::id(),
            'tabel'    => 'pengguna',
            'aksi'     => $action,
            'lama'     => $old,
            'baru'     => $new,
            'alasan'   => $reason,
        ]);
    }
}