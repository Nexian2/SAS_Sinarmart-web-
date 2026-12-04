<?php
$user = $currentUser ?? auth_user();
$role = $user['peran'] ?? null;
$navPdo = \App\Core\Database::connection();

$lowStockCount = 0;
$pendingReceipts = 0;
$pendingReturns = 0;
$pendingUsers = 0;
$pendingPurchaseOrders = 0;
$pendingSupplierReturns = 0;
$pendingSupplierOrders = 0;

if (in_array($role, ['pemilik', 'admin_gudang'], true)) {
    $lowStockCount = (int) $navPdo->query(
        "SELECT COUNT(*) FROM barang WHERE aktif = 1 AND stok <= stok_minimum"
    )->fetchColumn();
}

if (in_array($role, ['pemilik', 'admin_gudang'], true)) {
    $pendingReceipts = (int) $navPdo->query(
        "SELECT COUNT(*) FROM penerimaan WHERE status_verifikasi = 'menunggu'"
    )->fetchColumn();

    $pendingPurchaseOrders = (int) $navPdo->query(
        "SELECT COUNT(*) FROM pesanan_pembelian WHERE status = 'menunggu_penerimaan'"
    )->fetchColumn();

    $pendingSupplierReturns = (int) $navPdo->query(
        "SELECT COUNT(*) FROM detail_penerimaan d
         JOIN penerimaan p ON p.id = d.penerimaan_id
         WHERE p.status_verifikasi = 'disetujui' AND d.jumlah_rusak > 0
           AND d.status_klaim = 'belum_diklaim'"
    )->fetchColumn();
}

if (in_array($role, ['pemilik', 'kasir'], true)) {
    $pendingReturns = (int) $navPdo->query(
        "SELECT COUNT(*) FROM retur WHERE status = 'menunggu'"
    )->fetchColumn();
}

if ($role === 'pemilik') {
    $pendingUsers = (int) $navPdo->query(
        "SELECT COUNT(*) FROM pengguna WHERE aktif = 0"
    )->fetchColumn();
}

if ($role === 'pemasok') {
    $statement = $navPdo->prepare(
        "SELECT COUNT(*) FROM pesanan_pembelian
         WHERE pemasok_id = :supplier AND status = 'menunggu_penerimaan' AND konfirmasi_pemasok = 'belum'"
    );
    $statement->execute(['supplier' => \App\Core\Auth::supplierId() ?? 0]);
    $pendingSupplierOrders = (int) $statement->fetchColumn();
}
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url('dashboard') ?>">
        <span class="brand-logo">
            <img src="<?= asset('img/logo-mark.png') ?>" alt="Logo Sinar Mart">
        </span>
        <div>
            <div class="brand-name">Sinar <span>Mart</span></div>
            <div class="brand-sub">Grocery Store</div>
        </div>
    </a>

    <nav class="sidebar-nav">
        <?php if ($role === 'pemilik'): ?>
            <div class="nav-group">
                <div class="nav-group-label">Ringkasan</div>
                <a class="nav-link <?= nav_active('/dashboard') ?>" href="<?= url('dashboard') ?>">
                    <?= icon('dashboard', 18) ?> Dashboard
                </a>
            </div>

            <div class="nav-group">
                <div class="nav-group-label">Operasional</div>
                <a class="nav-link <?= nav_active('/transaksi') ?>" href="<?= url('transaksi') ?>">
                    <?= icon('receipt', 18) ?> Transaksi
                </a>
                <a class="nav-link <?= nav_active('/retur') ?>" href="<?= url('retur') ?>">
                    <?= icon('return', 18) ?> Retur
                    <?php if ($pendingReturns > 0): ?><span class="nav-badge orange"><?= $pendingReturns ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/shift') ?>" href="<?= url('shift') ?>">
                    <?= icon('clock', 18) ?> Shift Kasir
                </a>
            </div>

            <div class="nav-group">
                <div class="nav-group-label">Inventori</div>
                <a class="nav-link <?= nav_active('/barang') ?>" href="<?= url('barang') ?>">
                    <?= icon('package', 18) ?> Data Barang
                    <?php if ($lowStockCount > 0): ?><span class="nav-badge orange"><?= $lowStockCount ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/penerimaan') ?>" href="<?= url('penerimaan') ?>">
                    <?= icon('truck', 18) ?> Penerimaan
                    <?php if ($pendingReceipts > 0): ?><span class="nav-badge orange"><?= $pendingReceipts ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/pembelian') ?>" href="<?= url('pembelian') ?>">
                    <?= icon('clipboard', 18) ?> Pengadaan PO
                    <?php if ($pendingPurchaseOrders > 0): ?><span class="nav-badge orange"><?= $pendingPurchaseOrders ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/utang') ?>" href="<?= url('utang') ?>">
                    <?= icon('wallet', 18) ?> Utang Toko
                </a>
                <a class="nav-link <?= nav_active('/retur-pemasok') ?>" href="<?= url('retur-pemasok') ?>">
                    <?= icon('return', 18) ?> Retur Pemasok
                    <?php if ($pendingSupplierReturns > 0): ?><span class="nav-badge orange"><?= $pendingSupplierReturns ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/pemasok') ?>" href="<?= url('pemasok') ?>">
                    <?= icon('store', 18) ?> Pemasok
                </a>
            </div>

            <div class="nav-group">
                <div class="nav-group-label">Analitik & Kontrol</div>
                <a class="nav-link <?= nav_active('/laporan') ?>" href="<?= url('laporan') ?>">
                    <?= icon('chart', 18) ?> Laporan
                </a>
                <a class="nav-link <?= nav_active('/jejak') ?>" href="<?= url('jejak') ?>">
                    <?= icon('history', 18) ?> Jejak Perubahan
                </a>
                <a class="nav-link <?= nav_active('/pengguna') ?>" href="<?= url('pengguna') ?>">
                    <?= icon('users', 18) ?> Kelola Pengguna
                    <?php if ($pendingUsers > 0): ?><span class="nav-badge"><?= $pendingUsers ?></span><?php endif; ?>
                </a>
            </div>
        <?php elseif ($role === 'admin_gudang'): ?>
            <div class="nav-group">
                <div class="nav-group-label">Ringkasan</div>
                <a class="nav-link <?= nav_active('/dashboard') ?>" href="<?= url('dashboard') ?>">
                    <?= icon('dashboard', 18) ?> Dashboard
                </a>
            </div>
            <div class="nav-group">
                <div class="nav-group-label">Inventori</div>
                <a class="nav-link <?= nav_active('/barang') ?>" href="<?= url('barang') ?>">
                    <?= icon('package', 18) ?> Data Barang
                </a>
                <a class="nav-link" href="<?= url('barang?stok=menipis') ?>">
                    <?= icon('warning', 18) ?> Stok Menipis
                    <?php if ($lowStockCount > 0): ?><span class="nav-badge orange"><?= $lowStockCount ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/penerimaan') ?>" href="<?= url('penerimaan') ?>">
                    <?= icon('truck', 18) ?> Penerimaan
                    <?php if ($pendingReceipts > 0): ?><span class="nav-badge orange"><?= $pendingReceipts ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/pembelian') ?>" href="<?= url('pembelian') ?>">
                    <?= icon('clipboard', 18) ?> Pengadaan PO
                    <?php if ($pendingPurchaseOrders > 0): ?><span class="nav-badge orange"><?= $pendingPurchaseOrders ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/utang') ?>" href="<?= url('utang') ?>">
                    <?= icon('wallet', 18) ?> Utang Toko
                </a>
                <a class="nav-link <?= nav_active('/retur-pemasok') ?>" href="<?= url('retur-pemasok') ?>">
                    <?= icon('return', 18) ?> Retur Pemasok
                    <?php if ($pendingSupplierReturns > 0): ?><span class="nav-badge orange"><?= $pendingSupplierReturns ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/pemasok') ?>" href="<?= url('pemasok') ?>">
                    <?= icon('store', 18) ?> Pemasok
                </a>
            </div>
            <div class="nav-group">
                <div class="nav-group-label">Akses Terbatas</div>
                <span class="nav-link is-locked" title="Menu transaksi kasir hanya untuk Kasir dan Pemilik" aria-disabled="true">
                    <?= icon('lock', 18) ?> Transaksi Kasir
                    <span class="nav-badge muted">Terkunci</span>
                </span>
                <span class="nav-link is-locked" title="Laporan laba hanya untuk Pemilik" aria-disabled="true">
                    <?= icon('lock', 18) ?> Laporan Laba
                    <span class="nav-badge muted">Terkunci</span>
                </span>
            </div>
            <div class="nav-group">
                <div class="nav-group-label">Panduan</div>
                <a class="nav-link" href="<?= url('penerimaan/create') ?>">
                    <?= icon('plus', 18) ?> Catat Barang Masuk
                </a>
            </div>
        <?php elseif ($role === 'kasir'): ?>
            <div class="nav-group">
                <div class="nav-group-label">Ringkasan</div>
                <a class="nav-link <?= nav_active('/dashboard') ?>" href="<?= url('dashboard') ?>">
                    <?= icon('dashboard', 18) ?> Dashboard
                </a>
            </div>
            <div class="nav-group">
                <div class="nav-group-label">Kasir</div>
                <a class="nav-link <?= nav_active('/kasir') ?>" href="<?= url('kasir') ?>">
                    <?= icon('cart', 18) ?> Transaksi Baru
                </a>
                <a class="nav-link <?= nav_active('/transaksi') ?>" href="<?= url('transaksi') ?>">
                    <?= icon('receipt', 18) ?> Riwayat Transaksi
                </a>
                <a class="nav-link <?= nav_active('/retur') ?>" href="<?= url('retur') ?>">
                    <?= icon('return', 18) ?> Retur
                    <?php if ($pendingReturns > 0): ?><span class="nav-badge orange"><?= $pendingReturns ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/shift') ?>" href="<?= url('shift') ?>">
                    <?= icon('clock', 18) ?> Shift Saya
                </a>
            </div>
        <?php elseif ($role === 'pemasok'): ?>
            <div class="nav-group">
                <div class="nav-group-label">Ringkasan</div>
                <a class="nav-link <?= nav_active('/dashboard') ?>" href="<?= url('dashboard') ?>">
                    <?= icon('dashboard', 18) ?> Dashboard
                </a>
            </div>
            <div class="nav-group">
                <div class="nav-group-label">Informasi</div>
                <a class="nav-link <?= nav_active('/pemasok/pesanan') ?>" href="<?= url('pemasok/pesanan') ?>">
                    <?= icon('clipboard', 18) ?> Pesanan Restok
                    <?php if ($pendingSupplierOrders > 0): ?><span class="nav-badge orange"><?= $pendingSupplierOrders ?></span><?php endif; ?>
                </a>
                <a class="nav-link <?= nav_active('/penerimaan') ?>" href="<?= url('penerimaan') ?>">
                    <?= icon('truck', 18) ?> Faktur Barang Masuk
                </a>
                <a class="nav-link <?= is_route('/pemasok') && !is_route('/pemasok/pesanan') ? 'active' : '' ?>" href="<?= url('pemasok') ?>">
                    <?= icon('store', 18) ?> Pemasok
                </a>
            </div>
        <?php endif; ?>
    </nav>

    <?php if ($user): ?>
        <div class="sidebar-foot">
            <div class="user-card">
                <?= avatar_img($user) ?>
                <div class="user-card-info">
                    <div class="user-card-name"><?= e($user['nama']) ?></div>
                    <div class="user-card-role"><?= e(role_label($user['peran'])) ?> @<?= e($user['username']) ?></div>
                </div>
                <form method="post" action="<?= url('logout') ?>" data-confirm="Keluar dari akun ini?">
                    <?= csrf_field() ?>
                    <button type="submit" class="logout-btn" title="Keluar" aria-label="Keluar">
                        <?= icon('logout', 17) ?>
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</aside>