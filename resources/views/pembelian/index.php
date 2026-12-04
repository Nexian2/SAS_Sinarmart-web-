<?php
$summary = array_merge(
    ['total' => 0, 'menunggu_penerimaan' => 0, 'diterima' => 0, 'dibatalkan' => 0],
    $summary
);
?>
<div class="page-header">
    <div>
        <h1>Pengadaan PO</h1>
        <p class="page-subtitle">Buat PO ke pemasok. Nomor PO dibuat otomatis dan status awalnya menunggu penerimaan barang</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('pembelian/create') ?>" class="btn btn-primary"><?= icon('plus', 17) ?> Buat PO</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('clipboard', 21) ?></div>
            <span class="tag">Total</span>
        </div>
        <div class="stat-label">Dokumen PO</div>
        <div class="stat-value"><?= angka($summary['total']) ?></div>
        <div class="stat-meta">Seluruh status pengadaan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('clock', 21) ?></div>
            <span class="tag orange">Aktif</span>
        </div>
        <div class="stat-label">Menunggu Penerimaan</div>
        <div class="stat-value"><?= angka($summary['menunggu_penerimaan']) ?></div>
        <div class="stat-meta">Barang belum masuk stok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('package-check', 21) ?></div>
            <span class="tag">Selesai</span>
        </div>
        <div class="stat-label">Diterima</div>
        <div class="stat-value"><?= angka($summary['diterima']) ?></div>
        <div class="stat-meta">Sudah ada faktur penerimaan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('warning', 21) ?></div>
            <span class="tag">Restock</span>
        </div>
        <div class="stat-label">Kebutuhan Pengadaan</div>
        <div class="stat-value"><?= angka(count($suggestions)) ?></div>
        <div class="stat-meta">Barang yang stoknya di bawah minimum</div>
    </div>
</div>

<?php if ($suggestions !== []): ?>
    <div class="card mb-20">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Daftar Kebutuhan Pengadaan</div>
                <div class="card-subtitle">Otomatis diperbarui dari stok barang yang menipis</div>
            </div>
            <span class="badge badge-warning"><?= angka(count($suggestions)) ?> barang</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th class="num">Stok</th>
                        <th class="num">Minimum</th>
                        <th class="num">Saran Pesan</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suggestions as $row): ?>
                        <tr>
                            <td>
                                <span class="cell-main"><?= e($row['nama']) ?></span>
                                <span class="cell-sub mono"><?= e($row['kode']) ?> - <?= e($row['satuan']) ?></span>
                            </td>
                            <td class="num text-danger strong"><?= angka($row['stok']) ?></td>
                            <td class="num"><?= angka($row['stok_minimum']) ?></td>
                            <td class="num strong"><?= angka($row['saran']) ?></td>
                            <td class="actions">
                                <a href="<?= url('pembelian/create?barang=' . urlencode($row['kode']) . '&jumlah=' . (int) $row['saran']) ?>" class="btn btn-outline btn-xs"><?= icon('plus', 13) ?> Buat PO</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <form method="get" action="<?= url('pembelian') ?>" class="toolbar">
        <div class="search-box">
            <?= icon('search', 17) ?>
            <input type="search" name="q" class="input" value="<?= e($filters['q']) ?>" placeholder="Cari nomor PO atau pemasok…" aria-label="Cari pengadaan PO">
        </div>
        <div class="filter-group">
            <select name="status" class="select" aria-label="Status PO" data-auto-submit>
                <option value="semua" <?= $filters['status'] === 'semua' ? 'selected' : '' ?>>Semua status</option>
                <option value="menunggu_penerimaan" <?= $filters['status'] === 'menunggu_penerimaan' ? 'selected' : '' ?>>Menunggu Penerimaan</option>
                <option value="diterima" <?= $filters['status'] === 'diterima' ? 'selected' : '' ?>>Diterima</option>
                <option value="dibatalkan" <?= $filters['status'] === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('filter', 15) ?> Terapkan</button>
            <?php if ($filters['q'] !== '' || $filters['status'] !== 'semua'): ?>
                <a href="<?= url('pembelian') ?>" class="btn btn-ghost btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($orders === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('clipboard', 24) ?></div>
            <h3>Belum ada pengadaan PO</h3>
            <p><?= $filters['q'] !== '' || $filters['status'] !== 'semua' ? 'Tidak ada PO yang cocok dengan filter' : 'Buat PO pertama untuk memesan barang ke pemasok' ?></p>
            <a href="<?= url('pembelian/create') ?>" class="btn btn-primary btn-sm mt-12">Buat PO</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. PO</th>
                        <th>Pemasok</th>
                        <th>Tanggal</th>
                        <th class="num">Baris / Unit</th>
                        <th class="num">Nilai Pesanan</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $row): ?>
                        <tr>
                            <td>
                                <span class="cell-main mono"><?= e($row['no_po']) ?></span>
                                <span class="cell-sub">Dibuat <?= e($row['pembuat']) ?></span>
                            </td>
                            <td><?= e($row['pemasok']) ?></td>
                            <td class="muted"><?= e(tanggal_id($row['tanggal'])) ?></td>
                            <td class="num">
                                <strong><?= angka($row['total_unit']) ?></strong>
                                <span class="cell-sub"><?= angka($row['jumlah_baris']) ?> baris</span>
                            </td>
                            <td class="num strong"><?= rupiah($row['nilai']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td class="actions">
                                <a href="<?= url('pembelian/' . $row['id']) ?>" class="btn btn-outline btn-xs"><?= icon('eye', 13) ?> Detail</a>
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
    <div>PO yang sudah dibuat tercatat di log pengadaan (jejak perubahan). Penerimaan barang dibuat dari detail PO supaya stok dan dokumen tetap terhubung</div>
</div>