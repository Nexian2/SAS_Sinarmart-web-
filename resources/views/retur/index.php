<?php
$summary = $summary ?: ['total' => 0, 'menunggu' => 0, 'disetujui' => 0, 'kerugian' => 0];
?>
<div class="page-header">
    <div>
        <h1>Retur Barang</h1>
        <p class="page-subtitle">
            <?= $isOwner
                ? 'Periksa pengajuan retur dari kasir. Setujui untuk mengembalikan stok layak jual atau mencatat kerugian barang rusak'
                : 'Ajukan retur maksimal 2 hari setelah pembelian. Pengajuan menunggu persetujuan pemilik' ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('retur/create') ?>" class="btn btn-primary"><?= icon('plus', 17) ?> Ajukan Retur</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('return', 21) ?></div>
            <span class="tag">Total</span>
        </div>
        <div class="stat-label">Pengajuan Retur</div>
        <div class="stat-value"><?= angka($summary['total']) ?></div>
        <div class="stat-meta">Seluruh status</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('clock', 21) ?></div>
            <span class="tag orange">Menunggu</span>
        </div>
        <div class="stat-label">Perlu Keputusan</div>
        <div class="stat-value"><?= angka($summary['menunggu']) ?></div>
        <div class="stat-meta">Belum mengubah stok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('check-circle', 21) ?></div>
            <span class="tag">Disetujui</span>
        </div>
        <div class="stat-label">Retur Disetujui</div>
        <div class="stat-value"><?= angka($summary['disetujui']) ?></div>
        <div class="stat-meta">Sudah diproses</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('warning', 21) ?></div>
            <span class="tag orange">Kerugian</span>
        </div>
        <div class="stat-label">Kerugian Barang Rusak</div>
        <div class="stat-value smaller"><?= rupiah($summary['kerugian']) ?></div>
        <div class="stat-meta">Retur disetujui, tidak layak jual</div>
    </div>
</div>

<div class="card">
    <div class="toolbar">
        <div class="filter-group">
            <span class="muted small">Filter status:</span>
            <?php foreach (['semua' => 'Semua', 'menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $value => $label): ?>
                <a
                    href="<?= url('retur' . ($value === 'semua' ? '' : '?status=' . $value)) ?>"
                    class="category-chip <?= $filters['status'] === $value ? 'active' : '' ?>"
                ><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ((int) $summary['menunggu'] > 0 && $isOwner): ?>
            <span class="badge badge-warning" style="margin-left:auto"><?= angka($summary['menunggu']) ?> menunggu keputusan</span>
        <?php endif; ?>
    </div>

    <?php if ($returns === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('return', 24) ?></div>
            <h3>Tidak ada pengajuan retur</h3>
            <p><?= $filters['status'] !== 'semua' ? 'Tidak ada retur dengan status itu' : 'Belum ada retur yang diajukan di periode ini' ?></p>
            <a href="<?= url('retur/create') ?>" class="btn btn-primary btn-sm mt-12">Ajukan Retur</a>
        </div>
    <?php else: ?>
        <div>
            <?php foreach ($returns as $row):
                $tone = $row['status'] === 'ditolak' ? 'danger' : ($row['status'] === 'disetujui' ? 'success' : '');
                ?>
                <div class="return-row <?= e($tone) ?>">
                    <span class="return-icon"><?= icon($row['status'] === 'disetujui' ? 'check-circle' : ($row['status'] === 'ditolak' ? 'x-circle' : 'return'), 19) ?></span>
                    <div class="return-body">
                        <div class="return-title">
                            <span class="mono"><?= e($row['no_retur']) ?></span>
                            <?= status_badge($row['status']) ?>
                            <?= status_badge($row['tindakan']) ?>
                            <?php if ((int) $row['layak_jual'] === 1): ?>
                                <span class="tag">Layak jual - stok kembali</span>
                            <?php else: ?>
                                <span class="tag red">Tidak layak jual - kerugian <?= rupiah($row['nilai_rugi']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="return-meta">
                            <?= e($row['barang']) ?> - <?= angka($row['jumlah']) ?> <?= e($row['satuan']) ?> -
                            nilai jual <?= rupiah($row['nilai_retur']) ?><br>
                            Dari transaksi <a class="mono strong" href="<?= url('transaksi/' . $row['transaksi_id']) ?>"><?= e($row['no_transaksi']) ?></a>
                            (<?= e(tanggal_id($row['waktu_transaksi'], true)) ?>) - kasir <?= e($row['kasir']) ?>
                        </div>
                        <div class="return-reason"><?= e($row['alasan']) ?></div>

                        <?php if ($row['status'] === 'menunggu' && $isOwner): ?>
                            <form method="post" action="<?= url('retur/' . $row['id'] . '/verifikasi') ?>" data-confirm="Simpan keputusan retur? Tindakan ini tidak bisa dibatalkan" class="mt-12">
                                <?= csrf_field() ?>
                                <div class="form-group">
                                    <textarea name="alasan" class="textarea" rows="2" maxlength="255" placeholder="Catatan verifikasi (opsional)"></textarea>
                                </div>
                                <div class="return-actions">
                                    <button type="submit" name="aksi" value="setuju" class="btn btn-primary btn-sm"><?= icon('check', 14) ?> Setujui Retur</button>
                                    <button type="submit" name="aksi" value="tolak" class="btn btn-danger btn-sm"><?= icon('close', 14) ?> Tolak</button>
                                </div>
                            </form>
                        <?php elseif ($row['status'] === 'menunggu'): ?>
                            <div class="return-actions">
                                <span class="badge badge-warning">Menunggu persetujuan pemilik</span>
                            </div>
                        <?php else: ?>
                            <div class="return-actions">
                                <span class="muted small">Diputuskan oleh <?= e($row['penyetuju'] ?? '-') ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="callout mt-20">
    <?= icon('info', 18) ?>
    <div>Retur layak jual menambah stok kembali. Retur tidak layak jual dicatat sebagai kerugian sebesar harga beli, bukan harga jual. Batas pengajuan dan persetujuan adalah 2 hari setelah transaksi</div>
</div>