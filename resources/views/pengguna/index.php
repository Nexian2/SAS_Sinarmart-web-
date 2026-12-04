<?php
$rolePill = ['pemilik' => 'owner', 'admin_gudang' => 'admin', 'kasir' => 'cashier', 'pemasok' => 'supplier'];
?>
<div class="page-header">
    <div>
        <h1>Kelola Pengguna</h1>
        <p class="page-subtitle">Kelola akun pemilik, admin gudang, kasir, dan pemasok. Akun tidak dihapus permanen, hanya dinonaktifkan agar jejak perubahan tetap utuh</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('pengguna/create') ?>" class="btn btn-primary"><?= icon('plus', 16) ?> Tambah Pengguna</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('shield', 21) ?></div>
            <span class="tag">Owner</span>
        </div>
        <div class="stat-label">Pemilik</div>
        <div class="stat-value"><?= angka($roleCounts['pemilik'] ?? 0) ?></div>
        <div class="stat-meta">Akses penuh dan persetujuan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('package', 21) ?></div>
            <span class="tag orange">Gudang</span>
        </div>
        <div class="stat-label">Admin Gudang</div>
        <div class="stat-value"><?= angka($roleCounts['admin_gudang'] ?? 0) ?></div>
        <div class="stat-meta">Inventori dan penerimaan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('cart', 21) ?></div>
            <span class="tag">Kasir</span>
        </div>
        <div class="stat-label">Kasir</div>
        <div class="stat-value"><?= angka($roleCounts['kasir'] ?? 0) ?></div>
        <div class="stat-meta">POS, retur, dan shift</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('truck', 21) ?></div>
            <span class="tag">Pemasok</span>
        </div>
        <div class="stat-label">Pemasok</div>
        <div class="stat-value"><?= angka($roleCounts['pemasok'] ?? 0) ?></div>
        <div class="stat-meta">Faktur dan data pemasok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon muted"><?= icon('power', 21) ?></div>
            <span class="tag">Nonaktif</span>
        </div>
        <div class="stat-label">Akun Nonaktif</div>
        <div class="stat-value"><?= angka($roleCounts['nonaktif'] ?? 0) ?></div>
        <div class="stat-meta">Tidak bisa login, data tetap tersimpan</div>
    </div>
</div>

<div class="card">
    <div class="card-header with-border">
        <div>
            <div class="card-title">Daftar Akun</div>
            <div class="card-subtitle">Diurutkan berdasarkan peran lalu nama</div>
        </div>
        <span class="badge badge-muted"><?= angka(count($users)) ?> akun</span>
    </div>

    <?php if ($users === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('users', 24) ?></div>
            <h3>Belum ada pengguna</h3>
            <p>Tambahkan akun pemilik, admin gudang, atau kasir</p>
            <a href="<?= url('pengguna/create') ?>" class="btn btn-primary btn-sm mt-12">Tambah Pengguna</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th class="num">Shift</th>
                        <th>Shift Terakhir</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $row):
                        $isSelf = (int) $row['id'] === (int) ($currentUser['id'] ?? 0);
                        $isActive = (int) $row['aktif'] === 1;
                        ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <?= avatar_img($row, true) ?>
                                    <div>
                                        <span class="cell-main"><?= e($row['nama']) ?><?= $isSelf ? ' <span class="tag">Saya</span>' : '' ?></span>
                                        <span class="cell-sub mono">@<?= e($row['username']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="role-pill <?= e($rolePill[$row['peran']] ?? 'cashier') ?>"><?= e(role_label($row['peran'])) ?></span>
                            </td>
                            <td><?= status_badge($isActive ? 'aktif' : 'nonaktif') ?></td>
                            <td class="num">
                                <strong><?= angka($row['jumlah_shift']) ?></strong>
                                <span class="cell-sub">shift</span>
                            </td>
                            <td class="muted">
                                <?= $row['shift_terakhir'] ? e(tanggal_id($row['shift_terakhir'], true)) : 'Belum pernah' ?>
                            </td>
                            <td class="actions">
                                <div class="table-actions">
                                    <a href="<?= url('pengguna/' . $row['id'] . '/edit') ?>" class="btn btn-outline btn-xs"><?= icon('edit', 13) ?> Ubah</a>
                                    <?php if ($isActive && !$isSelf): ?>
                                        <form method="post" action="<?= url('pengguna/' . $row['id'] . '/nonaktifkan') ?>" data-confirm="Nonaktifkan akun <?= e($row['nama']) ?>? Akun tidak bisa login lagi sampai diaktifkan kembali">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-ghost btn-xs text-red" title="Nonaktifkan akun"><?= icon('power', 13) ?></button>
                                        </form>
                                    <?php elseif ($isSelf): ?>
                                        <span class="xsmall muted">Akun aktif</span>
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
    <?= icon('shield', 18) ?>
    <div>Perubahan peran, status, dan reset password dicatat di jejak perubahan. Akun yang dinonaktifkan tetap muncul di riwayat transaksi dan shift</div>
</div>