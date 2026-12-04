<?php
$pendingOrders = array_values(array_filter(
    $orders,
    static fn (array $order): bool => $order['konfirmasi_pemasok'] === 'belum' && $order['status'] === 'menunggu_penerimaan'
));
?>
<div class="page-header">
    <div>
        <h1>Pesanan Restok</h1>
        <p class="page-subtitle">
            Pesanan pembelian yang ditujukan kepada
            <strong><?= e($supplier['nama'] ?? 'pemasok Anda') ?></strong>. Hanya pesanan milik akun ini yang ditampilkan
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('penerimaan') ?>" class="btn btn-outline"><?= icon('truck', 16) ?> Faktur Barang Masuk</a>
    </div>
</div>

<?php if ($pendingOrders !== []): ?>
    <div class="alert-banner">
        <span class="icon"><?= icon('clipboard', 20) ?></span>
        <div class="body">
            <strong><?= angka(count($pendingOrders)) ?> pesanan menunggu konfirmasi pengiriman</strong>
            <p>Konfirmasi pengiriman dan isi nomor faktur Anda agar toko tahu barang sedang dalam perjalanan</p>
        </div>
        <span class="badge badge-warning">Perlu ditindak</span>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('clipboard', 21) ?></div>
            <span class="tag">Total</span>
        </div>
        <div class="stat-label">Pesanan Restok</div>
        <div class="stat-value"><?= angka($summary['total']) ?></div>
        <div class="stat-meta">Seluruh pesanan untuk akun ini</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('clock', 21) ?></div>
            <span class="tag">Menunggu</span>
        </div>
        <div class="stat-label">Belum Dikonfirmasi</div>
        <div class="stat-value"><?= angka($summary['menunggu']) ?></div>
        <div class="stat-meta">Konfirmasi pengiriman</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('check-circle', 21) ?></div>
            <span class="tag">Selesai</span>
        </div>
        <div class="stat-label">Sudah Dikonfirmasi</div>
        <div class="stat-value"><?= angka($summary['dikonfirmasi']) ?></div>
        <div class="stat-meta">Pengiriman dikonfirmasi pemasok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('wallet', 21) ?></div>
            <span class="tag">Nilai</span>
        </div>
        <div class="stat-label">Total Nilai Pesanan</div>
        <div class="stat-value"><?= rupiah($summary['nilai']) ?></div>
        <div class="stat-meta">Harga beli saat PO dibuat</div>
    </div>
</div>

<?php if ($orders === []): ?>
    <div class="card">
        <div class="card-body">
            <div class="dash-empty">
                <span class="dash-empty-icon"><?= icon('clipboard', 22) ?></span>
                <strong>Belum ada pesanan restok</strong>
                <p>Pesanan pembelian yang ditujukan ke akun pemasok ini akan tampil di sini</p>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <?php
        $isConfirmed = $order['konfirmasi_pemasok'] === 'dikonfirmasi';
        $canConfirm = !$isConfirmed && $order['status'] === 'menunggu_penerimaan';
        $totalUnit = (int) $order['total_unit'];
        $nilai = (float) $order['nilai'];
        ?>
        <div class="card mb-20">
            <div class="card-header with-border">
                <div>
                    <div class="card-title mono"><?= e($order['no_po']) ?></div>
                    <div class="card-subtitle">
                        <?= e(tanggal_id($order['tanggal'])) ?> &middot;
                        <?= angka($order['jumlah_baris']) ?> jenis barang &middot;
                        <?= angka($totalUnit) ?> unit
                    </div>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">
                    <?= status_badge($order['status']) ?>
                    <?php if ($isConfirmed): ?>
                        <span class="badge badge-success">Dikonfirmasi Pemasok</span>
                    <?php elseif ($order['status'] === 'menunggu_penerimaan'): ?>
                        <span class="badge badge-warning">Belum Dikonfirmasi</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="num">Jumlah</th>
                            <th class="num">Harga Beli</th>
                            <th class="num">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $row): ?>
                            <tr>
                                <td>
                                    <span class="cell-main"><?= e($row['nama']) ?></span>
                                    <span class="cell-sub mono"><?= e($row['kode_barang']) ?> - <?= e($row['satuan']) ?></span>
                                </td>
                                <td class="num strong"><?= angka($row['jumlah']) ?></td>
                                <td class="num"><?= rupiah($row['harga_beli']) ?></td>
                                <td class="num strong"><?= rupiah((float) $row['harga_beli'] * (int) $row['jumlah']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="receipt-total-bar">
                <div>
                    <span class="muted small">Total nilai pesanan</span>
                    <div class="xsmall muted">Dibuat oleh <?= e($order['pembuat']) ?></div>
                </div>
                <strong><?= rupiah($nilai) ?></strong>
            </div>

            <div class="card-body" style="border-top:1px solid var(--border)">
                <?php if ($order['catatan']): ?>
                    <p class="muted small" style="margin-top:0">
                        <strong>Catatan toko:</strong> <?= e($order['catatan']) ?>
                    </p>
                <?php endif; ?>

                <?php if ($isConfirmed): ?>
                    <div class="alert-banner" style="background:var(--green-soft);border-color:#ccefdb;margin-bottom:0">
                        <span class="icon" style="color:var(--green)"><?= icon('check-circle', 20) ?></span>
                        <div class="body">
                            <strong style="color:#116c38">Pengiriman sudah dikonfirmasi</strong>
                            <p style="color:#2f7a51">
                                Dikonfirmasi <?= e(tanggal_id($order['dikonfirmasi_pada'], true)) ?>
                                &middot; Faktur pemasok:
                                <span class="mono"><?= $order['faktur_pemasok'] ? e($order['faktur_pemasok']) : '—' ?></span>
                                <?php if ($order['catatan_pemasok']): ?>
                                    &middot; Catatan: <?= e($order['catatan_pemasok']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                <?php elseif ($canConfirm): ?>
                    <form method="post" action="<?= url('pemasok/pesanan/' . $order['id'] . '/konfirmasi') ?>" data-confirm="Kirim konfirmasi pengiriman untuk <?= e($order['no_po']) ?>?">
                        <?= csrf_field() ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="faktur-<?= (int) $order['id'] ?>">Nomor Faktur Pemasok <span class="muted">(opsional)</span></label>
                                <input type="text" id="faktur-<?= (int) $order['id'] ?>" name="faktur_pemasok" class="input mono" maxlength="50" placeholder="Contoh: FKT/2026/12/001">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="catatan-<?= (int) $order['id'] ?>">Catatan Pengiriman <span class="muted">(opsional)</span></label>
                                <input type="text" id="catatan-<?= (int) $order['id'] ?>" name="catatan_pemasok" class="input" maxlength="255" placeholder="Contoh: Dikirim Selasa pagi, 2 koli">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><?= icon('check-circle', 16) ?> Konfirmasi Pengiriman</button>
                    </form>
                <?php else: ?>
                    <p class="muted small" style="margin:0">Pesanan ini tidak lagi menunggu pengiriman.</p>
                <?php endif; ?>

                <?php if ((int) $order['jumlah_penerimaan'] > 0): ?>
                    <p class="small" style="margin:12px 0 0">
                        <a class="strong" href="<?= url('penerimaan') ?>">Lihat <?= angka($order['jumlah_penerimaan']) ?> faktur penerimaan terkait</a>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
