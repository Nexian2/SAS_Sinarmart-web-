<?php
$summary = $summary ?: ['total' => 0, 'menipis' => 0, 'unit' => 0, 'nilai' => 0];
$firstPage = max(1, $page - 2);
$lastPage = min($totalPages, $page + 2);
?>
<div class="page-header">
    <div>
        <h1>Data Barang</h1>
        <p class="page-subtitle">Kelola katalog, harga, dan stok. Setiap perubahan harga atau stok harus disertai alasan dan tercatat di jejak perubahan</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('barang/create') ?>" class="btn btn-primary"><?= icon('plus', 17) ?> Tambah Barang</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('package', 21) ?></div>
            <span class="tag">Total</span>
        </div>
        <div class="stat-label">Barang Terdaftar</div>
        <div class="stat-value"><?= angka($summary['total']) ?></div>
        <div class="stat-meta"><?= angka($summary['unit']) ?> unit stok aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('warning', 21) ?></div>
            <span class="tag orange">Restock</span>
        </div>
        <div class="stat-label">Stok Menipis</div>
        <div class="stat-value"><?= angka($summary['menipis']) ?></div>
        <div class="stat-meta">Stok aktif ≤ stok minimum</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('coins', 21) ?></div>
            <span class="trend">Modal</span>
        </div>
        <div class="stat-label">Nilai Persediaan</div>
        <div class="stat-value smaller"><?= rupiah($summary['nilai']) ?></div>
        <div class="stat-meta">Stok × harga beli</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('filter', 21) ?></div>
            <span class="tag">Hasil</span>
        </div>
        <div class="stat-label">Sesuai Filter</div>
        <div class="stat-value"><?= angka($total) ?></div>
        <div class="stat-meta">Halaman <?= (int) $page ?> dari <?= (int) $totalPages ?></div>
    </div>
</div>

<div class="card">
    <form method="get" action="<?= url('barang') ?>" class="toolbar">
        <div class="search-box">
            <?= icon('search', 17) ?>
            <input type="search" name="q" class="input" value="<?= e($filters['q']) ?>" placeholder="Cari kode atau nama barang…" aria-label="Cari barang">
        </div>
        <div class="filter-group">
            <select name="kategori" class="select" aria-label="Kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category) ?>" <?= $filters['kategori'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="select" aria-label="Status aktif">
                <option value="semua" <?= $filters['status'] === 'semua' ? 'selected' : '' ?>>Semua status</option>
                <option value="aktif" <?= $filters['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= $filters['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <select name="stok" class="select" aria-label="Kondisi stok">
                <option value="">Semua stok</option>
                <option value="menipis" <?= $filters['stok'] === 'menipis' ? 'selected' : '' ?>>Menipis</option>
                <option value="habis" <?= $filters['stok'] === 'habis' ? 'selected' : '' ?>>Habis</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('filter', 15) ?> Terapkan</button>
            <?php if ($filters['q'] !== '' || $filters['kategori'] !== '' || $filters['status'] !== 'semua' || $filters['stok'] !== ''): ?>
                <a href="<?= url('barang') ?>" class="btn btn-ghost btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($items === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('package', 24) ?></div>
            <h3>Tidak ada barang ditemukan</h3>
            <p>Ubah kata kunci atau filter, atau tambahkan barang baru ke katalog</p>
            <a href="<?= url('barang/create') ?>" class="btn btn-primary btn-sm mt-12">Tambah Barang</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th class="num">Harga Beli</th>
                        <th class="num">Harga Jual</th>
                        <th class="num">Stok</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $row):
                        [$tone, $label] = stock_state($row['stok'], $row['stok_minimum']);
                        $barMax = max((int) $row['stok_minimum'] * 2, (int) $row['stok'], 1);
                        $width = min(100, round(((int) $row['stok'] / $barMax) * 100));
                        ?>
                        <tr>
                            <td>
                                <div class="cell-product">
                                    <span class="product-thumb <?= $row['aktif'] ? '' : 'orange' ?>"><?= e(mb_substr($row['nama'], 0, 2)) ?></span>
                                    <div>
                                        <span class="cell-main"><?= e($row['nama']) ?></span>
                                        <span class="cell-sub mono"><?= e($row['kode']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="tag"><?= e($row['kategori']) ?></span></td>
                            <td class="muted"><?= e($row['satuan']) ?></td>
                            <td class="num"><?= rupiah($row['harga_beli']) ?></td>
                            <td class="num strong"><?= rupiah($row['harga_jual']) ?></td>
                            <td class="num">
                                <strong><?= angka($row['stok']) ?></strong>
                                <div class="stock-bar <?= e($tone) ?>"><span style="width: <?= $width ?>%"></span></div>
                                <span class="cell-sub">min <?= angka($row['stok_minimum']) ?></span>
                            </td>
                            <td>
                                <?php if ((int) $row['aktif'] === 1): ?>
                                    <span class="badge badge-success">Aktif</span>
                                    <span class="cell-sub"><span class="badge badge-<?= e($tone) ?>"><?= e($label) ?></span></span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <div class="table-actions">
                                    <a href="<?= url('barang/' . urlencode($row['kode']) . '/edit') ?>" class="btn btn-outline btn-xs"><?= icon('edit', 13) ?> Ubah</a>
                                    <?php if ((int) $row['aktif'] === 1): ?>
                                        <button type="button" class="btn btn-danger btn-xs" data-modal-open="modal-nonaktif-<?= e($row['kode']) ?>"><?= icon('power', 13) ?> Nonaktifkan</button>
                                    <?php else: ?>
                                        <form method="post" action="<?= url('barang/' . urlencode($row['kode']) . '/toggle') ?>" data-confirm="Aktifkan kembali barang <?= e($row['nama']) ?>?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="alasan" value="Barang diaktifkan kembali">
                                            <button type="submit" class="btn btn-success btn-xs"><?= icon('refresh', 13) ?> Aktifkan</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <span>Menampilkan <?= count($items) ?> dari <?= angka($total) ?> barang</span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a href="<?= url('barang' . query_string(['halaman' => $page - 1])) ?>" aria-label="Halaman sebelumnya">‹</a>
                <?php endif; ?>
                <?php for ($i = $firstPage; $i <= $lastPage; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= url('barang' . query_string(['halaman' => $i])) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= url('barang' . query_string(['halaman' => $page + 1])) ?>" aria-label="Halaman berikutnya">›</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php foreach ($items as $row): ?>
    <?php if ((int) $row['aktif'] === 1): ?>
        <div class="modal-backdrop hidden" id="modal-nonaktif-<?= e($row['kode']) ?>">
            <div class="modal-card">
                <div class="modal-head">
                    <h3>Nonaktifkan Barang</h3>
                    <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?= icon('close', 16) ?></button>
                </div>
                <form method="post" action="<?= url('barang/' . urlencode($row['kode']) . '/toggle') ?>">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <p class="small muted mb-16">
                            Barang <strong><?= e($row['nama']) ?></strong> akan disembunyikan dari kasir. Data dan riwayatnya tidak dihapus
                        </p>
                        <div class="form-group">
                            <label class="form-label" for="alasan-<?= e($row['kode']) ?>">Alasan penonaktifan <span class="req">*</span></label>
                            <textarea id="alasan-<?= e($row['kode']) ?>" name="alasan" class="textarea" rows="3" required placeholder="Contoh: produk tidak lagi dijual"></textarea>
                            <div class="form-hint">Alasan harus diisi dan akan dicatat di jejak perubahan</div>
                        </div>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                        <button type="submit" class="btn btn-danger"><?= icon('power', 15) ?> Nonaktifkan</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>