<?php
$supplierCount = count($suppliers);
$receiptCount = array_sum(array_map(static fn (array $row): int => (int) $row['jumlah_penerimaan'], $suppliers));
$unitCount = array_sum(array_map(static fn (array $row): int => (int) $row['total_barang'], $suppliers));
$currentUser = $currentUser ?? auth_user();
$canManage = in_array($currentUser['peran'] ?? null, ['pemilik', 'admin_gudang'], true);
?>
<div class="page-header">
    <div>
        <h1>Pemasok</h1>
        <p class="page-subtitle"><?= $canManage ? 'Kelola pemasok untuk pencatatan penerimaan barang' : 'Daftar pemasok yang bekerja sama dengan Sinar Mart' ?></p>
    </div>
    <?php if ($canManage): ?>
        <div class="page-actions">
            <a href="<?= url('pemasok/create') ?>" class="btn btn-primary"><?= icon('plus', 17) ?> Tambah Pemasok</a>
        </div>
    <?php endif; ?>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('store', 21) ?></div>
            <span class="tag">Mitra</span>
        </div>
        <div class="stat-label">Pemasok Terdaftar</div>
        <div class="stat-value"><?= angka($supplierCount) ?></div>
        <div class="stat-meta">Dipakai di faktur</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('truck', 21) ?></div>
            <span class="tag">Faktur</span>
        </div>
        <div class="stat-label">Total Penerimaan</div>
        <div class="stat-value"><?= angka($receiptCount) ?></div>
        <div class="stat-meta">Seluruh pemasok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('package', 21) ?></div>
            <span class="tag">Unit</span>
        </div>
        <div class="stat-label">Barang Masuk</div>
        <div class="stat-value"><?= angka($unitCount) ?></div>
        <div class="stat-meta">Akumulasi jumlah faktur</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('search', 21) ?></div>
            <span class="tag">Filter</span>
        </div>
        <div class="stat-label">Hasil Pencarian</div>
        <div class="stat-value"><?= angka($supplierCount) ?></div>
        <div class="stat-meta"><?= $search !== '' ? 'Kata kunci: ' . e($search) : 'Semua pemasok' ?></div>
    </div>
</div>

<div class="card">
    <form method="get" action="<?= url('pemasok') ?>" class="toolbar">
        <div class="search-box">
            <?= icon('search', 17) ?>
            <input type="search" name="q" class="input" value="<?= e($search) ?>" placeholder="Cari nama atau kontak pemasok…" aria-label="Cari pemasok">
        </div>
        <div class="filter-group">
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('filter', 15) ?> Cari</button>
            <?php if ($search !== ''): ?>
                <a href="<?= url('pemasok') ?>" class="btn btn-ghost btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($suppliers === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('store', 24) ?></div>
            <h3>Belum ada pemasok</h3>
            <p><?= $search !== '' ? 'Tidak ada pemasok yang cocok dengan pencarian' : 'Tambahkan pemasok pertama supaya penerimaan barang bisa dicatat' ?></p>
            <?php if ($canManage): ?>
                <a href="<?= url('pemasok/create') ?>" class="btn btn-primary btn-sm mt-12">Tambah Pemasok</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pemasok</th>
                        <th>Kontak</th>
                        <th class="num">Penerimaan</th>
                        <th class="num">Total Barang</th>
                        <?php if ($canManage): ?>
                            <th class="actions">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suppliers as $row): ?>
                        <tr>
                            <td>
                                <div class="cell-product">
                                    <span class="product-thumb"><?= e(mb_substr($row['nama'], 0, 2)) ?></span>
                                    <div>
                                        <span class="cell-main"><?= e($row['nama']) ?></span>
                                        <span class="cell-sub">Pemasok #<?= (int) $row['id'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($row['kontak'])): ?>
                                    <span class="mono"><?= e($row['kontak']) ?></span>
                                <?php else: ?>
                                    <span class="muted">Belum diisi</span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><?= angka($row['jumlah_penerimaan']) ?></td>
                            <td class="num strong"><?= angka($row['total_barang']) ?></td>
                            <?php if ($canManage): ?>
                                <td class="actions">
                                    <a href="<?= url('pemasok/' . $row['id'] . '/edit') ?>" class="btn btn-outline btn-xs"><?= icon('edit', 13) ?> Ubah</a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="callout mt-20">
    <?= icon('info', 18) ?>
    <div>Data pemasok tidak dihapus permanen. Kalau sudah tidak dipakai, cukup berhenti memilihnya di faktur baru supaya riwayat penerimaan tetap utuh</div>
</div>