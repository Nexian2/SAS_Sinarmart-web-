<?php
$currentUser = $currentUser ?? auth_user();
$firstName = explode(' ', (string) ($currentUser['nama'] ?? 'Pemasok'))[0];
$approvedCount = (int) ($receiptStatus['disetujui'] ?? 0);
$rejectedCount = (int) ($receiptStatus['ditolak'] ?? 0);
$approvedPercent = $receiptCount > 0 ? (int) round(($approvedCount / $receiptCount) * 100) : 0;

$hero = [
    'eyebrow'  => 'Dashboard Pemasok - ' . tanggal_id(date('Y-m-d')),
    'title'    => 'Halo, ' . $firstName . '!',
    'subtitle' => 'Pantau faktur barang masuk, status verifikasi, dan data pemasok Sinar Mart. Halaman ini hanya untuk melihat',
    'actions'  => [],
    'metrics'  => [
        ['label' => 'Akun Pemasok', 'value' => $supplier['nama'] ?? 'Belum terhubung', 'meta' => 'data yang Anda lihat hanya milik akun ini'],
        ['label' => 'Total Penerimaan', 'value' => angka($receiptCount) . ' faktur', 'meta' => 'faktur untuk pemasok ini'],
        ['label' => 'Belum Diverifikasi', 'value' => angka($pendingCount) . ' faktur', 'meta' => 'menunggu pemilik'],
        ['label' => 'Nilai Pembelian', 'value' => rupiah($purchaseValue), 'meta' => 'faktur disetujui'],
    ],
];

$receiptMax = 0;
$receiptTotalValue = 0;
foreach ($recentReceipts as $row) {
    $receiptMax = max($receiptMax, (float) $row['nilai']);
    $receiptTotalValue += (float) $row['nilai'];
}

$progressRows = [];
foreach (array_slice($recentReceipts, 0, 4) as $row) {
    $value = (float) $row['nilai'];
    $statusLabel = match ($row['status_verifikasi']) {
        'disetujui' => 'Disetujui',
        'ditolak'   => 'Ditolak',
        default     => 'Menunggu',
    };
    $statusTone = match ($row['status_verifikasi']) {
        'disetujui' => 'success',
        'ditolak'   => 'danger',
        default     => 'warning',
    };
    $progressRows[] = [
        'icon'        => 'file',
        'tone'        => $row['status_verifikasi'] === 'disetujui' ? 'green' : ($row['status_verifikasi'] === 'ditolak' ? 'red' : 'orange'),
        'title'       => $row['no_faktur'],
        'sub'         => $row['pemasok'] . ' - ' . tanggal_id(substr((string) $row['tanggal'], 0, 10)),
        'status'      => $statusLabel,
        'status_tone' => $statusTone,
        'value'       => rupiah($row['nilai']),
        'percent'     => $receiptMax > 0 ? round(($value / $receiptMax) * 100) : 0,
        'foot_left'   => angka($row['total_item']) . ' item diterima',
        'foot_right'  => $row['status_bayar'] === 'utang' ? 'Pembayaran utang' : 'Pembayaran tunai',
    ];
}

$taskRows = [
    [
        'icon' => 'clock', 'tone' => 'orange',
        'title' => 'Faktur menunggu verifikasi', 'desc' => 'Faktur baru akan menambah stok setelah disetujui pemilik',
        'badge' => $pendingCount > 0 ? 'Menunggu' : 'Bersih', 'badge_tone' => $pendingCount > 0 ? 'warning' : 'success',
        'value' => angka($pendingCount) . ' faktur', 'percent' => $receiptCount > 0 ? round((($receiptCount - $pendingCount) / $receiptCount) * 100) : 100,
        'url' => null,
    ],
    [
        'icon' => 'package-check', 'tone' => 'green',
        'title' => 'Faktur disetujui', 'desc' => 'Penerimaan yang sudah menambah stok toko',
        'badge' => 'Disetujui', 'badge_tone' => 'success',
        'value' => angka($approvedCount) . ' faktur', 'percent' => $receiptCount > 0 ? round(($approvedCount / $receiptCount) * 100) : 0,
        'url' => null,
    ],
    [
        'icon' => 'clipboard', 'tone' => 'blue',
        'title' => 'Pesanan restok', 'desc' => 'Pesanan pembelian yang ditujukan ke pemasok ini',
        'badge' => $openOrderCount > 0 ? 'Perlu ditindak' : 'Selesai', 'badge_tone' => $openOrderCount > 0 ? 'warning' : 'success',
        'value' => angka($orderCount) . ' pesanan', 'percent' => $orderCount > 0 ? round((($orderCount - $openOrderCount) / $orderCount) * 100) : 100,
        'url' => url('pemasok/pesanan'),
    ],
    [
        'icon' => 'coins', 'tone' => 'purple',
        'title' => 'Nilai pembelian', 'desc' => 'Akumulasi nilai faktur yang telah disetujui',
        'badge' => 'Nilai', 'badge_tone' => 'info',
        'value' => rupiah($purchaseValue), 'percent' => 100,
        'url' => null,
    ],
];

$agendaRows = [
    [
        'icon' => 'clock', 'tone' => $pendingCount > 0 ? 'orange' : 'green',
        'title' => $pendingCount > 0 ? 'Menunggu verifikasi' : 'Semua faktur terverifikasi',
        'meta' => $pendingCount > 0 ? $pendingCount . ' faktur menunggu pemilik' : 'Tidak ada antrean verifikasi',
        'value' => null, 'url' => null,
    ],
    [
        'icon' => 'store', 'tone' => 'blue',
        'title' => 'Pemasok',
        'meta' => $supplierCount . ' pemasok terdaftar',
        'value' => null, 'url' => null,
    ],
    [
        'icon' => 'check-circle', 'tone' => 'green',
        'title' => 'Faktur disetujui',
        'meta' => $approvedCount . ' faktur sudah menambah stok',
        'value' => null, 'url' => null,
    ],
];
if ($rejectedCount > 0) {
    $agendaRows[] = ['icon' => 'x-circle', 'tone' => 'red', 'title' => 'Faktur ditolak', 'meta' => $rejectedCount . ' faktur ditolak', 'value' => null, 'url' => null];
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
                            <h2>Faktur Terbaru</h2>
                            <p>Nilai faktur barang masuk terbaru</p>
                        </div>
                        <span class="dash-chip"><?= angka(count($recentReceipts)) ?> faktur</span>
                    </div>
                    <?php
                    $progressEmptyIcon = 'file';
                    $progressEmptyTitle = 'Belum ada faktur';
                    $progressEmptyText = 'Faktur barang masuk akan tampil di sini';
                    $progressFooterIcon = 'coins';
                    $progressFooter = 'Total ' . angka(count($recentReceipts)) . ' faktur terbaru - ' . rupiah($receiptTotalValue);
                    require __DIR__ . '/_progress_list.php';
                    ?>
                </section>

                <?php
                $donutTitle = 'Status Verifikasi';
                $donutSubtitle = 'Seluruh faktur barang masuk';
                $donutSegments = [
                    ['label' => 'Disetujui', 'value' => (float) $approvedCount, 'color' => '#17924a', 'display' => $approvedCount . ' faktur'],
                    ['label' => 'Menunggu', 'value' => (float) $pendingCount, 'color' => '#ffb134', 'display' => $pendingCount . ' faktur'],
                    ['label' => 'Ditolak', 'value' => (float) $rejectedCount, 'color' => '#d41e1e', 'display' => $rejectedCount . ' faktur'],
                ];
                $donutCenterValue = $approvedPercent . '%';
                $donutCenterLabel = 'Disetujui';
                require __DIR__ . '/_donut.php';
                ?>
            </div>

            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Ringkasan Informasi</h2>
                        <p>Status faktur dan pemasok dalam satu tampilan</p>
                    </div>
                    <span class="dash-chip">Akses baca saja</span>
                </div>
                <?php require __DIR__ . '/_tasks.php'; ?>
            </section>

            <section class="dash-card dash-table-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Faktur Barang Masuk</h2>
                        <p>Daftar penerimaan terbaru dari seluruh pemasok</p>
                    </div>
                    <span class="dash-chip"><?= angka(count($recentReceipts)) ?> terbaru</span>
                </div>
                <?php if ($recentReceipts === []): ?>
                    <div class="dash-empty">
                        <span class="dash-empty-icon"><?= icon('truck', 22) ?></span>
                        <strong>Belum ada faktur</strong>
                        <p>Faktur barang masuk akan tampil di sini setelah dicatat admin gudang</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Faktur</th>
                                    <th>Pemasok</th>
                                    <th class="num">Item</th>
                                    <th class="num">Nilai</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentReceipts as $row): ?>
                                    <tr>
                                        <td>
                                            <div class="cell-main mono"><?= e($row['no_faktur']) ?></div>
                                            <div class="cell-sub"><?= e(tanggal_id(substr((string) $row['tanggal'], 0, 10))) ?></div>
                                        </td>
                                        <td><?= e($row['pemasok']) ?></td>
                                        <td class="num"><?= angka($row['total_item']) ?></td>
                                        <td class="num"><?= rupiah($row['nilai']) ?></td>
                                        <td>
                                            <div class="flex gap-6" style="flex-wrap:wrap">
                                                <?= status_badge($row['status_verifikasi']) ?>
                                                <?= status_badge($row['status_bayar']) ?>
                                            </div>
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
                        <h2>Agenda</h2>
                        <p>Informasi faktur dan pemasok</p>
                    </div>
                    <span class="dash-chip"><?= count($agendaRows) ?></span>
                </div>
                <div class="agenda-list">
                    <?php foreach ($agendaRows as $agenda): ?>
                        <div class="agenda-item tone-<?= e($agenda['tone']) ?>">
                            <span class="agenda-icon"><?= icon($agenda['icon'], 17) ?></span>
                            <div class="agenda-body">
                                <strong><?= e($agenda['title']) ?></strong>
                                <span><?= e($agenda['meta']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="callout mt-16">
                    <?= icon('info', 17) ?>
                    <div>Akun pemasok hanya bisa melihat data. Faktur diubah oleh admin gudang dan pemilik</div>
                </div>
            </section>

            <section class="dash-card people-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Pemasok</h2>
                        <p>Kontak pemasok yang bekerja sama</p>
                    </div>
                </div>
                <?php require __DIR__ . '/_people.php'; ?>
            </section>
        </aside>
    </div>
</div>