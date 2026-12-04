<?php
$toneFor = static function (string $action): string {
    $action = strtoupper($action);
    if (str_contains($action, 'TOLAK') || str_contains($action, 'NONAKTIF') || str_contains($action, 'DUPLIKAT')) {
        return 'red';
    }
    if (str_contains($action, 'SETUJUI') || str_contains($action, 'TAMBAH') || str_contains($action, 'VERIFIKASI') || str_contains($action, 'BUKA')) {
        return 'green';
    }

    return '';
};
$actionMax = 0;
foreach ($actionCounts as $row) {
    $actionMax = max($actionMax, (int) $row['jumlah']);
}
$firstPage = max(1, $page - 2);
$lastPage = min($totalPages, $page + 2);
$hasFilter = $filters['tabel'] !== 'semua' || $filters['pengguna'] !== '' || $filters['q'] !== '';
$tableLabels = [
    'barang'            => 'Barang',
    'pengguna'          => 'Pengguna',
    'penerimaan'        => 'Penerimaan',
    'retur'             => 'Retur',
    'shift'             => 'Shift',
    'transaksi'         => 'Transaksi',
    'detail_transaksi'  => 'Detail Transaksi',
];
?>
<div class="page-header">
    <div>
        <h1>Jejak Perubahan</h1>
        <p class="page-subtitle">Riwayat perubahan penting: harga, stok, verifikasi, retur, shift, akun, dan penandaan transaksi duplikat</p>
    </div>
    <div class="page-actions">
        <span class="badge badge-muted"><?= icon('history', 13) ?> <?= angka($totalRows) ?> catatan</span>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('history', 21) ?></div>
            <span class="tag">Log</span>
        </div>
        <div class="stat-label">Total Catatan</div>
        <div class="stat-value"><?= angka($totalRows) ?></div>
        <div class="stat-meta">Sesuai filter aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('database', 21) ?></div>
            <span class="tag orange">Entitas</span>
        </div>
        <div class="stat-label">Jenis Tabel</div>
        <div class="stat-value"><?= angka(count($tables)) ?></div>
        <div class="stat-meta">Sumber perubahan tercatat</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('users', 21) ?></div>
            <span class="tag">Aktor</span>
        </div>
        <div class="stat-label">Pengguna Tercatat</div>
        <div class="stat-value"><?= angka(count($users)) ?></div>
        <div class="stat-meta">Pelaku perubahan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('shield', 21) ?></div>
            <span class="tag">Jejak</span>
        </div>
        <div class="stat-label">Aksi Terbanyak</div>
        <div class="stat-value smaller mono"><?= $actionCounts === [] ? '—' : e(str_replace('_', ' ', $actionCounts[0]['aksi'])) ?></div>
        <div class="stat-meta"><?= $actionCounts === [] ? 'Belum ada catatan' : angka($actionCounts[0]['jumlah']) . ' kejadian' ?></div>
    </div>
</div>

<div class="card">
    <form method="get" action="<?= url('jejak') ?>" class="toolbar">
        <div class="search-box">
            <?= icon('search', 17) ?>
            <input type="search" name="q" class="input" value="<?= e($filters['q']) ?>" placeholder="Cari aksi, alasan, atau nilai perubahan…" aria-label="Cari jejak perubahan">
        </div>
        <div class="filter-group">
            <select name="tabel" class="select" aria-label="Filter tabel" data-auto-submit>
                <option value="semua" <?= $filters['tabel'] === 'semua' ? 'selected' : '' ?>>Semua tabel</option>
                <?php foreach ($tables as $table): ?>
                    <option value="<?= e($table) ?>" <?= $filters['tabel'] === $table ? 'selected' : '' ?>><?= e($tableLabels[$table] ?? ucfirst(str_replace('_', ' ', $table))) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="pengguna" class="select" aria-label="Filter pengguna" data-auto-submit>
                <option value="">Semua pengguna</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= (int) $user['id'] ?>" <?= $filters['pengguna'] === (string) $user['id'] ? 'selected' : '' ?>><?= e($user['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('filter', 15) ?> Terapkan</button>
            <?php if ($hasFilter): ?>
                <a href="<?= url('jejak') ?>" class="btn btn-ghost btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($entries === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('history', 24) ?></div>
            <h3>Tidak ada catatan</h3>
            <p><?= $hasFilter ? 'Tidak ada jejak yang cocok dengan filter' : 'Belum ada perubahan yang tercatat' ?></p>
        </div>
    <?php else: ?>
        <div class="card-body">
            <div class="timeline">
                <?php foreach ($entries as $entry): ?>
                    <div class="timeline-item <?= e($toneFor((string) $entry['aksi'])) ?>">
                        <span class="timeline-dot"></span>
                        <div class="timeline-head">
                            <span class="mono"><?= e($entry['aksi']) ?></span>
                            <span class="tag"><?= e($tableLabels[$entry['tabel']] ?? ucfirst(str_replace('_', ' ', (string) $entry['tabel']))) ?></span>
                            <span class="role-pill <?= $entry['peran'] === 'pemilik' ? 'owner' : ($entry['peran'] === 'admin_gudang' ? 'admin' : 'cashier') ?>"><?= e(role_label($entry['peran'])) ?></span>
                        </div>
                        <div class="timeline-time">
                            <?= e(tanggal_id($entry['waktu'], true)) ?> - <?= e($entry['pengguna']) ?> - log #<?= (int) $entry['id'] ?>
                        </div>
                        <div class="timeline-body">
                            <?php if (!empty($entry['nilai_lama']) || !empty($entry['nilai_baru'])): ?>
                                <div style="white-space:pre-line">
                                    <?php if (!empty($entry['nilai_lama'])): ?>
                                        <span class="muted">Dari:</span> <?= e(audit_value_label($entry['nilai_lama'])) ?><br>
                                    <?php endif; ?>
                                    <?php if (!empty($entry['nilai_baru'])): ?>
                                        <span class="muted">Menjadi:</span> <?= e(audit_value_label($entry['nilai_baru'])) ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($entry['alasan'])): ?>
                                <div class="mt-4"><?= icon('info', 13) ?> <?= e($entry['alasan']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pagination">
            <span>Menampilkan <?= count($entries) ?> dari <?= angka($totalRows) ?> catatan - halaman <?= $page ?>/<?= $totalPages ?></span>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a href="<?= url('jejak' . query_string(['halaman' => $page - 1])) ?>" aria-label="Halaman sebelumnya">‹</a>
                <?php endif; ?>
                <?php for ($i = $firstPage; $i <= $lastPage; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= url('jejak' . query_string(['halaman' => $i])) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= url('jejak' . query_string(['halaman' => $page + 1])) ?>" aria-label="Halaman berikutnya">›</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="grid grid-main-side mt-20">
    <div class="callout">
        <?= icon('lock', 18) ?>
        <div>Jejak perubahan adalah catatan riwayat. Log tidak bisa dihapus; setiap koreksi data akan menghasilkan catatan baru beserta alasannya</div>
    </div>
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Aksi Terbanyak</div>
                <div class="card-subtitle">Enam aksi yang paling sering tercatat</div>
            </div>
        </div>
        <div class="card-body">
            <?php if ($actionCounts === []): ?>
                <p class="muted small" style="margin:0">Belum ada data</p>
            <?php else: ?>
                <div class="rank-list">
                    <?php foreach ($actionCounts as $index => $row):
                        $width = $actionMax > 0 ? max(4, round(((int) $row['jumlah'] / $actionMax) * 100)) : 4;
                        ?>
                        <div class="rank-item">
                            <span class="rank-number"><?= $index + 1 ?></span>
                            <div class="rank-body">
                                <div class="rank-top">
                                    <span class="name mono xsmall"><?= e($row['aksi']) ?></span>
                                    <span><?= angka($row['jumlah']) ?></span>
                                </div>
                                <div class="rank-bar"><span style="width: <?= $width ?>%"></span></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>