<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;

final class TransaksiController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $isOwner = Auth::role() === 'pemilik';
        $userId = (int) Auth::id();

        $tanggal = (string) $this->query('tanggal', '');
        $status = (string) $this->query('status', 'semua');
        $metode = (string) $this->query('metode', 'semua');
        $search = (string) $this->query('q', '');
        $page = max(1, (int) $this->query('halaman', 1));
        $perPage = 20;

        $conditions = [];
        $params = [];

        if (!$isOwner) {
            $conditions[] = 's.kasir_id = :kasir';
            $params['kasir'] = $userId;
        }

        if ($tanggal !== '' && $this->validateDate($tanggal)[0]) {
            $conditions[] = 'DATE(t.waktu) = :tanggal';
            $params['tanggal'] = $tanggal;
        }

        if (in_array($status, ['lunas', 'diduga_duplikat'], true)) {
            $conditions[] = 't.status = :status';
            $params['status'] = $status;
        }

        if (in_array($metode, ['tunai', 'qris', 'transfer'], true)) {
            $conditions[] = 't.metode_bayar = :metode';
            $params['metode'] = $metode;
        }

        if ($search !== '') {
            $conditions[] = 't.no_transaksi LIKE :search';
            $params['search'] = '%' . $search . '%';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $pdo->prepare(
            "SELECT COUNT(*) FROM transaksi t JOIN shift s ON s.id = t.shift_id {$where}"
        );
        $count->execute($params);
        $totalRows = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $totalPages);

        $statement = $pdo->prepare(
            "SELECT t.*, s.kasir_id, p.nama AS kasir,
                    (SELECT COUNT(*) FROM detail_transaksi dt WHERE dt.transaksi_id = t.id) AS jumlah_item,
                    (SELECT COALESCE(SUM(dt.jumlah), 0) FROM detail_transaksi dt WHERE dt.transaksi_id = t.id) AS total_qty
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             JOIN pengguna p ON p.id = s.kasir_id
             {$where}
             ORDER BY t.waktu DESC, t.id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();
        $transactions = $statement->fetchAll();

        $summarySql = "SELECT COUNT(*) AS jumlah,
                              COALESCE(SUM(CASE WHEN t.status = 'lunas' THEN t.total ELSE 0 END), 0) AS omzet,
                              COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'tunai' THEN t.total ELSE 0 END), 0) AS tunai,
                              COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'qris' THEN t.total ELSE 0 END), 0) AS qris,
                              COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'transfer' THEN t.total ELSE 0 END), 0) AS transfer,
                              SUM(CASE WHEN t.status = 'diduga_duplikat' THEN 1 ELSE 0 END) AS duplikat
                       FROM transaksi t JOIN shift s ON s.id = t.shift_id {$where}";
        $summaryStatement = $pdo->prepare($summarySql);
        $summaryStatement->execute($params);
        $summary = $summaryStatement->fetch();

        $duplicateCandidates = [];
        $markedDuplicates = 0;

        if ($isOwner) {
            $duplicateCandidates = $pdo->query(
                "SELECT a.id AS id_a, b.id AS id_b, a.no_transaksi AS no_a, b.no_transaksi AS no_b,
                        a.total, a.waktu AS waktu_a, b.waktu AS waktu_b, p.nama AS kasir
                 FROM transaksi a
                 JOIN transaksi b ON b.shift_id = a.shift_id AND b.total = a.total AND b.id > a.id
                 JOIN shift s ON s.id = a.shift_id
                 JOIN pengguna p ON p.id = s.kasir_id
                 WHERE a.status = 'lunas' AND b.status = 'lunas'
                   AND (a.kunci_idempoten IS NULL OR b.kunci_idempoten IS NULL)
                   AND ABS(TIMESTAMPDIFF(SECOND, a.waktu, b.waktu)) <= 300
                 ORDER BY a.waktu DESC
                 LIMIT 10"
            )->fetchAll();

            $markedDuplicates = (int) $pdo->query(
                "SELECT COUNT(*) FROM transaksi WHERE status = 'diduga_duplikat'"
            )->fetchColumn();
        }

        $this->render('transaksi.index', [
            'title'               => 'Transaksi — Sinar Mart',
            'transactions'        => $transactions,
            'summary'             => $summary,
            'filters'             => [
                'tanggal' => $tanggal,
                'status'  => $status,
                'metode'  => $metode,
                'q'       => $search,
            ],
            'page'                => $page,
            'totalPages'          => $totalPages,
            'totalRows'           => $totalRows,
            'isOwner'             => $isOwner,
            'duplicateCandidates' => $duplicateCandidates,
            'markedDuplicates'    => $markedDuplicates,
        ]);
    }

    public function show(string $id): void
    {
        $pdo = Database::connection();
        $isOwner = Auth::role() === 'pemilik';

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

        if (!$isOwner && (int) $transaction['kasir_id'] !== (int) Auth::id()) {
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

        $audit = $pdo->prepare(
            "SELECT j.*, p.nama AS pengguna
             FROM jejak_perubahan j
             JOIN pengguna p ON p.id = j.pengguna_id
             WHERE j.tabel = 'transaksi' AND j.alasan LIKE :ref
             ORDER BY j.waktu DESC"
        );
        $audit->execute(['ref' => $transaction['no_transaksi'] . '%']);
        $auditTrail = $audit->fetchAll();

        $candidates = [];
        if ($isOwner && $transaction['status'] === 'lunas') {
            $statement = $pdo->prepare(
                "SELECT b.id, b.no_transaksi, b.waktu, b.total,
                        ABS(TIMESTAMPDIFF(SECOND, a.waktu, b.waktu)) AS beda_detik
                 FROM transaksi a
                 JOIN transaksi b ON b.shift_id = a.shift_id AND b.total = a.total AND b.id <> a.id
                 WHERE a.id = :id AND b.status = 'lunas'
                   AND (a.kunci_idempoten IS NULL OR b.kunci_idempoten IS NULL)
                   AND ABS(TIMESTAMPDIFF(SECOND, a.waktu, b.waktu)) <= 300
                 ORDER BY b.waktu ASC"
            );
            $statement->execute(['id' => $id]);
            $candidates = $statement->fetchAll();
        }

        $this->render('transaksi.show', [
            'title'       => 'Detail Transaksi — Sinar Mart',
            'transaction' => $transaction,
            'items'       => $items,
            'auditTrail'  => $auditTrail,
            'candidates'  => $candidates,
            'isOwner'     => $isOwner,
        ]);
    }

    public function markDuplicate(string $id): void
    {
        $pdo = Database::connection();
        $reason = trim((string) $this->input('alasan', ''));

        if (mb_strlen($reason) < 8) {
            $this->flash('danger', 'Isi alasan penandaan minimal 8 karakter');
            $this->redirect('transaksi/' . $id);
        }

        $statement = $pdo->prepare('SELECT * FROM transaksi WHERE id = :id FOR UPDATE');
        $pdo->beginTransaction();

        try {
            $statement->execute(['id' => $id]);
            $transaction = $statement->fetch();

            if (!$transaction) {
                throw new \RuntimeException('Transaksi tidak ditemukan');
            }

            if ($transaction['status'] !== 'lunas') {
                throw new \RuntimeException('Transaksi ini sudah ditandai sebagai duplikat');
            }

            $pdo->prepare("UPDATE transaksi SET status = 'diduga_duplikat' WHERE id = :id")
                ->execute(['id' => $id]);

            $pdo->prepare(
                "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                 VALUES (:pengguna, 'transaksi', 'TANDAI_DUPLIKAT', 'lunas', 'diduga_duplikat', :alasan)"
            )->execute([
                'pengguna' => Auth::id(),
                'alasan'   => $transaction['no_transaksi'] . ': ' . $reason,
            ]);

            $pdo->commit();
        } catch (\RuntimeException $exception) {
            $pdo->rollBack();
            $this->flash('danger', $exception->getMessage());
            $this->redirect('transaksi/' . $id);
        } catch (PDOException $exception) {
            $pdo->rollBack();
            $this->flash(
                'danger',
                'Penandaan gagal: ' . (config('app.debug') ? $exception->getMessage() : 'transaksi terkunci oleh aturan database')
            );
            $this->redirect('transaksi/' . $id);
        }

        $this->flash(
            'success',
            'Transaksi ' . $transaction['no_transaksi'] . ' ditandai sebagai duplikat. Transaksi tidak dihapus dan tetap tercatat di jejak perubahan'
        );
        $this->redirect('transaksi/' . $id);
    }
}