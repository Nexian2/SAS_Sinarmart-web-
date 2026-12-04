<?php
$currentUser = $currentUser ?? auth_user();
$firstName = explode(' ', (string) ($currentUser['nama'] ?? 'Kasir'))[0];
$shiftIsOpen = $shift !== null;
$shiftTotal = (float) $shiftStats['total'];
$cashPercent = $shiftTotal > 0 ? (int) round(((float) $shiftStats['tunai'] / $shiftTotal) * 100) : 0;
$nonCash = (float) $shiftStats['qris'] + (float) $shiftStats['transfer'];

$hero = [
    'eyebrow'  => 'Dashboard Kasir - ' . ($shiftIsOpen ? 'Shift #' . (int) $shift['id'] . ' terbuka' : 'Shift belum dibuka'),
    'title'    => 'Halo, ' . $firstName . '!',
    'subtitle' => $shiftIsOpen
        ? 'Shift sudah berjalan. Pantau penjualan, komposisi pembayaran, dan siapkan laci kas sebelum tutup shift'
        : 'Buka shift dan isi modal awal dulu supaya bisa mulai melayani transaksi hari ini',
    'actions'  => $shiftIsOpen
        ? [
            ['label' => 'Transaksi Baru', 'url' => url('kasir'), 'icon' => 'cart', 'class' => 'btn-primary'],
            ['label' => 'Detail Shift', 'url' => url('shift/' . $shift['id']), 'icon' => 'clock', 'class' => 'btn-outline'],
        ]
        : [
            ['label' => 'Buka Shift', 'url' => url('shift'), 'icon' => 'unlock', 'class' => 'btn-primary'],
        ],
    'metrics'  => [
        ['label' => 'Omzet Saya', 'value' => rupiah($dayStats['omzet']), 'meta' => tanggal_id($date)],
        ['label' => 'Transaksi', 'value' => angka($dayStats['jumlah']), 'meta' => 'transaksi lunas'],
        ['label' => 'Tunai Shift', 'value' => rupiah($shiftStats['tunai']), 'meta' => 'modal ' . rupiah($shift['modal_awal'] ?? 0)],
        ['label' => 'Non-tunai', 'value' => rupiah($nonCash), 'meta' => 'QRIS + transfer'],
    ],
];

$productMax = 0;
$productTotal = 0;
foreach ($topProducts as $row) {
    $productMax = max($productMax, (int) $row['qty']);
    $productTotal += (int) $row['qty'];
}

$progressRows = [];
foreach ($topProducts as $index => $row) {
    $qty = (int) $row['qty'];
    $progressRows[] = [
        'icon'       => 'bag',
        'tone'       => ['red', 'orange', 'green', 'blue'][$index % 4],
        'title'      => $row['nama'],
        'sub'        => $row['kode_barang'] . ' - ' . $row['satuan'],
        'value'      => angka($qty) . ' ' . $row['satuan'],
        'percent'    => $productMax > 0 ? round(($qty / $productMax) * 100) : 0,
        'foot_left'  => $productTotal > 0 ? round(($qty / $productTotal) * 100) . '% dari total item' : '',
        'foot_right' => 'Omzet ' . rupiah($row['omzet']),
    ];
}

$returnPercent = $pendingReturns > 0 ? 45 : 100;
$stockPercent = $lowStockCount > 0 ? max(25, 100 - min(75, $lowStockCount * 10)) : 100;

$taskRows = [
    [
        'icon' => 'clock', 'tone' => $shiftIsOpen ? 'green' : 'orange',
        'title' => $shiftIsOpen ? 'Shift sedang terbuka' : 'Buka shift hari ini',
        'desc' => $shiftIsOpen
            ? 'Dibuka ' . tanggal_id($shift['waktu_buka'], true) . ' dengan modal ' . rupiah($shift['modal_awal'])
            : 'Buka shift dulu sebelum transaksi pertama bisa diproses',
        'badge' => $shiftIsOpen ? 'Aktif' : 'Perlu aksi', 'badge_tone' => $shiftIsOpen ? 'success' : 'warning',
        'value' => $shiftIsOpen ? 'Berjalan' : 'Tertutup', 'percent' => $shiftIsOpen ? 100 : 0,
        'url' => url('shift'),
    ],
    [
        'icon' => 'return', 'tone' => 'blue',
        'title' => 'Retur menunggu persetujuan', 'desc' => 'Pantau retur yang masih menunggu persetujuan pemilik',
        'badge' => $pendingReturns > 0 ? 'Menunggu' : 'Bersih', 'badge_tone' => $pendingReturns > 0 ? 'warning' : 'success',
        'value' => angka($pendingReturns) . ' pengajuan', 'percent' => $returnPercent,
        'url' => url('retur'),
    ],
    [
        'icon' => 'warning', 'tone' => 'red',
        'title' => 'Stok menipis', 'desc' => 'Beri tahu admin gudang supaya segera restock',
        'badge' => $lowStockCount > 0 ? 'Perhatian' : 'Aman', 'badge_tone' => $lowStockCount > 0 ? 'danger' : 'success',
        'value' => angka($lowStockCount) . ' barang', 'percent' => $stockPercent,
        'url' => null,
    ],
    [
        'icon' => 'receipt', 'tone' => 'orange',
        'title' => 'Rekap transaksi terakhir', 'desc' => 'Cetak ulang struk atau periksa transaksi terakhir',
        'badge' => 'Siap', 'badge_tone' => 'success',
        'value' => angka($dayStats['jumlah']) . ' transaksi', 'percent' => 100,
        'url' => url('transaksi'),
    ],
];

$agendaRows = [
    [
        'icon' => $shiftIsOpen ? 'unlock' : 'lock',
        'tone' => $shiftIsOpen ? 'green' : 'orange',
        'title' => $shiftIsOpen ? 'Shift #' . (int) $shift['id'] . ' terbuka' : 'Shift belum dibuka',
        'meta' => $shiftIsOpen ? 'Uang seharusnya ' . rupiah($shiftStats['uang_seharusnya']) : 'Buka shift untuk mulai transaksi',
        'value' => null,
        'url' => url('shift'),
    ],
];
if ($pendingReturns > 0) {
    $agendaRows[] = ['icon' => 'return', 'tone' => 'blue', 'title' => 'Retur menunggu', 'meta' => $pendingReturns . ' pengajuan belum diproses', 'value' => $pendingReturns, 'url' => url('retur')];
}
if ($lowStockCount > 0) {
    $agendaRows[] = ['icon' => 'warning', 'tone' => 'red', 'title' => 'Stok menipis', 'meta' => $lowStockCount . ' barang perlu restock', 'value' => $lowStockCount, 'url' => null];
}
?>
<div class="dash">
    <?php require __DIR__ . '/_hero.php'; ?>

    <div class="dash-layout">
        <div class="dash-main">
            <div class="dash-panels">
                <section class="dash-card">
                    <div class="dash-card-head">
                        <div>
                            <h2>Produk Terlaris</h2>
                            <p>Dari semua transaksi yang diproses</p>
                        </div>
                        <span class="dash-chip">Semua waktu</span>
                    </div>
                    <?php
                    $progressEmptyIcon = 'bag';
                    $progressEmptyTitle = 'Belum ada penjualan';
                    $progressEmptyText = 'Produk yang terjual akan muncul di sini';
                    $progressFooterIcon = 'chart';
                    $progressFooter = angka($productTotal) . ' unit terjual dari ' . count($topProducts) . ' produk terlaris';
                    require __DIR__ . '/_progress_list.php';
                    ?>
                </section>

                <?php
                $donutTitle = 'Metode Pembayaran';
                $donutSubtitle = 'Komposisi penjualan shift saat ini';
                $donutSegments = [
                    ['label' => 'Tunai', 'value' => (float) $shiftStats['tunai'], 'color' => '#d41e1e', 'display' => rupiah($shiftStats['tunai'])],
                    ['label' => 'QRIS', 'value' => (float) $shiftStats['qris'], 'color' => '#ffb134', 'display' => rupiah($shiftStats['qris'])],
                    ['label' => 'Transfer', 'value' => (float) $shiftStats['transfer'], 'color' => '#2563eb', 'display' => rupiah($shiftStats['transfer'])],
                ];
                $donutCenterValue = $cashPercent . '%';
                $donutCenterLabel = 'Tunai';
                require __DIR__ . '/_donut.php';
                ?>
            </div>

            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Checklist Shift</h2>
                        <p>Pastikan alur kerja kasir berjalan lancar</p>
                    </div>
                    <a class="card-link" href="<?= url('shift') ?>">Shift saya <?= icon('arrow-right', 13) ?></a>
                </div>
                <?php require __DIR__ . '/_tasks.php'; ?>
            </section>

            <section class="dash-card dash-table-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Transaksi Terakhir</h2>
                        <p>Enam transaksi terbaru</p>
                    </div>
                    <a class="card-link" href="<?= url('transaksi') ?>">Riwayat <?= icon('arrow-right', 13) ?></a>
                </div>
                <?php if ($recentTransactions === []): ?>
                    <div class="dash-empty">
                        <span class="dash-empty-icon"><?= icon('receipt', 22) ?></span>
                        <strong>Belum ada transaksi</strong>
                        <p>Transaksi yang diproses akan tampil di sini</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Waktu</th>
                                    <th>Metode</th>
                                    <th class="num">Total</th>
                                    <th>Status</th>
                                    <th class="actions">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentTransactions as $row): ?>
                                    <tr>
                                        <td class="cell-main mono"><?= e($row['no_transaksi']) ?></td>
                                        <td class="muted"><?= e(tanggal_id($row['waktu'], true)) ?></td>
                                        <td><?= status_badge($row['metode_bayar']) ?></td>
                                        <td class="num strong"><?= rupiah($row['total']) ?></td>
                                        <td><?= status_badge($row['status']) ?></td>
                                        <td class="actions"><a class="btn btn-outline btn-xs" href="<?= url('transaksi/' . $row['id']) ?>">Detail</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <aside class="dash-rail">
            <?php
            $calendarEventLabel = 'Ada transaksi';
            require __DIR__ . '/_calendar.php';
            ?>

            <section class="dash-card agenda-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Agenda</h2>
                        <p>Ringkasan shift dan antrean</p>
                    </div>
                    <span class="dash-chip"><?= count($agendaRows) ?></span>
                </div>
                <div class="agenda-list">
                    <?php foreach ($agendaRows as $agenda): ?>
                        <?php if (!empty($agenda['url'])): ?>
                            <a class="agenda-item tone-<?= e($agenda['tone']) ?>" href="<?= e($agenda['url']) ?>">
                        <?php else: ?>
                            <div class="agenda-item tone-<?= e($agenda['tone']) ?>">
                        <?php endif; ?>
                            <span class="agenda-icon"><?= icon($agenda['icon'], 17) ?></span>
                            <div class="agenda-body">
                                <strong><?= e($agenda['title']) ?></strong>
                                <span><?= e($agenda['meta']) ?></span>
                            </div>
                            <?php if ($agenda['value'] !== null): ?>
                                <span class="agenda-count"><?= angka($agenda['value']) ?></span>
                            <?php endif; ?>
                        <?php if (!empty($agenda['url'])): ?>
                            </a>
                        <?php else: ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="dash-card people-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Tim Toko</h2>
                        <p>Kontak internal Sinar Mart</p>
                    </div>
                </div>
                <?php require __DIR__ . '/_people.php'; ?>
            </section>
        </aside>
    </div>
</div>