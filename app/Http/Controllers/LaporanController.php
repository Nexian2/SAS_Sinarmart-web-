<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Controller;
use App\Core\Database;
use DateTimeImmutable;

final class LaporanController extends Controller
{
    public function index(): void
    {
        $pdo = Database::connection();
        $jenis = (string) $this->query('jenis', 'harian');
        if (!in_array($jenis, ['harian', 'mingguan', 'bulanan'], true)) {
            $jenis = 'harian';
        }

        $latest = $pdo->query("SELECT MAX(DATE(waktu)) FROM transaksi WHERE status = 'lunas'")->fetchColumn();
        $today = date('Y-m-d');
        $anchor = (string) $this->query('tanggal', '');

        if ($anchor === '' || !$this->isValidDate($anchor)) {
            $hasToday = (int) $pdo->query(
                "SELECT COUNT(*) FROM transaksi WHERE status = 'lunas' AND DATE(waktu) = CURDATE()"
            )->fetchColumn() > 0;

            $anchor = $hasToday ? $today : ($latest ?: $today);
        }

        [$start, $end, $label] = $this->period($jenis, $anchor);

        $statement = $pdo->prepare(
            "SELECT COUNT(*) AS jumlah_transaksi, COALESCE(SUM(total), 0) AS omzet
             FROM transaksi
             WHERE status = 'lunas' AND DATE(waktu) BETWEEN :mulai AND :selesai"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $sales = $statement->fetch();

        $statement = $pdo->prepare(
            "SELECT COALESCE(SUM((dt.harga_satuan - dt.harga_beli) * dt.jumlah), 0) AS laba_kotor,
                    COALESCE(SUM(dt.jumlah), 0) AS item_terjual
             FROM detail_transaksi dt
             JOIN transaksi t ON t.id = dt.transaksi_id
             WHERE t.status = 'lunas' AND DATE(t.waktu) BETWEEN :mulai AND :selesai"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $profit = $statement->fetch();

        $statement = $pdo->prepare(
            "SELECT DATE(t.waktu) AS tanggal, COUNT(*) AS jumlah, SUM(t.total) AS omzet
             FROM transaksi t
             WHERE t.status = 'lunas' AND DATE(t.waktu) BETWEEN :mulai AND :selesai
             GROUP BY DATE(t.waktu)
             ORDER BY tanggal ASC"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $rawDaily = [];
        foreach ($statement->fetchAll() as $row) {
            $rawDaily[$row['tanggal']] = $row;
        }

        $daily = [];
        $cursor = new DateTimeImmutable($start);
        $last = new DateTimeImmutable($end);
        while ($cursor <= $last) {
            $key = $cursor->format('Y-m-d');
            $daily[] = [
                'tanggal' => $key,
                'label'   => $cursor->format('d/m'),
                'omzet'   => (float) ($rawDaily[$key]['omzet'] ?? 0),
                'jumlah'  => (int) ($rawDaily[$key]['jumlah'] ?? 0),
            ];
            $cursor = $cursor->modify('+1 day');
        }
        $dailyMax = max(array_column($daily, 'omzet')) ?: 1;

        $statement = $pdo->prepare(
            "SELECT dt.kode_barang, b.nama, b.satuan,
                    SUM(dt.jumlah) AS qty,
                    SUM(dt.jumlah * dt.harga_satuan) AS omzet,
                    SUM((dt.harga_satuan - dt.harga_beli) * dt.jumlah) AS laba
             FROM detail_transaksi dt
             JOIN transaksi t ON t.id = dt.transaksi_id
             JOIN barang b ON b.kode = dt.kode_barang
             WHERE t.status = 'lunas' AND DATE(t.waktu) BETWEEN :mulai AND :selesai
             GROUP BY dt.kode_barang, b.nama, b.satuan
             ORDER BY qty DESC, omzet DESC
             LIMIT 10"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $bestSellers = $statement->fetchAll();

        $statement = $pdo->prepare(
            "SELECT metode_bayar, COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet
             FROM transaksi
             WHERE status = 'lunas' AND DATE(waktu) BETWEEN :mulai AND :selesai
             GROUP BY metode_bayar
             ORDER BY omzet DESC"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $byMethod = $statement->fetchAll();

        $statement = $pdo->prepare(
            "SELECT p.nama AS kasir, p.nama AS nama, p.username, p.jenis_kelamin,
                    COUNT(t.id) AS jumlah, COALESCE(SUM(t.total), 0) AS omzet
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             JOIN pengguna p ON p.id = s.kasir_id
             WHERE t.status = 'lunas' AND DATE(t.waktu) BETWEEN :mulai AND :selesai
             GROUP BY p.id, p.nama, p.username, p.jenis_kelamin
             ORDER BY omzet DESC"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $byCashier = $statement->fetchAll();

        $statement = $pdo->prepare(
            "SELECT COALESCE(SUM(d.jumlah_rusak * b.harga_beli), 0)
             FROM penerimaan p
             JOIN detail_penerimaan d ON d.penerimaan_id = p.id
             JOIN barang b ON b.kode = d.kode_barang
             WHERE p.status_verifikasi = 'disetujui' AND DATE(p.tanggal) BETWEEN :mulai AND :selesai"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $lossReceipt = (float) $statement->fetchColumn();

        $statement = $pdo->prepare(
            "SELECT COALESCE(SUM(r.jumlah * b.harga_beli), 0)
             FROM retur r
             JOIN transaksi t ON t.id = r.transaksi_id
             JOIN barang b ON b.kode = r.kode_barang
             WHERE r.status = 'disetujui' AND r.layak_jual = 0
               AND DATE(t.waktu) BETWEEN :mulai AND :selesai"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $lossReturn = (float) $statement->fetchColumn();

        $lowStock = $pdo->query(
            "SELECT kode, nama, satuan, stok, stok_minimum
             FROM barang WHERE aktif = 1 AND stok <= stok_minimum
             ORDER BY (stok - stok_minimum) ASC, nama ASC"
        )->fetchAll();

        $statement = $pdo->prepare(
            "SELECT t.id, t.no_transaksi, t.waktu, t.total, t.metode_bayar, t.status,
                    p.nama AS kasir
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             JOIN pengguna p ON p.id = s.kasir_id
             WHERE DATE(t.waktu) BETWEEN :mulai AND :selesai
             ORDER BY t.waktu DESC, t.id DESC
             LIMIT 25"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $transactions = $statement->fetchAll();

        $this->render('laporan.index', [
            'title'         => 'Laporan — Sinar Mart',
            'jenis'         => $jenis,
            'anchor'        => $anchor,
            'start'         => $start,
            'end'           => $end,
            'label'         => $label,
            'sales'         => $sales,
            'profit'        => $profit,
            'daily'         => $daily,
            'dailyMax'      => $dailyMax,
            'bestSellers'   => $bestSellers,
            'byMethod'      => $byMethod,
            'byCashier'     => $byCashier,
            'lossReceipt'   => $lossReceipt,
            'lossReturn'    => $lossReturn,
            'lossTotal'     => $lossReceipt + $lossReturn,
            'lowStock'      => $lowStock,
            'transactions'  => $transactions,
        ]);
    }

    public function export(): void
    {
        $jenis = (string) $this->query('jenis', 'harian');
        if (!in_array($jenis, ['harian', 'mingguan', 'bulanan'], true)) {
            $jenis = 'harian';
        }

        $anchor = (string) $this->query('tanggal', date('Y-m-d'));
        if (!$this->isValidDate($anchor)) {
            $anchor = date('Y-m-d');
        }

        [$start, $end] = $this->period($jenis, $anchor);

        $pdo = Database::connection();
        $statement = $pdo->prepare(
            "SELECT t.no_transaksi, t.waktu, p.nama AS kasir, t.metode_bayar,
                    t.subtotal, t.diskon, t.total, t.status
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             JOIN pengguna p ON p.id = s.kasir_id
             WHERE DATE(t.waktu) BETWEEN :mulai AND :selesai
             ORDER BY t.waktu ASC"
        );
        $statement->execute(['mulai' => $start, 'selesai' => $end]);
        $rows = $statement->fetchAll();

        $filename = 'laporan-transaksi-' . $start . '-sampai-' . $end . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'wb');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['No Transaksi', 'Waktu', 'Kasir', 'Metode', 'Subtotal', 'Diskon', 'Total', 'Status'], ',', '"', '\\');

        foreach ($rows as $row) {
            fputcsv($output, [
                $row['no_transaksi'],
                $row['waktu'],
                $row['kasir'],
                $row['metode_bayar'],
                $row['subtotal'],
                $row['diskon'],
                $row['total'],
                $row['status'],
            ], ',', '"', '\\');
        }

        fclose($output);
        exit;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function period(string $jenis, string $anchor): array
    {
        $date = new DateTimeImmutable($anchor);

        if ($jenis === 'harian') {
            return [$date->format('Y-m-d'), $date->format('Y-m-d'), 'Harian — ' . tanggal_id($anchor)];
        }

        if ($jenis === 'mingguan') {
            $start = $date->modify('monday this week');
            $end = $start->modify('+6 days');

            return [
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
                'Mingguan — ' . tanggal_id($start->format('Y-m-d')) . ' s.d. ' . tanggal_id($end->format('Y-m-d')),
            ];
        }

        $start = $date->modify('first day of this month');
        $end = $date->modify('last day of this month');

        return [
            $start->format('Y-m-d'),
            $end->format('Y-m-d'),
            'Bulanan — ' . tanggal_id($start->format('Y-m-d'), false, false) . ' ' . $start->format('Y'),
        ];
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}