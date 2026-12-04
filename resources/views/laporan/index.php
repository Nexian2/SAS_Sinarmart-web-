<?php
$shortNumber = static function (float $value): string {
    if ($value >= 1000000000) {
        return number_format($value / 1000000000, 1, ',', '.') . ' M';
    }
    if ($value >= 1000000) {
        return number_format($value / 1000000, 1, ',', '.') . ' jt';
    }
    if ($value >= 1000) {
        return number_format($value / 1000, 0, ',', '.') . ' rb';
    }

    return number_format($value, 0, ',', '.');
};
$chartMax = max((float) $dailyMax, 1);
$showBarValues = count($daily) <= 14;
$methodLabels = ['tunai' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'];
$omzet = (float) ($sales['omzet'] ?? 0);
$margin = $omzet > 0 ? ((float) $profit['laba_kotor'] / $omzet) * 100 : 0;
$bestMax = 0;
foreach ($bestSellers as $row) {
    $bestMax = max($bestMax, (int) $row['qty']);
}
$exportQuery = query_string(['jenis' => $jenis, 'tanggal' => $anchor]);
?>
<div class="page-header">
    <div>
        <h1>Laporan Penjualan</h1>
        <p class="page-subtitle">Ringkasan omzet, laba kotor, produk terlaris, performa kasir, kerugian, dan stok kritis. <?= e($label) ?></p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-outline" data-print><?= icon('printer', 16) ?> Cetak</button>
        <a href="<?= url('laporan/ekspor' . $exportQuery) ?>" class="btn btn-primary"><?= icon('download', 16) ?> Ekspor CSV</a>
    </div>
</div>

<div class="card mb-20">
    <form method="get" action="<?= url('laporan') ?>" class="toolbar">
        <div class="segmented" aria-label="Jenis laporan">
            <?php foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $value => $text): ?>
                <a
                    href="<?= url('laporan' . query_string(['jenis' => $value, 'tanggal' => $anchor])) ?>"
                    class="<?= $jenis === $value ? 'active' : '' ?>"
                ><?= e($text) ?></a>
            <?php endforeach; ?>
        </div>
        <div class="filter-group">
            <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
            <input type="date" name="tanggal" class="input" value="<?= e($anchor) ?>" aria-label="Tanggal acuan laporan">
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('calendar', 15) ?> Tampilkan</button>
        </div>
        <div class="badge badge-muted" style="margin-left:auto"><?= e($label) ?></div>
    </form>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('wallet', 21) ?></div>
            <span class="trend"><?= icon('trending-up', 12) ?> Omzet</span>
        </div>
        <div class="stat-label">Omzet Lunas</div>
        <div class="stat-value smaller"><?= rupiah($omzet) ?></div>
        <div class="stat-meta"><?= angka($sales['jumlah_transaksi'] ?? 0) ?> transaksi lunas</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('coins', 21) ?></div>
            <span class="trend">Laba</span>
        </div>
        <div class="stat-label">Laba Kotor</div>
        <div class="stat-value smaller"><?= rupiah($profit['laba_kotor'] ?? 0) ?></div>
        <div class="stat-meta">Margin <?= number_format($margin, 1, ',', '.') ?>% dari omzet</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('receipt', 21) ?></div>
            <span class="tag orange">Transaksi</span>
        </div>
        <div class="stat-label">Jumlah Transaksi</div>
        <div class="stat-value"><?= angka($sales['jumlah_transaksi'] ?? 0) ?></div>
        <div class="stat-meta">Hanya status lunas</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('bag', 21) ?></div>
            <span class="tag">Item</span>
        </div>
        <div class="stat-label">Item Terjual</div>
        <div class="stat-value"><?= angka($profit['item_terjual'] ?? 0) ?> <span class="muted" style="font-size:.75rem;font-weight:700">unit</span></div>
        <div class="stat-meta">Akumulasi kuantitas detail transaksi</div>
    </div>
</div>

<div class="grid grid-main-side mb-20">
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Tren Omzet</div>
                <div class="card-subtitle"><?= e($label) ?></div>
            </div>
            <div class="chart-legend">
                <span class="legend-dot">Omzet harian</span>
                <span class="legend-dot orange">Hari puncak</span>
            </div>
        </div>
        <div class="card-body">
            <?php if ($omzet <= 0): ?>
                <div class="empty-state" style="padding:30px 16px">
                    <div class="empty-icon"><?= icon('chart', 24) ?></div>
                    <h3>Belum ada penjualan</h3>
                    <p>Tidak ada transaksi lunas di periode ini</p>
                </div>
            <?php else: ?>
                <div class="bar-chart <?= count($daily) === 1 ? 'is-single' : '' ?>">
                    <?php foreach ($daily as $row):
                        $value = (float) $row['omzet'];
                        $height = $value > 0 ? max(4, round(($value / $chartMax) * 100, 1)) : 2;
                        $isPeak = $value > 0 && $value === (float) $dailyMax;
                        ?>
                        <div class="bar-col <?= $value <= 0 ? 'is-empty' : '' ?> <?= $isPeak ? 'is-peak' : '' ?>" title="<?= e($row['tanggal']) ?>: <?= rupiah($value) ?> (<?= angka($row['jumlah']) ?> transaksi)">
                            <?php if ($showBarValues): ?>
                                <div class="bar-value"><?= $value > 0 ? $shortNumber($value) : '' ?></div>
                            <?php endif; ?>
                            <div class="bar-track">
                                <div class="bar-fill" style="height: <?= $height ?>%"></div>
                            </div>
                            <div class="bar-label"><?= e($row['label']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Metode Pembayaran</div>
                <div class="card-subtitle">Komposisi transaksi lunas</div>
            </div>
        </div>
        <div class="card-body">
            <?php if ($byMethod === []): ?>
                <div class="empty-state" style="padding:30px 16px">
                    <div class="empty-icon"><?= icon('wallet', 22) ?></div>
                    <h3>Belum ada pembayaran</h3>
                    <p>Transaksi lunas akan muncul di sini</p>
                </div>
            <?php else: ?>
                <?php foreach ($byMethod as $row): ?>
                    <div class="summary-line">
                        <span>
                            <?= status_badge($row['metode_bayar']) ?>
                            <span class="muted small"><?= angka($row['jumlah']) ?> transaksi</span>
                        </span>
                        <span class="value strong"><?= rupiah($row['omzet']) ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="divider"></div>
                <div class="summary-line">
                    <span class="strong">Total</span>
                    <span class="value strong text-red"><?= rupiah($omzet) ?></span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-2 mb-20">
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Produk Terlaris</div>
                <div class="card-subtitle">10 barang dengan kuantitas terjual tertinggi</div>
            </div>
        </div>
        <div class="card-body">
            <?php if ($bestSellers === []): ?>
                <div class="empty-state" style="padding:28px 16px">
                    <div class="empty-icon"><?= icon('bag', 22) ?></div>
                    <h3>Belum ada produk terjual</h3>
                    <p>Data akan muncul setelah ada transaksi lunas</p>
                </div>
            <?php else: ?>
                <div class="rank-list">
                    <?php foreach ($bestSellers as $index => $row):
                        $width = $bestMax > 0 ? max(4, round(((int) $row['qty'] / $bestMax) * 100)) : 4;
                        ?>
                        <div class="rank-item">
                            <span class="rank-number"><?= $index + 1 ?></span>
                            <div class="rank-body">
                                <div class="rank-top">
                                    <span class="name"><?= e($row['nama']) ?></span>
                                    <span><?= angka($row['qty']) ?> <?= e($row['satuan']) ?></span>
                                </div>
                                <div class="rank-bar"><span style="width: <?= $width ?>%"></span></div>
                                <div class="xsmall muted mt-4">Omzet <?= rupiah($row['omzet']) ?> - laba <?= rupiah($row['laba']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Performa Kasir</div>
                <div class="card-subtitle">Kontribusi penjualan per kasir</div>
            </div>
        </div>
        <?php if ($byCashier === []): ?>
            <div class="empty-state" style="padding:28px 16px">
                <div class="empty-icon"><?= icon('users', 22) ?></div>
                <h3>Belum ada data kasir</h3>
                <p>Tidak ada transaksi lunas di periode ini</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kasir</th>
                            <th class="num">Transaksi</th>
                            <th class="num">Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($byCashier as $row): ?>
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <?= avatar_img($row, true) ?>
                                        <span class="cell-main"><?= e($row['kasir']) ?></span>
                                    </div>
                                </td>
                                <td class="num"><?= angka($row['jumlah']) ?></td>
                                <td class="num strong"><?= rupiah($row['omzet']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-2 mb-20">
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Kerugian Barang</div>
                <div class="card-subtitle">Barang rusak dari penerimaan dan retur tidak layak jual</div>
            </div>
            <span class="badge badge-danger"><?= rupiah($lossTotal) ?></span>
        </div>
        <div class="card-body">
            <div class="summary-line">
                <span>Barang rusak saat penerimaan</span>
                <span class="value"><?= rupiah($lossReceipt) ?></span>
            </div>
            <div class="summary-line">
                <span>Retur tidak layak jual</span>
                <span class="value"><?= rupiah($lossReturn) ?></span>
            </div>
            <div class="divider"></div>
            <div class="summary-line">
                <span class="strong">Total kerugian</span>
                <span class="value strong text-red"><?= rupiah($lossTotal) ?></span>
            </div>
            <div class="xsmall muted mt-12">Dihitung dari harga beli barang, bukan harga jual</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Stok Kritis</div>
                <div class="card-subtitle">Barang aktif dengan stok ≤ minimum</div>
            </div>
            <a class="card-link" href="<?= url('barang?stok=menipis') ?>">Semua <?= icon('arrow-right', 14) ?></a>
        </div>
        <?php if ($lowStock === []): ?>
            <div class="card-body">
                <div class="empty-state" style="padding:28px 16px">
                    <div class="empty-icon"><?= icon('check-circle', 22) ?></div>
                    <h3>Stok aman</h3>
                    <p>Semua barang aktif berada di atas stok minimum</p>
                </div>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="num">Stok</th>
                            <th class="num">Minimum</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowStock as $row):
                            [$tone, $state] = stock_state($row['stok'], $row['stok_minimum']);
                            ?>
                            <tr>
                                <td>
                                    <span class="cell-main"><?= e($row['nama']) ?></span>
                                    <span class="cell-sub"><?= e($row['kode']) ?> - <?= e($row['satuan']) ?></span>
                                </td>
                                <td class="num strong"><?= angka($row['stok']) ?></td>
                                <td class="num muted"><?= angka($row['stok_minimum']) ?></td>
                                <td><span class="badge badge-<?= e($tone) ?>"><?= e($state) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header with-border">
        <div>
            <div class="card-title">Transaksi Periode Ini</div>
            <div class="card-subtitle">Maksimal 25 transaksi terbaru, termasuk yang ditandai sebagai duplikat</div>
        </div>
        <a class="card-link" href="<?= url('transaksi?tanggal=' . urlencode($start)) ?>">Riwayat lengkap <?= icon('arrow-right', 14) ?></a>
    </div>
    <?php if ($transactions === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('receipt', 24) ?></div>
            <h3>Tidak ada transaksi</h3>
            <p>Belum ada transaksi di periode ini</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Waktu</th>
                        <th>Kasir</th>
                        <th>Metode</th>
                        <th class="num">Total</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $row): ?>
                        <tr>
                            <td class="cell-main mono"><?= e($row['no_transaksi']) ?></td>
                            <td class="muted"><?= e(tanggal_id($row['waktu'], true)) ?></td>
                            <td><?= e($row['kasir']) ?></td>
                            <td><?= status_badge($row['metode_bayar']) ?></td>
                            <td class="num strong"><?= rupiah($row['total']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td class="actions">
                                <a href="<?= url('transaksi/' . $row['id']) ?>" class="btn btn-outline btn-xs"><?= icon('eye', 13) ?> Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="callout mt-20">
    <?= icon('info', 18) ?>
    <div>Laporan hanya menghitung transaksi <strong>lunas</strong>. Transaksi yang ditandai duplikat tidak menambah omzet, laba, item terjual, atau performa kasir</div>
</div>