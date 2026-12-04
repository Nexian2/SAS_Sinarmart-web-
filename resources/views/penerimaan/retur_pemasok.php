<div class="page-header">
    <div>
        <h1>Retur Pemasok</h1>
        <p class="page-subtitle">Barang rusak dari penerimaan yang sudah disetujui pemilik. Barang ini tidak masuk stok jual dan menunggu klaim ke pemasok</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('penerimaan') ?>" class="btn btn-outline"><?= icon('truck', 16) ?> Penerimaan</a>
        <a href="<?= url('pembelian') ?>" class="btn btn-outline"><?= icon('clipboard', 16) ?> Pesanan Pembelian</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon red"><?= icon('package', 21) ?></div>
            <span class="tag red">Rusak</span>
        </div>
        <div class="stat-label">Total Unit Rusak</div>
        <div class="stat-value"><?= angka($summary['total_unit']) ?></div>
        <div class="stat-meta">Dari penerimaan yang disetujui</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('coins', 21) ?></div>
            <span class="tag orange">Kerugian</span>
        </div>
        <div class="stat-label">Nilai Barang Rusak</div>
        <div class="stat-value smaller"><?= rupiah($summary['total_nilai']) ?></div>
        <div class="stat-meta">Dihitung dari harga beli</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('clock', 21) ?></div>
            <span class="tag">Klaim</span>
        </div>
        <div class="stat-label">Belum Diklaim</div>
        <div class="stat-value"><?= angka($summary['belum_diklaim']) ?></div>
        <div class="stat-meta">Baris menunggu proses retur pemasok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('check-circle', 21) ?></div>
            <span class="tag">Selesai</span>
        </div>
        <div class="stat-label">Sudah Diklaim</div>
        <div class="stat-value"><?= angka(count($rows) - $summary['belum_diklaim']) ?></div>
        <div class="stat-meta">Sudah ditandai ke pemasok</div>
    </div>
</div>

<div class="card">
    <div class="card-header with-border">
        <div>
            <div class="card-title">Daftar Retur Pemasok</div>
            <div class="card-subtitle">Barang rusak yang tercatat saat verifikasi penerimaan</div>
        </div>
        <span class="badge badge-muted"><?= angka(count($rows)) ?> baris</span>
    </div>

    <?php if ($rows === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('return', 24) ?></div>
            <h3>Tidak ada barang rusak</h3>
            <p>Barang rusak yang dicatat di penerimaan akan muncul di sini setelah disetujui pemilik</p>
            <a href="<?= url('penerimaan/create') ?>" class="btn btn-primary btn-sm mt-12">Catat Penerimaan</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Faktur / Pemasok</th>
                        <th>Barang</th>
                        <th class="num">Rusak</th>
                        <th class="num">Nilai Kerugian</th>
                        <th>Catatan</th>
                        <th>Status Klaim</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td>
                                <span class="cell-main mono"><?= e($row['no_faktur']) ?></span>
                                <span class="cell-sub"><?= e($row['pemasok']) ?> - <?= e(tanggal_id($row['tanggal'])) ?></span>
                            </td>
                            <td>
                                <span class="cell-main"><?= e($row['nama']) ?></span>
                                <span class="cell-sub mono"><?= e($row['kode_barang']) ?> - <?= e($row['satuan']) ?></span>
                            </td>
                            <td class="num text-danger strong"><?= angka($row['jumlah_rusak']) ?></td>
                            <td class="num strong"><?= rupiah($row['nilai']) ?></td>
                            <td class="muted"><?= $row['catatan'] ? e($row['catatan']) : '—' ?></td>
                            <td><?= status_badge($row['status_klaim']) ?></td>
                            <td class="actions">
                                <div class="table-actions">
                                    <a href="<?= url('penerimaan/' . $row['penerimaan_id']) ?>" class="btn btn-outline btn-xs"><?= icon('eye', 13) ?> Faktur</a>
                                    <?php if ($row['status_klaim'] === 'belum_diklaim'): ?>
                                        <form method="post" action="<?= url('retur-pemasok/' . $row['id'] . '/klaim') ?>" data-confirm="Tandai barang rusak ini sudah diklaim ke pemasok?">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-primary btn-xs"><?= icon('check', 13) ?> Klaim</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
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
    <div>Hanya jumlah baik yang menambah stok jual. Jumlah rusak dicatat sebagai kerugian dan masuk daftar retur pemasok untuk klaim penggantian</div>
</div>