<?php
$badgeForDays = static function (?int $days): array {
    if ($days === null) {
        return ['muted', 'Tanpa tempo'];
    }
    if ($days < 0) {
        return ['danger', 'Lewat ' . abs($days) . ' hari'];
    }
    if ($days === 0) {
        return ['warning', 'Jatuh tempo hari ini'];
    }
    if ($days <= 30) {
        return ['warning', $days . ' hari lagi'];
    }

    return ['muted', $days . ' hari lagi'];
};
?>
<div class="page-header">
    <div>
        <h1>Utang Dagang Toko</h1>
        <p class="page-subtitle">Daftar utang <strong>Sinar Mart (toko) kepada pemasok</strong>, tanggal jatuh tempo, dan pelunasan faktur pengadaan</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('penerimaan') ?>" class="btn btn-outline"><?= icon('truck', 16) ?> Penerimaan</a>
        <a href="<?= url('pembelian') ?>" class="btn btn-outline"><?= icon('clipboard', 16) ?> Pengadaan PO</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('wallet', 21) ?></div>
            <span class="tag orange">Utang</span>
        </div>
        <div class="stat-label">Total Utang Toko Belum Lunas</div>
        <div class="stat-value smaller"><?= rupiah($summary['total_utang']) ?></div>
        <div class="stat-meta"><?= angka($summary['jumlah_belum']) ?> faktur berjalan ke pemasok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('calendar', 21) ?></div>
            <span class="tag">Tempo</span>
        </div>
        <div class="stat-label">Jatuh Tempo ≤ 30 Hari</div>
        <div class="stat-value"><?= angka($summary['jatuh_tempo_dekat']) ?></div>
        <div class="stat-meta">Perlu dijadwalkan pembayarannya</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon red"><?= icon('warning', 21) ?></div>
            <span class="tag red">Terlambat</span>
        </div>
        <div class="stat-label">Lewat Jatuh Tempo</div>
        <div class="stat-value"><?= angka($summary['lewat_tempo']) ?></div>
        <div class="stat-meta">Segera lunasi ke pemasok</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('check-circle', 21) ?></div>
            <span class="tag">Selesai</span>
        </div>
        <div class="stat-label">Faktur Sudah Lunas</div>
        <div class="stat-value"><?= angka($summary['sudah_lunas']) ?></div>
        <div class="stat-meta">Sesuai filter saat ini</div>
    </div>
</div>

<?php if ($supplierDebts !== []): ?>
    <div class="card mb-20">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Kartu Utang Toko per Pemasok</div>
                <div class="card-subtitle">Akumulasi kewajiban Sinar Mart kepada tiap pemasok</div>
            </div>
            <span class="badge badge-orange"><?= angka(count($supplierDebts)) ?> pemasok</span>
        </div>
        <div class="card-body">
            <div class="grid grid-3">
                <?php foreach ($supplierDebts as $supplier): ?>
                    <div class="mini-stat" style="align-items:flex-start">
                        <div style="flex:1">
                            <div class="strong"><?= e($supplier['nama']) ?></div>
                            <div class="xsmall muted"><?= $supplier['kontak'] ? e($supplier['kontak']) : 'Kontak belum diisi' ?></div>
                            <div class="xsmall muted mt-4">
                                <?= angka($supplier['jumlah']) ?> faktur
                                <?php if ($supplier['tempo'] !== null): ?>
                                    - tempo terdekat <?= e(tanggal_id($supplier['tempo'])) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="strong text-red"><?= rupiah($supplier['total']) ?></div>
                            <div class="xsmall muted">belum lunas</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <form method="get" action="<?= url('utang') ?>" class="toolbar">
        <div class="flex items-center gap-10" style="flex-wrap:wrap">
            <span class="muted small">Tampilkan:</span>
            <select name="status" class="select" aria-label="Status utang" data-auto-submit>
                <option value="belum_lunas" <?= $filter === 'belum_lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                <option value="lunas" <?= $filter === 'lunas' ? 'selected' : '' ?>>Sudah Lunas</option>
                <option value="semua" <?= $filter === 'semua' ? 'selected' : '' ?>>Semua</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm"><?= icon('filter', 15) ?> Terapkan</button>
            <?php if ($filter !== 'belum_lunas'): ?>
                <a href="<?= url('utang') ?>" class="btn btn-ghost btn-sm">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($debts === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('wallet', 24) ?></div>
            <h3>Tidak ada utang dagang</h3>
            <p>Belum ada faktur utang di filter ini</p>
            <a href="<?= url('penerimaan/create') ?>" class="btn btn-primary btn-sm mt-12">Catat Penerimaan</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Faktur</th>
                        <th>Pemasok</th>
                        <th>Tanggal Faktur</th>
                        <th>Jatuh Tempo</th>
                        <th class="num">Nilai Utang</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($debts as $row):
                        $days = $row['sisa_hari'] === null ? null : (int) $row['sisa_hari'];
                        [$tone, $label] = $badgeForDays($days);
                        ?>
                        <tr>
                            <td>
                                <span class="cell-main mono"><?= e($row['no_faktur']) ?></span>
                                <span class="cell-sub"><?= status_badge($row['status_verifikasi']) ?></span>
                            </td>
                            <td><?= e($row['pemasok']) ?></td>
                            <td class="muted"><?= e(tanggal_id($row['tanggal'])) ?></td>
                            <td>
                                <span class="cell-main"><?= $row['jatuh_tempo'] ? e(tanggal_id($row['jatuh_tempo'])) : '—' ?></span>
                                <?php if ($row['status_pelunasan'] === 'belum_lunas' && $row['jatuh_tempo']): ?>
                                    <span class="cell-sub"><span class="badge badge-<?= e($tone) ?>"><?= e($label) ?></span></span>
                                <?php elseif ($row['dibayar_pada']): ?>
                                    <span class="cell-sub">Dibayar <?= e(tanggal_id($row['dibayar_pada'])) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="num strong"><?= rupiah($row['nilai']) ?></td>
                            <td><?= status_badge($row['status_pelunasan']) ?></td>
                            <td class="actions">
                                <div class="table-actions">
                                    <a href="<?= url('penerimaan/' . $row['id']) ?>" class="btn btn-outline btn-xs"><?= icon('eye', 13) ?> Detail</a>
                                    <?php if ($row['status_pelunasan'] === 'belum_lunas'): ?>
                                        <form method="post" action="<?= url('utang/' . $row['id'] . '/bayar') ?>" data-confirm="Tandai utang faktur <?= e($row['no_faktur']) ?> sebagai lunas?">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-primary btn-xs"><?= icon('check', 13) ?> Lunasi</button>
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
    <div><strong>Arah utang:</strong> Sinar Mart (toko) berutang kepada pemasok, bukan sebaliknya. Admin gudang mengelola dan melunasi utang ini. Jatuh tempo tercatat saat admin gudang memilih pembayaran Utang / Tempo di faktur penerimaan; pelunasan disimpan di jejak perubahan.</div>
</div>