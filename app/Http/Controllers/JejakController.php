<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;

final class JejakController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $tabel = (string) $this->query('tabel', 'semua');
        $search = (string) $this->query('q', '');
        $pengguna = (string) $this->query('pengguna', '');
        $page = max(1, (int) $this->query('halaman', 1));
        $perPage = 25;

        $conditions = [];
        $params = [];

        if ($tabel !== '' && $tabel !== 'semua') {
            $conditions[] = 'j.tabel = :tabel';
            $params['tabel'] = $tabel;
        }

        if ($pengguna !== '') {
            $conditions[] = 'j.pengguna_id = :pengguna';
            $params['pengguna'] = $pengguna;
        }

        if ($search !== '') {
            $conditions[] = '(j.aksi LIKE :search OR j.alasan LIKE :search OR j.nilai_lama LIKE :search OR j.nilai_baru LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $pdo->prepare("SELECT COUNT(*) FROM jejak_perubahan j {$where}");
        $count->execute($params);
        $totalRows = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $totalPages);

        $statement = $pdo->prepare(
            "SELECT j.*, p.nama AS pengguna, p.peran
             FROM jejak_perubahan j
             JOIN pengguna p ON p.id = j.pengguna_id
             {$where}
             ORDER BY j.waktu DESC, j.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();
        $entries = $statement->fetchAll();

        $tables = $pdo->query('SELECT DISTINCT tabel FROM jejak_perubahan ORDER BY tabel ASC')->fetchAll(PDO::FETCH_COLUMN);
        $users = $pdo->query('SELECT id, nama FROM pengguna ORDER BY nama ASC')->fetchAll();

        $actionCounts = $pdo->query(
            "SELECT aksi, COUNT(*) AS jumlah FROM jejak_perubahan GROUP BY aksi ORDER BY jumlah DESC LIMIT 6"
        )->fetchAll();

        $this->render('jejak.index', [
            'title'        => 'Jejak Perubahan — Sinar Mart',
            'entries'      => $entries,
            'tables'       => $tables,
            'users'        => $users,
            'actionCounts' => $actionCounts,
            'filters'      => ['tabel' => $tabel, 'q' => $search, 'pengguna' => $pengguna],
            'page'         => $page,
            'totalPages'   => $totalPages,
            'totalRows'    => $totalRows,
        ]);
    }
}