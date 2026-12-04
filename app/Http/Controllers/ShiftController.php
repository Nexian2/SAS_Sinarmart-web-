<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

final class ShiftController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $isOwner = Auth::role() === 'pemilik';
        $params = [];

        $condition = '';
        if (!$isOwner) {
            $condition = ' WHERE s.kasir_id = :kasir';
            $params['kasir'] = Auth::id();
        }

        $statement = $pdo->prepare(
            "SELECT s.*, p.nama AS kasir,
                    COUNT(t.id) AS jumlah_transaksi,
                    COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'tunai' THEN t.total ELSE 0 END), 0) AS tunai,
                    COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'qris' THEN t.total ELSE 0 END), 0) AS qris,
                    COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'transfer' THEN t.total ELSE 0 END), 0) AS transfer,
                    COALESCE(SUM(CASE WHEN t.status = 'lunas' THEN t.total ELSE 0 END), 0) AS total_penjualan,
                    s.modal_awal + COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'tunai' THEN t.total ELSE 0 END), 0) - s.pengeluaran AS uang_seharusnya
             FROM shift s
             JOIN pengguna p ON p.id = s.kasir_id
             LEFT JOIN transaksi t ON t.shift_id = s.id
             {$condition}
             GROUP BY s.id, p.nama
             ORDER BY s.waktu_buka DESC"
        );
        $statement->execute($params);
        $shifts = $statement->fetchAll();

        $openShift = null;
        foreach ($shifts as $shift) {
            if ($shift['waktu_tutup'] === null && (int) $shift['terkunci'] === 0) {
                $openShift = $shift;
                break;
            }
        }

        $summary = [
            'total_shift'   => count($shifts),
            'terbuka'       => 0,
            'ditutup'       => 0,
            'total_selisih' => 0.0,
        ];

        foreach ($shifts as $shift) {
            if ($shift['waktu_tutup'] === null) {
                $summary['terbuka']++;
            } else {
                $summary['ditutup']++;
                $summary['total_selisih'] += (float) ($shift['selisih'] ?? 0);
            }
        }

        $this->render('shift.index', [
            'title'     => 'Shift Kasir — Sinar Mart',
            'shifts'    => $shifts,
            'openShift' => $isOwner ? null : $openShift,
            'summary'   => $summary,
            'isOwner'   => $isOwner,
        ]);
    }

    public function show(string $id): void
    {
        $pdo = Database::connection();
        $isOwner = Auth::role() === 'pemilik';

        $statement = $pdo->prepare(
            "SELECT s.*, p.nama AS kasir,
                    COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'tunai' THEN t.total ELSE 0 END), 0) AS tunai,
                    COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'qris' THEN t.total ELSE 0 END), 0) AS qris,
                    COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'transfer' THEN t.total ELSE 0 END), 0) AS transfer,
                    COALESCE(SUM(CASE WHEN t.status = 'lunas' THEN t.total ELSE 0 END), 0) AS total_penjualan,
                    SUM(CASE WHEN t.status = 'lunas' THEN 1 ELSE 0 END) AS jumlah_transaksi,
                    s.modal_awal + COALESCE(SUM(CASE WHEN t.status = 'lunas' AND t.metode_bayar = 'tunai' THEN t.total ELSE 0 END), 0) - s.pengeluaran AS uang_seharusnya
             FROM shift s
             JOIN pengguna p ON p.id = s.kasir_id
             LEFT JOIN transaksi t ON t.shift_id = s.id
             WHERE s.id = :id
             GROUP BY s.id, p.nama"
        );
        $statement->execute(['id' => $id]);
        $shift = $statement->fetch();

        if (!$shift) {
            $this->notFound('Shift tidak ditemukan');
        }

        if (!$isOwner && (int) $shift['kasir_id'] !== (int) Auth::id()) {
            http_response_code(403);
            \App\Core\View::render('errors.403', ['title' => 'Akses Ditolak']);
            return;
        }

        $statement = $pdo->prepare(
            "SELECT t.id, t.no_transaksi, t.waktu, t.total, t.metode_bayar, t.status,
                    (SELECT COALESCE(SUM(dt.jumlah), 0) FROM detail_transaksi dt WHERE dt.transaksi_id = t.id) AS qty
             FROM transaksi t
             WHERE t.shift_id = :shift
             ORDER BY t.waktu DESC, t.id DESC"
        );
        $statement->execute(['shift' => $id]);
        $transactions = $statement->fetchAll();

        $this->render('shift.show', [
            'title'        => 'Detail Shift — Sinar Mart',
            'shift'        => $shift,
            'transactions' => $transactions,
            'isOwner'      => $isOwner,
        ]);
    }

    public function open(): void
    {
        $modal = preg_replace('/[^0-9]/', '', (string) $this->input('modal_awal', '0'));
        $modal = (float) ($modal === '' ? 0 : $modal);
        $shiftKe = (int) $this->input('shift_ke', 1);

        if ($modal < 0) {
            $this->flash('danger', 'Modal awal tidak boleh negatif');
            $this->redirect('shift');
        }

        if (!in_array($shiftKe, [1, 2], true)) {
            $this->flash('danger', 'Pilihan shift harus Shift 1 atau Shift 2');
            $this->redirect('shift');
        }

        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();

            $statement = $pdo->prepare(
                "SELECT id FROM shift
                 WHERE kasir_id = :kasir AND terkunci = 0 AND waktu_tutup IS NULL
                 FOR UPDATE"
            );
            $statement->execute(['kasir' => Auth::id()]);

            if ($statement->fetch()) {
                throw new RuntimeException('Masih ada shift terbuka. Tutup shift itu dulu');
            }

            $pdo->prepare(
                'INSERT INTO shift (kasir_id, shift_ke, waktu_buka, modal_awal, terkunci)
                 VALUES (:kasir, :shift_ke, :waktu, :modal, 0)'
            )->execute([
                'kasir'    => Auth::id(),
                'shift_ke' => $shiftKe,
                'waktu'    => date('Y-m-d H:i:s'),
                'modal'    => $modal,
            ]);

            $shiftId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                 VALUES (:pengguna, 'shift', 'BUKA_SHIFT', NULL, :baru, 'Kasir membuka shift baru')"
            )->execute([
                'pengguna' => Auth::id(),
                'baru'     => 'Shift ' . $shiftKe . ' #' . $shiftId . ' modal awal ' . rupiah($modal),
            ]);

            $pdo->commit();
        } catch (RuntimeException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->flash('danger', $exception->getMessage());
            $this->redirect('shift');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = str_contains($exception->getMessage(), 'Kasir masih memiliki shift terbuka')
                ? 'Masih ada shift terbuka'
                : 'Gagal membuka shift';
            $this->flash('danger', $message);
            $this->redirect('shift');
        }

        $this->flash('success', 'Shift berhasil dibuka dengan modal awal ' . rupiah($modal));
        $this->redirect('shift');
    }

    public function close(string $id): void
    {
        $pdo = Database::connection();
        $cashRaw = preg_replace('/[^0-9]/', '', (string) $this->input('uang_fisik', ''));
        $cash = (float) ($cashRaw === '' ? 0 : $cashRaw);
        $note = trim((string) $this->input('catatan', ''));
        $expensePosted = isset($_POST['pengeluaran']);
        $expenseRaw = preg_replace('/[^0-9]/', '', (string) $this->input('pengeluaran', '0'));
        $expense = (float) ($expenseRaw === '' ? 0 : $expenseRaw);
        $expenseNote = trim((string) $this->input('pengeluaran_catatan', ''));

        try {
            [$expected, $difference, $sales, $expense] = Database::transaction(
                function (PDO $pdo) use ($id, $cash, $note, $expense, $expensePosted, $expenseNote): array {
                    $statement = $pdo->prepare(
                        'SELECT * FROM shift WHERE id = :id FOR UPDATE'
                    );
                    $statement->execute(['id' => $id]);
                    $shift = $statement->fetch();

                    if (!$shift) {
                        throw new RuntimeException('Shift tidak ditemukan');
                    }

                    if ((int) $shift['kasir_id'] !== (int) Auth::id()) {
                        throw new RuntimeException('Shift hanya bisa ditutup oleh kasir yang membukanya');
                    }

                    if ($shift['waktu_tutup'] !== null || (int) $shift['terkunci'] === 1) {
                        throw new RuntimeException('Shift ini sudah ditutup dan terkunci');
                    }

                    if ($expensePosted) {
                        $finalExpense = $expense;
                    } else {
                        $finalExpense = (float) $shift['pengeluaran'];
                    }

                    if ($finalExpense < 0) {
                        throw new RuntimeException('Pengeluaran kas laci tidak boleh negatif');
                    }

                    $statement = $pdo->prepare(
                        "SELECT COALESCE(SUM(total), 0)
                         FROM transaksi
                         WHERE shift_id = :shift AND status = 'lunas' AND metode_bayar = 'tunai'"
                    );
                    $statement->execute(['shift' => $id]);
                    $cashSales = (float) $statement->fetchColumn();

                    $expected = (float) $shift['modal_awal'] + $cashSales - $finalExpense;
                    $difference = round($cash - $expected, 2);
                    $differenceLabel = ($difference < 0 ? '-' : ($difference > 0 ? '+' : '')) . rupiah(abs($difference));

                    $clarification = trim((string) ($shift['catatan_klarifikasi'] ?? ''));
                    if ($note !== '') {
                        $clarification = $clarification === ''
                            ? $note
                            : $clarification . "\nCatatan tutup shift: " . $note;
                    }

                    $expenseNote = $expenseNote !== '' ? $expenseNote : (string) ($shift['pengeluaran_catatan'] ?? '');

                    $pdo->prepare(
                        'UPDATE shift
                         SET waktu_tutup = :waktu, uang_fisik = :fisik, selisih = :selisih,
                             pengeluaran = :pengeluaran, pengeluaran_catatan = :pengeluaran_catatan,
                             terkunci = 1, catatan_klarifikasi = :catatan
                         WHERE id = :id'
                    )->execute([
                        'waktu'               => date('Y-m-d H:i:s'),
                        'fisik'               => $cash,
                        'selisih'             => $difference,
                        'pengeluaran'         => $finalExpense,
                        'pengeluaran_catatan' => $expenseNote !== '' ? $expenseNote : null,
                        'catatan'             => $clarification !== '' ? $clarification : null,
                        'id'                  => $id,
                    ]);

                    $pdo->prepare(
                        "INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
                         VALUES (:pengguna, 'shift', 'TUTUP_SHIFT', 'terbuka', 'terkunci', :alasan)"
                    )->execute([
                        'pengguna' => Auth::id(),
                        'alasan'   => 'Shift ' . (int) $shift['shift_ke'] . ' #' . $id . ' ditutup. Uang fisik ' . rupiah($cash) .
                            ', pengeluaran ' . rupiah($finalExpense) .
                            ', uang seharusnya ' . rupiah($expected) .
                            ', selisih ' . $differenceLabel .
                            ($note !== '' ? '. Catatan: ' . $note : ''),
                    ]);

                    return [$expected, $difference, $cashSales, $finalExpense];
                }
            );
        } catch (RuntimeException $exception) {
            $this->flash('danger', $exception->getMessage());
            $this->redirect('shift/' . $id);
        } catch (PDOException $exception) {
            $this->flash('danger', 'Gagal menutup shift: ' . (config('app.debug') ? $exception->getMessage() : 'kesalahan database'));
            $this->redirect('shift/' . $id);
        }

        $differenceLabel = ($difference < 0 ? '-' : ($difference > 0 ? '+' : '')) . rupiah(abs($difference));
        $message = 'Shift ditutup. Penjualan tunai ' . rupiah($sales) .
            ', pengeluaran ' . rupiah($expense) .
            ', uang seharusnya ' . rupiah($expected) .
            ', uang fisik ' . rupiah($cash) .
            ', selisih ' . $differenceLabel;

        $this->flash($difference < 0 ? 'warning' : 'success', $message);
        $this->redirect('shift/' . $id);
    }
}