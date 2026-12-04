<?php
$currentUser = $currentUser ?? auth_user();
$firstName = explode(' ', (string) ($currentUser['nama'] ?? 'Admin'))[0];
$safePercent = $activeProducts > 0 ? round((($activeProducts - $lowStockCount) / $activeProducts) * 100) : 100;
$approvedPercent = $receiptTotal > 0 ? round(($receiptApproved / $receiptTotal) * 100) : 100;

$hero = [
    'eyebrow'  => 'Dashboard Admin Gudang - ' . tanggal_id(date('Y-m-d')),
    'title'    => 'Halo, ' . $firstName . '!',
    'subtitle' => 'Kelola stok, catat barang masuk, dan jaga ketersediaan rak. Semua penerimaan menunggu verifikasi pemilik sebelum stok bertambah',
    'actions'  => [
        ['label' => 'Catat Penerimaan', 'url' => url('penerimaan/create'), 'icon' => 'plus', 'class' => 'btn-primary'],
        ['label' => 'Tambah Barang', 'url' => url('barang/create'), 'icon' => 'package', 'class' => 'btn-outline'],
    ],
    'metrics'  => [
        ['label' => 'Barang Aktif', 'value' => angka($activeProducts) . ' SKU', 'meta' => angka($stockUnits) . ' unit stok'],
        ['label' => 'Stok Menipis', 'value' => angka($lowStockCount) . ' barang', 'meta' => $emptyStockCount . ' habis total'],
        ['label' => 'Nilai Persediaan', 'value' => rupiah($inventoryValue), 'meta' => $supplierCount . ' pemasok'],
        ['label' => 'Menunggu Verifikasi', 'value' => angka($pendingReceipts) . ' faktur', 'meta' => $receiptApproved . ' disetujui'],
    ],
];

$progressRows = [];
foreach ($lowStock as $index => $row) {
    [$tone, $label] = stock_state($row['stok'], $row['stok_minimum']);
    $barMax = max((int) $row['stok_minimum'] * 2, (int) $row['stok'], 1);
    $percent = min(100, round(((int) $row['stok'] / $barMax) * 100));
    $progressRows[] = [
        'icon'       => 'package',
        'tone'       => $tone === 'danger' ? 'red' : ($tone === 'warning' ? 'orange' : 'green'),
        'title'      => $row['nama'],
        'sub'        => $row['kode'] . ' - ' . $row['satuan'],
        'status'     => $label,
        'status_tone' => $tone === 'danger' ? 'danger' : ($tone === 'warning' ? 'warning' : 'success'),
        'value'      => angka($row['stok']) . ' / min ' . angka($row['stok_minimum']),
        'percent'    => $percent,
        'foot_left'  => 'Stok saat ini ' . angka($row['stok']) . ' ' . $row['satuan'],
        'foot_right' => 'Minimum ' . angka($row['stok_minimum']),
    ];
}

$taskRows = [
    [
        'icon' => 'warning', 'tone' => 'red',
        'title' => 'Restock stok kritis', 'desc' => 'Barang aktif yang stoknya di bawah minimum',
        'badge' => $lowStockCount > 0 ? 'Perlu tindakan' : 'Aman', 'badge_tone' => $lowStockCount > 0 ? 'danger' : 'success',
        'value' => angka($lowStockCount) . ' barang', 'percent' => $safePercent,
        'url' => url('barang?stok=menipis'),
    ],
    [
        'icon' => 'package-check', 'tone' => 'orange',
        'title' => 'Verifikasi dari pemilik', 'desc' => 'Penerimaan yang belum disetujui belum menambah stok',
        'badge' => $pendingReceipts > 0 ? 'Menunggu' : 'Bersih', 'badge_tone' => $pendingReceipts > 0 ? 'warning' : 'success',
        'value' => angka($pendingReceipts) . ' faktur', 'percent' => $approvedPercent,
        'url' => url('penerimaan?status=menunggu'),
    ],
    [
        'icon' => 'truck', 'tone' => 'blue',
        'title' => 'Catat barang masuk', 'desc' => 'Input faktur, jumlah baik, dan jumlah rusak',
        'badge' => 'Alur', 'badge_tone' => 'info',
        'value' => angka($receiptTotal) . ' total faktur', 'percent' => 100,
        'url' => url('penerimaan/create'),
    ],
    [
        'icon' => 'store', 'tone' => 'green',
        'title' => 'Pemasok', 'desc' => 'Lengkapi data pemasok biar restock lancar',
        'badge' => 'Mitra', 'badge_tone' => 'success',
        'value' => angka($supplierCount) . ' pemasok', 'percent' => 100,
        'url' => url('pemasok'),
    ],
];

$agendaRows = [];
foreach (array_slice($lowStock, 0, 3) as $row) {
    [$tone, $label] = stock_state($row['stok'], $row['stok_minimum']);
    $agendaRows[] = [
        'icon' => 'warning',
        'tone' => $tone === 'danger' ? 'red' : 'orange',
        'title' => $row['nama'],
        'meta' => 'Sisa ' . angka($row['stok']) . ' ' . $row['satuan'] . ' - minimum ' . angka($row['stok_minimum']),
        'value' => null,
        'url' => url('barang/' . urlencode($row['kode']) . '/edit'),
    ];
}
if ($agendaRows === []) {
    $agendaRows[] = ['icon' => 'check-circle', 'tone' => 'green', 'title' => 'Stok aman', 'meta' => 'Semua barang di atas batas minimum', 'value' => null, 'url' => null];
}
?>
<div class="dash">
    <?php require __DIR__ . '/_hero.php'; ?>

    <div class="callout mt-16">
        <?= icon('lock', 18) ?>
        <div><strong>Akses Admin Gudang.</strong> Modul yang tersedia hanya master barang, stok, penerimaan, dan pengadaan PO pemasok. Menu Transaksi Kasir dan Laporan Laba dikunci; akses langsung ke alamat modul tersebut akan ditolak sistem.</div>
    </div>

    <div class="dash-layout">
        <div class="dash-main">
            <div class="dash-panels">
                <section class="dash-card">
                    <div class="dash-card-head">
                        <div>
                            <h2>Stok Perlu Tindakan</h2>
                            <p>Segera catat penerimaan atau sesuaikan stok minimum</p>
                        </div>
                        <a class="card-link" href="<?= url('barang?stok=menipis') ?>">Semua <?= icon('arrow-right', 13) ?></a>
                    </div>
                    <?php
                    $progressEmptyIcon = 'check-circle';
                    $progressEmptyTitle = 'Seluruh stok aman';
                    $progressEmptyText = 'Tidak ada barang aktif yang stoknya di bawah minimum';
                    $progressFooterIcon = 'check-circle';
                    $progressFooter = angka(max(0, $activeProducts - $lowStockCount)) . ' dari ' . angka($activeProducts) . ' SKU di atas stok minimum';
                    require __DIR__ . '/_progress_list.php';
                    ?>
                </section>

                <?php
                $donutTitle = 'Status Penerimaan';
                $donutSubtitle = 'Perbandingan faktur barang masuk';
                $donutSegments = [
                    ['label' => 'Disetujui', 'value' => (float) $receiptApproved, 'color' => '#17924a', 'display' => $receiptApproved . ' faktur'],
                    ['label' => 'Menunggu', 'value' => (float) $pendingReceipts, 'color' => '#ffb134', 'display' => $pendingReceipts . ' faktur'],
                    ['label' => 'Lainnya', 'value' => (float) max(0, $receiptTotal - $receiptApproved - $pendingReceipts), 'color' => '#2563eb', 'display' => max(0, $receiptTotal - $receiptApproved - $pendingReceipts) . ' faktur'],
                ];
                $donutCenterValue = $receiptTotal . '';
                $donutCenterLabel = 'Total faktur';
                require __DIR__ . '/_donut.php';
                ?>
            </div>

            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Alur Kerja Gudang</h2>
                        <p>Langkah rutin yang perlu dijalankan</p>
                    </div>
                </div>
                <?php require __DIR__ . '/_tasks.php'; ?>
            </section>

            <section class="dash-card dash-table-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Penerimaan Terbaru</h2>
                        <p>Riwayat faktur barang masuk</p>
                    </div>
                    <a class="card-link" href="<?= url('penerimaan') ?>">Lihat semua <?= icon('arrow-right', 13) ?></a>
                </div>
                <?php if ($recentReceipts === []): ?>
                    <div class="dash-empty">
                        <span class="dash-empty-icon"><?= icon('truck', 22) ?></span>
                        <strong>Belum ada penerimaan</strong>
                        <p>Catat penerimaan pertama untuk mulai menambah stok</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No. Faktur</th>
                                    <th>Pemasok</th>
                                    <th>Tanggal</th>
                                    <th class="num">Item</th>
                                    <th>Pembayaran</th>
                                    <th>Verifikasi</th>
                                    <th class="actions">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentReceipts as $row): ?>
                                    <tr>
                                        <td>
                                            <span class="cell-main mono"><?= e($row['no_faktur']) ?></span>
                                            <span class="cell-sub">Penerimaan #<?= (int) $row['id'] ?></span>
                                        </td>
                                        <td><?= e($row['pemasok']) ?></td>
                                        <td class="muted"><?= e(tanggal_id($row['tanggal'])) ?></td>
                                        <td class="num strong"><?= angka($row['total_item']) ?></td>
                                        <td>
                                            <?php if ($row['status_bayar'] === 'utang'): ?>
                                                <span class="badge badge-warning">Utang</span>
                                            <?php else: ?>
                                                <span class="badge badge-success">Tunai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= status_badge($row['status_verifikasi']) ?></td>
                                        <td class="actions">
                                            <a class="btn btn-outline btn-xs" href="<?= url('penerimaan/' . $row['id']) ?>">Detail</a>
                                        </td>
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
            $calendarEventLabel = 'Ada faktur';
            require __DIR__ . '/_calendar.php';
            ?>

            <section class="dash-card agenda-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Restock Prioritas</h2>
                        <p>Barang yang paling mendesak</p>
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

                <div class="callout mt-16">
                    <?= icon('info', 17) ?>
                    <div>
                        Stok baru bertambah setelah pemilik menyetujui penerimaan. Barang rusak tetap dicatat sebagai kerugian
                    </div>
                </div>
            </section>

            <section class="dash-card people-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Tim Toko</h2>
                        <p>Pengguna aktif di Sinar Mart</p>
                    </div>
                </div>
                <?php require __DIR__ . '/_people.php'; ?>
            </section>
        </aside>
    </div>
</div>