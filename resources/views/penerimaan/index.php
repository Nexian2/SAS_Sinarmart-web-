<?php
$summary = $summary ?: ['total' => 0, 'menunggu' => 0, 'disetujui' => 0];
$currentUser = $currentUser ?? auth_user();
$canManage = in_array($currentUser['peran'] ?? null, ['pemilik', 'admin_gudang'], true);
?>
<div class="page-header">
    <div>
        <h1>Faktur Barang Masuk</h1>
        <p class="page-subtitle"><?= $canManage ? 'Catat faktur barang masuk. Stok baru bertambah setelah pemilik memverifikasi; barang rusak dicatat sebagai kerugian' : 'Daftar faktur barang masuk dari pemasok beserta status verifikasinya' ?></p>
    </div>
    <?php if ($canManage): ?>
        <div class="page-actions">
            <a href="<?= url('utang') ?>" class="btn btn-outline"><?= icon('wallet', 16) ?> Utang Dagang</a>
            <a href="<?= url('retur-pemasok') ?>" class="btn btn-outline"><?= icon('return', 16) ?> Retur Pemasok</a>
            <a href="<?= url('penerimaan/create') ?>" class="btn btn-primary"><?= icon('plus', 17) ?> Catat Penerimaan</a>
        </div>
    <?php endif; ?>
</div>

<?php if ((int) $summary['menunggu'] > 0): ?>
    <div class="alert-banner">
        <span class="icon"><?= icon('clock', 20) ?></span>
        <div class="body">
            <strong><?= angka($summary['menunggu']) ?> penerimaan menunggu verifikasi pemilik</strong>
            <p>Stok dari faktur ini belum bertambah. Pemilik bisa menyetujui atau menolak lewat detail penerimaan</p>
        </div>
        <a href="<?= url('penerimaan?status=menunggu') ?>" class="btn btn-secondary btn-sm">Lihat yang Menunggu</a>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('truck', 21) ?></div>
            <span class="tag">Total</span>
        </div>
        <div class="stat-label">Faktur Tercatat</div>
        <div class="stat-value"><?= angka($summary['total']) ?></div>
        <div class="stat-meta">Seluruh status verifikasi</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('clock', 21) ?></div>
            <span class="tag orange">Pending</span>
        </div>
        <div class="stat-label">Menunggu Verifikasi</div>
        <div class="stat-value"><?= angka($summary['menunggu']) ?></div>
        <div class="stat-meta">Belum menambah stok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('package-check', 21) ?></div>
            <span class="tag">Selesai</span>
        </div>
        <div class="stat-label">Disetujui</div>
        <div class="stat-value"><?= angka($summary['disetujui']) ?></div>
        <div class="stat-meta">Stok sudah ditambahkan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('filter', 21) ?></div>
            <span class="tag">Hasil</span>
        </div>
        <div class="stat-label">Daftar Ditampilkan</div>
        <div class="stat-value"><?= angka(count($receipts)) ?></div>
        <div class="stat-meta">Status: <?= e($filters['status']) ?></div>
    </div>
</div>

<div class="card">
    <form method="get" action="<?= url('penerimaan') ?>" class="toolbar">
        <div class="search-box">
            <?= icon('search', 17) ?>
            <input type="search" name="q" class="input" value="<?= e($filters['q']) ?>" placeholder="Cari nomor faktur atau pemasok…" aria-label="Cari penerimaan">
        </div>
        <div class="filter-group">
            <select name="status" class="select" aria-label="Status verifikasi" data-auto-submit>
                <option value="semua" <?= $filters['status'] === 'semua' ? 'selected' : '' ?>>Semua status</option>
                <option value="menunggu" <?= $filters['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="disetujui" <?= $filters['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                <option value="ditolak" <?= $filters['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('filter', 15) ?> Terapkan</button>
            <?php if ($filters['q'] !== '' || $filters['status'] !== 'semua'): ?>
                <a href="<?= url('penerimaan') ?>" class="btn btn-ghost btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($receipts === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('truck', 24) ?></div>
            <h3>Tidak ada penerimaan</h3>
            <p><?= $filters['q'] !== '' || $filters['status'] !== 'semua' ? 'Tidak ada faktur yang cocok dengan filter' : 'Belum ada faktur barang masuk yang dicatat' ?></p>
            <?php if ($canManage): ?>
                <a href="<?= url('penerimaan/create') ?>" class="btn btn-primary btn-sm mt-12">Catat Penerimaan</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>Pemasok</th>
                        <th>Tanggal</th>
                        <th class="num">Baris / Item</th>
                        <th class="num">Nilai Faktur</th>
                        <th>Pembayaran</th>
                        <th>Verifikasi</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($receipts as $row): ?>
                        <tr>
                            <td>
                                <span class="cell-main mono"><?= e($row['no_faktur']) ?></span>
                                <span class="cell-sub">Dibuat <?= e($row['pembuat']) ?></span>
                            </td>
                            <td><?= e($row['pemasok']) ?></td>
                            <td class="muted"><?= e(tanggal_id($row['tanggal'])) ?></td>
                            <td class="num">
                                <strong><?= angka($row['total_item']) ?></strong>
                                <span class="cell-sub"><?= angka($row['jumlah_baris']) ?> baris</span>
                            </td>
                            <td class="num strong"><?= rupiah($row['nilai']) ?></td>
                            <td>
                                <?= status_badge($row['status_bayar']) ?>
                                <?php if ($row['status_bayar'] === 'utang' && !empty($row['jatuh_tempo'])): ?>
                                    <span class="cell-sub">Tempo <?= e(tanggal_id($row['jatuh_tempo'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= status_badge($row['status_verifikasi']) ?>
                                <?php if (!empty($row['verifikator'])): ?>
                                    <span class="cell-sub">oleh <?= e($row['verifikator']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <a class="btn btn-outline btn-xs" href="<?= url('penerimaan/' . $row['id']) ?>"><?= icon('eye', 13) ?> Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>