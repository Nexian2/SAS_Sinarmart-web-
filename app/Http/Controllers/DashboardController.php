<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use DateTimeImmutable;
use PDO;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $role = Auth::role();
        $pdo = Database::connection();

        if ($role === 'kasir') {
            $this->cashierDashboard($pdo);
            return;
        }

        if ($role === 'admin_gudang') {
            $this->warehouseDashboard($pdo);
            return;
        }

        if ($role === 'pemasok') {
            $this->supplierDashboard($pdo);
            return;
        }

        $this->ownerDashboard($pdo);
    }

    private function ownerDashboard(PDO $pdo): void
    {
        $today = date('Y-m-d');
        $latestDate = $pdo->query("SELECT MAX(DATE(waktu)) FROM transaksi WHERE status = 'lunas'")->fetchColumn();
        $selectedDate = (string) $this->query('tanggal', '');

        if ($selectedDate === '' || !$this->isValidDate($selectedDate)) {
            $todayCount = (int) $pdo->query(
                "SELECT COUNT(*) FROM transaksi WHERE status = 'lunas' AND DATE(waktu) = CURDATE()"
            )->fetchColumn();

            $selectedDate = $todayCount > 0 ? $today : ($latestDate ?: $today);
        }

        $statement = $pdo->prepare(
            "SELECT COALESCE(SUM(total), 0) AS omzet, COUNT(*) AS jumlah_transaksi
             FROM transaksi
             WHERE status = 'lunas' AND DATE(waktu) = :tanggal"
        );
        $statement->execute(['tanggal' => $selectedDate]);
        $sales = $statement->fetch() ?: ['omzet' => 0, 'jumlah_transaksi' => 0];

        $statement = $pdo->prepare(
            "SELECT COALESCE(SUM((dt.harga_satuan - dt.harga_beli) * dt.jumlah), 0) AS laba_kotor,
                    COALESCE(SUM(dt.jumlah), 0) AS item_terjual
             FROM detail_transaksi dt
             JOIN transaksi t ON t.id = dt.transaksi_id
             WHERE t.status = 'lunas' AND DATE(t.waktu) = :tanggal"
        );
        $statement->execute(['tanggal' => $selectedDate]);
        $profit = $statement->fetch() ?: ['laba_kotor' => 0, 'item_terjual' => 0];

        $statement = $pdo->prepare(
            "SELECT COALESCE(SUM(CASE WHEN metode_bayar = 'tunai' THEN total ELSE 0 END), 0) AS tunai,
                    COALESCE(SUM(CASE WHEN metode_bayar = 'qris' THEN total ELSE 0 END), 0) AS qris,
                    COALESCE(SUM(CASE WHEN metode_bayar = 'transfer' THEN total ELSE 0 END), 0) AS transfer,
                    COALESCE(SUM(total), 0) AS total,
                    COUNT(*) AS jumlah
             FROM transaksi
             WHERE status = 'lunas' AND DATE(waktu) = :tanggal"
        );
        $statement->execute(['tanggal' => $selectedDate]);
        $payments = $statement->fetch() ?: ['tunai' => 0, 'qris' => 0, 'transfer' => 0, 'total' => 0, 'jumlah' => 0];

        $statement = $pdo->prepare(
            "SELECT dt.kode_barang, b.nama, b.satuan, SUM(dt.jumlah) AS qty,
                    SUM(dt.jumlah * dt.harga_satuan) AS omzet
             FROM detail_transaksi dt
             JOIN transaksi t ON t.id = dt.transaksi_id
             JOIN barang b ON b.kode = dt.kode_barang
             WHERE t.status = 'lunas' AND DATE(t.waktu) = :tanggal
             GROUP BY dt.kode_barang, b.nama, b.satuan
             ORDER BY qty DESC, omzet DESC
             LIMIT 5"
        );
        $statement->execute(['tanggal' => $selectedDate]);
        $bestSellers = $statement->fetchAll();

        $lowStock = $pdo->query(
            "SELECT kode, nama, satuan, stok, stok_minimum
             FROM barang
             WHERE aktif = 1 AND stok <= stok_minimum
             ORDER BY (stok - stok_minimum) ASC, nama ASC
             LIMIT 6"
        )->fetchAll();

        $activeProducts = (int) $pdo->query("SELECT COUNT(*) FROM barang WHERE aktif = 1")->fetchColumn();
        $pendingReceipts = (int) $pdo->query(
            "SELECT COUNT(*) FROM penerimaan WHERE status_verifikasi = 'menunggu'"
        )->fetchColumn();
        $receiptTotal = (int) $pdo->query("SELECT COUNT(*) FROM penerimaan")->fetchColumn();
        $receiptApproved = (int) $pdo->query(
            "SELECT COUNT(*) FROM penerimaan WHERE status_verifikasi = 'disetujui'"
        )->fetchColumn();
        $pendingReturns = (int) $pdo->query(
            "SELECT COUNT(*) FROM retur WHERE status = 'menunggu'"
        )->fetchColumn();
        $returnTotal = (int) $pdo->query("SELECT COUNT(*) FROM retur")->fetchColumn();
        $returnProcessed = (int) $pdo->query(
            "SELECT COUNT(*) FROM retur WHERE status <> 'menunggu'"
        )->fetchColumn();
        $markedDuplicates = (int) $pdo->query(
            "SELECT COUNT(*) FROM transaksi WHERE status = 'diduga_duplikat'"
        )->fetchColumn();

        $statement = $pdo->prepare(
            "SELECT COUNT(*) FROM transaksi WHERE DATE(waktu) = :tanggal"
        );
        $statement->execute(['tanggal' => $selectedDate]);
        $dayTransactions = (int) $statement->fetchColumn();

        $duplicateCandidates = $pdo->query(
            "SELECT a.id AS id_a, b.id AS id_b, a.no_transaksi AS no_a, b.no_transaksi AS no_b,
                    a.total, a.waktu AS waktu_a, b.waktu AS waktu_b
             FROM transaksi a
             JOIN transaksi b ON b.shift_id = a.shift_id AND b.total = a.total AND b.id > a.id
             WHERE a.status = 'lunas' AND b.status = 'lunas'
               AND (a.kunci_idempoten IS NULL OR b.kunci_idempoten IS NULL)
               AND ABS(TIMESTAMPDIFF(SECOND, a.waktu, b.waktu)) <= 300
             ORDER BY a.waktu DESC
             LIMIT 5"
        )->fetchAll();

        $startDate = date('Y-m-d', strtotime($selectedDate . ' -6 days'));
        $statement = $pdo->prepare(
            "SELECT DATE(waktu) AS tanggal, SUM(total) AS omzet, COUNT(*) AS jumlah
             FROM transaksi
             WHERE status = 'lunas' AND DATE(waktu) BETWEEN :mulai AND :selesai
             GROUP BY DATE(waktu)
             ORDER BY tanggal ASC"
        );
        $statement->execute(['mulai' => $startDate, 'selesai' => $selectedDate]);
        $rawChart = [];
        foreach ($statement->fetchAll() as $row) {
            $rawChart[$row['tanggal']] = [
                'omzet'  => (float) $row['omzet'],
                'jumlah' => (int) $row['jumlah'],
            ];
        }

        $chart = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime($selectedDate . " -{$i} days"));
            $chart[] = [
                'tanggal' => $date,
                'label'   => date('d/m', strtotime($date)),
                'omzet'   => $rawChart[$date]['omzet'] ?? 0,
                'jumlah'  => $rawChart[$date]['jumlah'] ?? 0,
            ];
        }
        $chartMax = max(array_column($chart, 'omzet')) ?: 1;

        $statement = $pdo->prepare(
            "SELECT t.id, t.no_transaksi, t.waktu, t.total, t.metode_bayar, t.status,
                    p.nama AS kasir
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             JOIN pengguna p ON p.id = s.kasir_id
             WHERE DATE(t.waktu) = :tanggal
             ORDER BY t.waktu DESC
             LIMIT 6"
        );
        $statement->execute(['tanggal' => $selectedDate]);
        $recentTransactions = $statement->fetchAll();

        $calendarMonth = $this->resolveCalendarMonth(substr($selectedDate, 0, 7));
        $calendarDays = $this->fetchDateCounts(
            $pdo,
            "SELECT DATE(waktu) AS d, COUNT(*) AS n
             FROM transaksi
             WHERE status = 'lunas' AND DATE_FORMAT(waktu, '%Y-%m') = :bulan
             GROUP BY DATE(waktu)",
            $calendarMonth
        );

        $team = $this->peopleFromUsers($this->teamMembers($pdo));
        $notificationCount = $pendingReceipts + $pendingReturns;
        $notificationUrl = $pendingReceipts > 0
            ? url('penerimaan?status=menunggu')
            : ($pendingReturns > 0 ? url('retur?status=menunggu') : url('dashboard'));

        $this->render('dashboard.owner', [
            'title'               => 'Dashboard Pemilik — Sinar Mart',
            'selectedDate'        => $selectedDate,
            'today'               => $today,
            'latestDate'          => $latestDate,
            'isFallbackDate'      => $selectedDate !== $today,
            'sales'               => $sales,
            'profit'              => $profit,
            'payments'            => $payments,
            'bestSellers'         => $bestSellers,
            'lowStock'            => $lowStock,
            'activeProducts'      => $activeProducts,
            'pendingReceipts'     => $pendingReceipts,
            'receiptTotal'        => $receiptTotal,
            'receiptApproved'     => $receiptApproved,
            'pendingReturns'      => $pendingReturns,
            'returnTotal'         => $returnTotal,
            'returnProcessed'     => $returnProcessed,
            'markedDuplicates'    => $markedDuplicates,
            'dayTransactions'     => $dayTransactions,
            'duplicateCandidates' => $duplicateCandidates,
            'chart'               => $chart,
            'chartMax'            => $chartMax,
            'recentTransactions'  => $recentTransactions,
            'calendarMonth'       => $calendarMonth,
            'calendarDays'        => $calendarDays,
            'people'              => $team,
            'notificationCount'   => $notificationCount,
            'notificationUrl'     => $notificationUrl,
        ]);
    }

    private function warehouseDashboard(PDO $pdo): void
    {
        $activeProducts = (int) $pdo->query("SELECT COUNT(*) FROM barang WHERE aktif = 1")->fetchColumn();
        $lowStockCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM barang WHERE aktif = 1 AND stok <= stok_minimum"
        )->fetchColumn();
        $emptyStockCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM barang WHERE aktif = 1 AND stok <= 0"
        )->fetchColumn();
        $pendingReceipts = (int) $pdo->query(
            "SELECT COUNT(*) FROM penerimaan WHERE status_verifikasi = 'menunggu'"
        )->fetchColumn();
        $receiptTotal = (int) $pdo->query("SELECT COUNT(*) FROM penerimaan")->fetchColumn();
        $receiptApproved = (int) $pdo->query(
            "SELECT COUNT(*) FROM penerimaan WHERE status_verifikasi = 'disetujui'"
        )->fetchColumn();
        $supplierCount = (int) $pdo->query("SELECT COUNT(*) FROM pemasok")->fetchColumn();
        $stockUnits = (int) $pdo->query("SELECT COALESCE(SUM(stok), 0) FROM barang WHERE aktif = 1")->fetchColumn();
        $inventoryValue = (float) $pdo->query(
            "SELECT COALESCE(SUM(stok * harga_beli), 0) FROM barang WHERE aktif = 1"
        )->fetchColumn();

        $lowStock = $pdo->query(
            "SELECT kode, nama, satuan, stok, stok_minimum
             FROM barang
             WHERE aktif = 1 AND stok <= stok_minimum
             ORDER BY (stok - stok_minimum) ASC, nama ASC
             LIMIT 8"
        )->fetchAll();

        $recentReceipts = $pdo->query(
            "SELECT p.id, p.no_faktur, p.tanggal, p.status_verifikasi, p.status_bayar,
                    pm.nama AS pemasok,
                    (SELECT COALESCE(SUM(d.jumlah_faktur), 0) FROM detail_penerimaan d WHERE d.penerimaan_id = p.id) AS total_item
             FROM penerimaan p
             JOIN pemasok pm ON pm.id = p.pemasok_id
             ORDER BY p.tanggal DESC, p.id DESC
             LIMIT 6"
        )->fetchAll();

        $calendarMonth = $this->resolveCalendarMonth(date('Y-m'));
        $calendarDays = $this->fetchDateCounts(
            $pdo,
            "SELECT DATE(tanggal) AS d, COUNT(*) AS n
             FROM penerimaan
             WHERE DATE_FORMAT(tanggal, '%Y-%m') = :bulan
             GROUP BY DATE(tanggal)",
            $calendarMonth
        );

        $team = $this->peopleFromUsers($this->teamMembers($pdo, "'pemilik','admin_gudang','kasir'"));
        $notificationCount = $pendingReceipts + $lowStockCount;

        $this->render('dashboard.warehouse', [
            'title'            => 'Dashboard Admin Gudang — Sinar Mart',
            'activeProducts'   => $activeProducts,
            'lowStockCount'    => $lowStockCount,
            'emptyStockCount'  => $emptyStockCount,
            'pendingReceipts'  => $pendingReceipts,
            'receiptTotal'     => $receiptTotal,
            'receiptApproved'  => $receiptApproved,
            'supplierCount'    => $supplierCount,
            'stockUnits'       => $stockUnits,
            'inventoryValue'   => $inventoryValue,
            'lowStock'         => $lowStock,
            'recentReceipts'   => $recentReceipts,
            'calendarMonth'    => $calendarMonth,
            'calendarDays'     => $calendarDays,
            'people'           => $team,
            'notificationCount' => $notificationCount,
            'notificationUrl'  => $pendingReceipts > 0
                ? url('penerimaan?status=menunggu')
                : url('barang?stok=menipis'),
        ]);
    }

    private function cashierDashboard(PDO $pdo): void
    {
        $userId = (int) Auth::id();

        $statement = $pdo->prepare(
            "SELECT * FROM shift
             WHERE kasir_id = :kasir AND terkunci = 0 AND waktu_tutup IS NULL
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute(['kasir' => $userId]);
        $shift = $statement->fetch() ?: null;

        $statement = $pdo->prepare(
            "SELECT MAX(DATE(waktu)) FROM transaksi
             WHERE shift_id IN (SELECT id FROM shift WHERE kasir_id = :kasir)"
        );
        $statement->execute(['kasir' => $userId]);
        $latestDate = $statement->fetchColumn();

        $date = date('Y-m-d');
        if ((int) $pdo->query("SELECT COUNT(*) FROM transaksi WHERE DATE(waktu) = CURDATE()")->fetchColumn() === 0) {
            $date = $latestDate ?: $date;
        }

        $statement = $pdo->prepare(
            "SELECT COUNT(*) AS jumlah, COALESCE(SUM(t.total), 0) AS omzet
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             WHERE s.kasir_id = :kasir AND t.status = 'lunas' AND DATE(t.waktu) = :tanggal"
        );
        $statement->execute(['kasir' => $userId, 'tanggal' => $date]);
        $dayStats = $statement->fetch() ?: ['jumlah' => 0, 'omzet' => 0];

        $shiftStats = [
            'tunai'       => 0,
            'qris'        => 0,
            'transfer'    => 0,
            'jumlah'      => 0,
            'uang_seharusnya' => 0,
            'total'       => 0,
        ];

        if ($shift) {
            $statement = $pdo->prepare(
                "SELECT COALESCE(SUM(CASE WHEN metode_bayar = 'tunai' THEN total ELSE 0 END), 0) AS tunai,
                        COALESCE(SUM(CASE WHEN metode_bayar = 'qris' THEN total ELSE 0 END), 0) AS qris,
                        COALESCE(SUM(CASE WHEN metode_bayar = 'transfer' THEN total ELSE 0 END), 0) AS transfer,
                        COUNT(*) AS jumlah,
                        COALESCE(SUM(total), 0) AS total
                 FROM transaksi
                 WHERE shift_id = :shift AND status = 'lunas'"
            );
            $statement->execute(['shift' => $shift['id']]);
            $shiftStats = array_merge($shiftStats, $statement->fetch() ?: []);
            $shiftStats['uang_seharusnya'] = (float) $shift['modal_awal'] + (float) $shiftStats['tunai'];
        }

        $statement = $pdo->prepare(
            "SELECT t.id, t.no_transaksi, t.waktu, t.total, t.metode_bayar, t.status
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             WHERE s.kasir_id = :kasir
             ORDER BY t.waktu DESC
             LIMIT 6"
        );
        $statement->execute(['kasir' => $userId]);
        $recentTransactions = $statement->fetchAll();

        $statement = $pdo->prepare(
            "SELECT dt.kode_barang, b.nama, b.satuan, SUM(dt.jumlah) AS qty,
                    SUM(dt.jumlah * dt.harga_satuan) AS omzet
             FROM detail_transaksi dt
             JOIN transaksi t ON t.id = dt.transaksi_id
             JOIN shift s ON s.id = t.shift_id
             JOIN barang b ON b.kode = dt.kode_barang
             WHERE s.kasir_id = :kasir AND t.status = 'lunas'
             GROUP BY dt.kode_barang, b.nama, b.satuan
             ORDER BY qty DESC, omzet DESC
             LIMIT 4"
        );
        $statement->execute(['kasir' => $userId]);
        $topProducts = $statement->fetchAll();

        $lowStockCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM barang WHERE aktif = 1 AND stok <= stok_minimum"
        )->fetchColumn();
        $pendingReturns = (int) $pdo->query(
            "SELECT COUNT(*) FROM retur WHERE status = 'menunggu'"
        )->fetchColumn();

        $calendarMonth = $this->resolveCalendarMonth(date('Y-m'));
        $calendarDays = $this->fetchDateCounts(
            $pdo,
            "SELECT DATE(t.waktu) AS d, COUNT(*) AS n
             FROM transaksi t
             JOIN shift s ON s.id = t.shift_id
             WHERE s.kasir_id = :kasir AND DATE_FORMAT(t.waktu, '%Y-%m') = :bulan
             GROUP BY DATE(t.waktu)",
            $calendarMonth,
            ['kasir' => $userId]
        );

        $team = $this->peopleFromUsers($this->teamMembers($pdo, "'pemilik','admin_gudang','kasir'"));

        $this->render('dashboard.kasir', [
            'title'              => 'Dashboard Kasir — Sinar Mart',
            'shift'              => $shift,
            'shiftStats'         => $shiftStats,
            'dayStats'           => $dayStats,
            'date'               => $date,
            'recentTransactions' => $recentTransactions,
            'topProducts'        => $topProducts,
            'lowStockCount'      => $lowStockCount,
            'pendingReturns'     => $pendingReturns,
            'calendarMonth'      => $calendarMonth,
            'calendarDays'       => $calendarDays,
            'people'             => $team,
            'notificationCount'  => $pendingReturns,
            'notificationUrl'    => $pendingReturns > 0 ? url('retur?status=menunggu') : url('shift'),
        ]);
    }

    private function supplierDashboard(PDO $pdo): void
    {
        $supplierId = Auth::supplierId() ?? 0;

        $statement = $pdo->prepare('SELECT id, nama, kontak FROM pemasok WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $supplierId]);
        $supplier = $statement->fetch() ?: null;

        $supplierCount = $supplier ? 1 : 0;

        $statement = $pdo->prepare("SELECT COUNT(*) FROM penerimaan WHERE pemasok_id = :supplier");
        $statement->execute(['supplier' => $supplierId]);
        $receiptCount = (int) $statement->fetchColumn();

        $statement = $pdo->prepare(
            "SELECT COUNT(*) FROM penerimaan WHERE pemasok_id = :supplier AND status_verifikasi = 'menunggu'"
        );
        $statement->execute(['supplier' => $supplierId]);
        $pendingCount = (int) $statement->fetchColumn();

        $statement = $pdo->prepare(
            "SELECT COALESCE(SUM(d.jumlah_faktur * b.harga_beli), 0)
             FROM detail_penerimaan d
             JOIN penerimaan p ON p.id = d.penerimaan_id
             JOIN barang b ON b.kode = d.kode_barang
             WHERE p.pemasok_id = :supplier AND p.status_verifikasi = 'disetujui'"
        );
        $statement->execute(['supplier' => $supplierId]);
        $purchaseValue = (float) $statement->fetchColumn();

        $receiptStatus = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0];
        $statement = $pdo->prepare(
            "SELECT status_verifikasi, COUNT(*) AS n
             FROM penerimaan
             WHERE pemasok_id = :supplier
             GROUP BY status_verifikasi"
        );
        $statement->execute(['supplier' => $supplierId]);
        foreach ($statement->fetchAll() as $row) {
            $receiptStatus[$row['status_verifikasi']] = (int) $row['n'];
        }

        $statement = $pdo->prepare(
            "SELECT p.id, p.no_faktur, p.tanggal, p.status_verifikasi, p.status_bayar,
                    pm.nama AS pemasok,
                    (SELECT COALESCE(SUM(d.jumlah_faktur), 0) FROM detail_penerimaan d WHERE d.penerimaan_id = p.id) AS total_item,
                    (SELECT COALESCE(SUM(d.jumlah_faktur * b.harga_beli), 0) FROM detail_penerimaan d JOIN barang b ON b.kode = d.kode_barang WHERE d.penerimaan_id = p.id) AS nilai
             FROM penerimaan p
             JOIN pemasok pm ON pm.id = p.pemasok_id
             WHERE p.pemasok_id = :supplier
             ORDER BY p.tanggal DESC, p.id DESC
             LIMIT 8"
        );
        $statement->execute(['supplier' => $supplierId]);
        $recentReceipts = $statement->fetchAll();

        $suppliers = $supplier ? [$supplier] : [];

        $people = array_map(static fn (array $row): array => [
            'name'       => $row['nama'],
            'sub'        => $row['kontak'] ?: 'Kontak belum diisi',
            'badge'      => 'Pemasok',
            'badge_tone' => 'supplier',
            'avatar'     => null,
        ], $suppliers);

        $statement = $pdo->prepare(
            "SELECT COUNT(*) FROM pesanan_pembelian WHERE pemasok_id = :supplier"
        );
        $statement->execute(['supplier' => $supplierId]);
        $orderCount = (int) $statement->fetchColumn();

        $statement = $pdo->prepare(
            "SELECT COUNT(*) FROM pesanan_pembelian
             WHERE pemasok_id = :supplier AND status = 'menunggu_penerimaan'"
        );
        $statement->execute(['supplier' => $supplierId]);
        $openOrderCount = (int) $statement->fetchColumn();

        $calendarMonth = $this->resolveCalendarMonth(date('Y-m'));
        $calendarDays = $this->fetchDateCounts(
            $pdo,
            "SELECT DATE(tanggal) AS d, COUNT(*) AS n
             FROM penerimaan
             WHERE pemasok_id = :supplier AND DATE_FORMAT(tanggal, '%Y-%m') = :bulan
             GROUP BY DATE(tanggal)",
            $calendarMonth,
            ['supplier' => $supplierId]
        );

        $this->render('dashboard.pemasok', [
            'title'          => 'Dashboard Pemasok — Sinar Mart',
            'supplier'       => $supplier,
            'supplierCount'  => $supplierCount,
            'receiptCount'   => $receiptCount,
            'pendingCount'   => $pendingCount,
            'purchaseValue'  => $purchaseValue,
            'receiptStatus'  => $receiptStatus,
            'recentReceipts' => $recentReceipts,
            'suppliers'      => $suppliers,
            'orderCount'     => $orderCount,
            'openOrderCount' => $openOrderCount,
            'calendarMonth'  => $calendarMonth,
            'calendarDays'   => $calendarDays,
            'people'         => $people,
            'notificationCount' => $pendingCount,
            'notificationUrl'   => $openOrderCount > 0 ? url('pemasok/pesanan') : url('penerimaan'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function teamMembers(PDO $pdo, string $rolesSql = "'pemilik','admin_gudang','kasir','pemasok'"): array
    {
        return $pdo->query(
            "SELECT id, nama, username, peran, jenis_kelamin
             FROM pengguna
             WHERE aktif = 1 AND peran IN ({$rolesSql})
             ORDER BY FIELD(peran, 'pemilik', 'admin_gudang', 'kasir', 'pemasok'), nama"
        )->fetchAll();
    }

    /**
     * @param array<int, array<string, mixed>> $users
     * @return array<int, array<string, mixed>>
     */
    private function peopleFromUsers(array $users): array
    {
        return array_map(static function (array $user): array {
            $tone = match ($user['peran']) {
                'pemilik'      => 'owner',
                'admin_gudang' => 'admin',
                'kasir'        => 'cashier',
                'pemasok'      => 'supplier',
                default        => '',
            };

            return [
                'name'       => $user['nama'],
                'sub'        => '@' . $user['username'],
                'badge'      => role_label($user['peran']),
                'badge_tone' => $tone,
                'avatar'     => avatar_url($user),
            ];
        }, $users);
    }

    private function resolveCalendarMonth(string $default): string
    {
        $raw = (string) $this->query('kalender', '');

        if (preg_match('/^\d{4}-\d{2}$/', $raw) === 1) {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $raw . '-01');

            if ($parsed !== false && $parsed->format('Y-m') === $raw) {
                return $raw;
            }
        }

        return $default;
    }

    /**
     * @param array<string, mixed> $extraParams
     * @return array<string, int>
     */
    private function fetchDateCounts(PDO $pdo, string $sql, string $month, array $extraParams = []): array
    {
        $statement = $pdo->prepare($sql);
        $statement->execute(array_merge($extraParams, ['bulan' => $month]));

        $days = [];
        foreach ($statement->fetchAll() as $row) {
            $days[(string) $row['d']] = (int) $row['n'];
        }

        return $days;
    }

    private function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}