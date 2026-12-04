<?php
$currentUser = $currentUser ?? auth_user();
$firstName = explode(' ', (string) ($currentUser['nama'] ?? 'Pemilik'))[0];
$omzet = (float) $sales['omzet'];
$margin = $omzet > 0 ? round(((float) $profit['laba_kotor'] / $omzet) * 100) : 0;
$paymentTotal = (float) ($payments['total'] ?? 0);
$cashPercent = $paymentTotal > 0 ? (int) round(((float) $payments['tunai'] / $paymentTotal) * 100) : 0;

$hero = [
    'eyebrow'  => 'Dashboard Pemilik - ' . tanggal_id($selectedDate),
    'title'    => 'Halo, ' . $firstName . '!',
    'subtitle' => 'Semua yang perlu diputuskan hari ini ada di sini. Pantau omzet, laba, stok kritis, dan persetujuan operasional toko',
    'actions'  => [
        ['label' => 'Buka Laporan', 'url' => url('laporan' . query_string(['tanggal' => $selectedDate])), 'icon' => 'chart', 'class' => 'btn-primary'],
        ['label' => 'Lihat Transaksi', 'url' => url('transaksi?tanggal=' . $selectedDate), 'icon' => 'receipt', 'class' => 'btn-outline'],
    ],
    'metrics'  => [
        ['label' => 'Omzet Lunas', 'value' => rupiah($sales['omzet']), 'meta' => tanggal_id($selectedDate)],
        ['label' => 'Transaksi', 'value' => angka($sales['jumlah_transaksi']), 'meta' => 'lunas'],
        ['label' => 'Laba Kotor', 'value' => rupiah($profit['laba_kotor']), 'meta' => $margin . '% margin'],
        ['label' => 'Item Terjual', 'value' => angka($profit['item_terjual']) . ' unit', 'meta' => 'akumulasi detail'],
    ],
];

$bestSellerMax = 0;
$bestSellerTotal = 0;
$bestSellerOmzet = 0;
foreach ($bestSellers as $row) {
    $bestSellerMax = max($bestSellerMax, (int) $row['qty']);
    $bestSellerTotal += (int) $row['qty'];
    $bestSellerOmzet += (float) $row['omzet'];
}

$progressRows = [];
foreach ($bestSellers as $index => $row) {
    $qty = (int) $row['qty'];
    $progressRows[] = [
        'icon'       => 'package',
        'tone'       => ['red', 'orange', 'green', 'blue', 'purple'][$index % 5],
        'title'      => $row['nama'],
        'sub'        => $row['kode_barang'] . ' - ' . $row['satuan'],
        'value'      => angka($qty) . ' ' . $row['satuan'],
        'percent'    => $bestSellerMax > 0 ? round(($qty / $bestSellerMax) * 100) : 0,
        'foot_left'  => $bestSellerTotal > 0 ? round(($qty / $bestSellerTotal) * 100) . '% dari total item' : '',
        'foot_right' => 'Omzet ' . rupiah($row['omzet']),
    ];
}

$receiptPercent = $receiptTotal > 0 ? round(($receiptApproved / $receiptTotal) * 100) : 100;
$returnPercent = $returnTotal > 0 ? round(($returnProcessed / $returnTotal) * 100) : 100;
$stockPercent = $activeProducts > 0 ? round((($activeProducts - count($lowStock)) / $activeProducts) * 100) : 100;
$duplicatePercent = $dayTransactions > 0 ? max(0, round((($dayTransactions - min($markedDuplicates, $dayTransactions)) / $dayTransactions) * 100)) : 100;

$taskRows = [
    [
        'icon' => 'package-check', 'tone' => 'orange',
        'title' => 'Verifikasi penerimaan', 'desc' => 'Faktur barang masuk menunggu persetujuan',
        'badge' => $pendingReceipts > 0 ? 'Menunggu' : 'Selesai', 'badge_tone' => $pendingReceipts > 0 ? 'warning' : 'success',
        'value' => angka($pendingReceipts) . ' faktur', 'percent' => $receiptPercent,
        'url' => url('penerimaan?status=menunggu'),
    ],
    [
        'icon' => 'return', 'tone' => 'blue',
        'title' => 'Setujui retur', 'desc' => 'Pengajuan retur pelanggan yang belum diproses',
        'badge' => $pendingReturns > 0 ? 'Perlu aksi' : 'Beres', 'badge_tone' => $pendingReturns > 0 ? 'warning' : 'success',
        'value' => angka($pendingReturns) . ' pengajuan', 'percent' => $returnPercent,
        'url' => url('retur?status=menunggu'),
    ],
    [
        'icon' => 'shield', 'tone' => 'red',
        'title' => 'Cek transaksi duplikat', 'desc' => 'Transaksi serupa dalam satu shift',
        'badge' => $markedDuplicates > 0 ? 'Ditandai' : 'Aman', 'badge_tone' => $markedDuplicates > 0 ? 'danger' : 'success',
        'value' => angka($markedDuplicates) . ' transaksi', 'percent' => $duplicatePercent,
        'url' => url('transaksi'),
    ],
    [
        'icon' => 'warning', 'tone' => 'green',
        'title' => 'Restock stok kritis', 'desc' => 'Barang aktif yang menyentuh atau melewati batas minimum',
        'badge' => $lowStock === [] ? 'Aman' : 'Menipis', 'badge_tone' => $lowStock === [] ? 'success' : 'warning',
        'value' => angka(count($lowStock)) . ' barang', 'percent' => $stockPercent,
        'url' => url('barang?stok=menipis'),
    ],
];

$agendaRows = [];
if ($pendingReceipts > 0) {
    $agendaRows[] = ['icon' => 'package-check', 'tone' => 'orange', 'title' => 'Verifikasi penerimaan', 'meta' => $pendingReceipts . ' faktur menunggu', 'value' => $pendingReceipts, 'url' => url('penerimaan?status=menunggu')];
}
if ($pendingReturns > 0) {
    $agendaRows[] = ['icon' => 'return', 'tone' => 'blue', 'title' => 'Setujui retur', 'meta' => $pendingReturns . ' pengajuan menunggu', 'value' => $pendingReturns, 'url' => url('retur?status=menunggu')];
}
if ($lowStock !== []) {
    $agendaRows[] = ['icon' => 'warning', 'tone' => 'red', 'title' => 'Stok kritis', 'meta' => count($lowStock) . ' barang di bawah minimum', 'value' => count($lowStock), 'url' => url('barang?stok=menipis')];
}
if ($agendaRows === []) {
    $agendaRows[] = ['icon' => 'check-circle', 'tone' => 'green', 'title' => 'Semua terkendali', 'meta' => 'Tidak ada agenda mendesak', 'value' => null, 'url' => null];
}
?>
<div class="dash">
    <?php require __DIR__ . '/_hero.php'; ?>

    <?php if ($isFallbackDate): ?>
        <div class="alert-banner dash-note">
            <span class="icon"><?= icon('info', 20) ?></span>
            <div class="body">
                <strong>Belum ada penjualan pada <?= e(tanggal_id($today)) ?></strong>
                <p>Dashboard menampilkan data terakhir, yaitu <?= e(tanggal_id($selectedDate)) ?>. Data contoh SAS memang ada di tanggal itu</p>
            </div>
            <a href="<?= url('dashboard') ?>" class="btn btn-outline btn-sm">Hari ini</a>
        </div>
    <?php endif; ?>

    <div class="dash-layout">
        <div class="dash-main">
            <div class="dash-panels">
                <section class="dash-card">
                    <div class="dash-card-head">
                        <div>
                            <h2>Produk Terlaris</h2>
                            <p>Jumlah terjual di periode ini</p>
                        </div>
                        <form method="get" action="<?= url('dashboard') ?>" class="dash-filter">
                            <input type="date" name="tanggal" class="input" value="<?= e($selectedDate) ?>" aria-label="Pilih tanggal">
                            <button type="submit" class="btn btn-outline btn-xs"><?= icon('calendar', 13) ?> Tampilkan</button>
                        </form>
                    </div>
                    <?php
                    $progressFooterIcon = 'chart';
                    $progressFooter = angka($bestSellerTotal) . ' unit terjual - omzet ' . rupiah($bestSellerOmzet);
                    require __DIR__ . '/_progress_list.php';
                    ?>
                </section>

                <?php
                $donutTitle = 'Metode Pembayaran';
                $donutSubtitle = 'Komposisi omzet lunas pada ' . tanggal_id($selectedDate, false, false);
                $donutSegments = [
                    ['label' => 'Tunai', 'value' => (float) $payments['tunai'], 'color' => '#d41e1e', 'display' => rupiah($payments['tunai'])],
                    ['label' => 'QRIS', 'value' => (float) $payments['qris'], 'color' => '#ffb134', 'display' => rupiah($payments['qris'])],
                    ['label' => 'Transfer', 'value' => (float) $payments['transfer'], 'color' => '#2563eb', 'display' => rupiah($payments['transfer'])],
                ];
                $donutCenterValue = $cashPercent . '%';
                $donutCenterLabel = 'Tunai';
                require __DIR__ . '/_donut.php';
                ?>
            </div>

            <section class="dash-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Tugas & Persetujuan</h2>
                        <p>Yang perlu perhatian pemilik</p>
                    </div>
                    <a class="card-link" href="<?= url('penerimaan') ?>">Semua penerimaan <?= icon('arrow-right', 13) ?></a>
                </div>
                <?php require __DIR__ . '/_tasks.php'; ?>
            </section>

            <section class="dash-card dash-table-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Transaksi Terbaru</h2>
                        <p>Aktivitas kasir di <?= e(tanggal_id($selectedDate)) ?></p>
                    </div>
                    <a class="card-link" href="<?= url('transaksi?tanggal=' . $selectedDate) ?>">Lihat semua <?= icon('arrow-right', 13) ?></a>
                </div>
                <?php if ($recentTransactions === []): ?>
                    <div class="dash-empty">
                        <span class="dash-empty-icon"><?= icon('receipt', 22) ?></span>
                        <strong>Belum ada transaksi</strong>
                        <p>Belum ada transaksi di tanggal ini</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Kasir</th>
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
                                        <td><?= e($row['kasir']) ?></td>
                                        <td class="muted"><?= e(date('H:i', strtotime((string) $row['waktu']))) ?></td>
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

            <?php if ($duplicateCandidates !== []): ?>
                <section class="dash-card dash-table-card">
                    <div class="dash-card-head">
                        <div>
                            <h2>Transaksi Serupa Terdeteksi</h2>
                            <p>Shift sama, total sama, selisih waktu ≤ 5 menit</p>
                        </div>
                        <span class="dash-chip"><?= count($duplicateCandidates) ?> pasang</span>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Transaksi A</th>
                                    <th>Transaksi B</th>
                                    <th class="num">Total</th>
                                    <th>Jarak Waktu</th>
                                    <th class="actions">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($duplicateCandidates as $pair):
                                    $seconds = abs(strtotime((string) $pair['waktu_b']) - strtotime((string) $pair['waktu_a']));
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="cell-main mono"><?= e($pair['no_a']) ?></span>
                                            <span class="cell-sub"><?= e(tanggal_id($pair['waktu_a'], true)) ?></span>
                                        </td>
                                        <td>
                                            <span class="cell-main mono"><?= e($pair['no_b']) ?></span>
                                            <span class="cell-sub"><?= e(tanggal_id($pair['waktu_b'], true)) ?></span>
                                        </td>
                                        <td class="num strong"><?= rupiah($pair['total']) ?></td>
                                        <td><?= angka($seconds) ?> detik</td>
                                        <td class="actions">
                                            <a href="<?= url('transaksi/' . $pair['id_b']) ?>" class="btn btn-outline btn-xs">Periksa</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <aside class="dash-rail">
            <?php
            $calendarClickable = true;
            $calendarEventLabel = 'Ada transaksi';
            require __DIR__ . '/_calendar.php';
            ?>

            <section class="dash-card agenda-card">
                <div class="dash-card-head">
                    <div>
                        <h2>Agenda</h2>
                        <p>Yang perlu diselesaikan hari ini</p>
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
                        <p>Pengguna aktif di Sinar Mart</p>
                    </div>
                    <a class="card-link" href="<?= url('pengguna') ?>">Kelola <?= icon('arrow-right', 13) ?></a>
                </div>
                <?php require __DIR__ . '/_people.php'; ?>
            </section>
        </aside>
    </div>
</div>