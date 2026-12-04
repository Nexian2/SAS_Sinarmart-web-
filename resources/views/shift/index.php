<?php
$signed = static function (mixed $value): string {
    $value = (float) $value;
    $prefix = $value < 0 ? '-' : ($value > 0 ? '+' : '');

    return $prefix . rupiah(abs($value));
};
$selfOpen = $openShift !== null && (int) $openShift['kasir_id'] === (int) ($currentUser['id'] ?? 0);
?>
<div class="page-header">
    <div>
        <h1><?= $isOwner ? 'Shift Kasir' : 'Shift Saya' ?></h1>
        <p class="page-subtitle">
            <?= $isOwner
                ? 'Pantau semua shift kasir, modal awal, penjualan tunai, dan selisih kas saat shift ditutup'
                : 'Buka shift dulu sebelum melayani transaksi. Saat tutup shift, hitung uang fisik di laci kas' ?>
        </p>
    </div>
    <div class="page-actions">
        <?php if (!$isOwner && $openShift === null): ?>
            <a href="#buka-shift" class="btn btn-primary"><?= icon('unlock', 16) ?> Buka Shift</a>
        <?php endif; ?>
        <?php if (!$isOwner && $openShift !== null): ?>
            <a href="<?= url('kasir') ?>" class="btn btn-primary"><?= icon('cart', 16) ?> Mulai Transaksi</a>
        <?php endif; ?>
        <?php if ($isOwner): ?>
            <a href="<?= url('laporan') ?>" class="btn btn-outline"><?= icon('chart', 16) ?> Laporan</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!$isOwner && $openShift === null): ?>
    <div class="card mb-20" id="buka-shift" style="border-color:var(--orange-soft-2)">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Buka Shift Baru</div>
                <div class="card-subtitle">Modal awal adalah uang tunai yang dimasukkan ke laci kas</div>
            </div>
            <span class="badge badge-warning"><?= icon('lock', 12) ?> Belum ada shift terbuka</span>
        </div>
        <form method="post" action="<?= url('shift/buka') ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="shift_ke">Pilihan Shift <span class="req">*</span></label>
                        <select id="shift_ke" name="shift_ke" class="select" required>
                            <option value="1">Shift 1 (Pagi)</option>
                            <option value="2">Shift 2 (Siang/Sore)</option>
                        </select>
                        <div class="form-hint">Operasional toko dibagi jadi Shift 1 dan Shift 2</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="modal_awal">Modal Awal (Rp) <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-prefix">Rp</span>
                            <input type="number" id="modal_awal" name="modal_awal" class="input" value="200000" min="0" step="1000" required autofocus>
                        </div>
                        <div class="form-hint">Hitung uang kecil di laci sebelum toko buka</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kasir</label>
                        <input type="text" class="input" value="<?= e($currentUser['nama'] ?? '') ?>" readonly>
                        <div class="form-hint">Satu kasir hanya boleh memiliki satu shift terbuka</div>
                    </div>
                </div>
            </div>
            <div class="form-actions" style="padding:16px 21px">
                <button type="submit" class="btn btn-primary"><?= icon('unlock', 16) ?> Buka Shift Sekarang</button>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php if (!$isOwner && $openShift !== null): ?>
    <div class="card mb-20" style="border-color:var(--orange-soft-2)">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Shift <?= (int) $openShift['shift_ke'] ?> - #<?= (int) $openShift['id'] ?> Sedang Berjalan</div>
                <div class="card-subtitle">Dibuka <?= e(tanggal_id($openShift['waktu_buka'], true)) ?> oleh <?= e($openShift['kasir']) ?></div>
            </div>
            <?= status_badge('terbuka') ?>
        </div>
        <div class="card-body">
            <div class="grid grid-4 mb-20">
                <div class="mini-stat">
                    <span class="muted small">Modal Awal</span>
                    <strong><?= rupiah($openShift['modal_awal']) ?></strong>
                </div>
                <div class="mini-stat">
                    <span class="muted small">Penjualan Tunai</span>
                    <strong><?= rupiah($openShift['tunai']) ?></strong>
                </div>
                <div class="mini-stat">
                    <span class="muted small">Pengeluaran Kas Laci</span>
                    <strong class="text-red">- <?= rupiah($openShift['pengeluaran']) ?></strong>
                </div>
                <div class="mini-stat">
                    <span class="muted small">Uang Seharusnya di Laci</span>
                    <strong class="text-red"><?= rupiah($openShift['uang_seharusnya']) ?></strong>
                </div>
            </div>

            <div class="table-wrap mb-20">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Transaksi</th>
                            <th class="num">Tunai</th>
                            <th class="num">QRIS</th>
                            <th class="num">Transfer</th>
                            <th class="num">Total Penjualan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= angka($openShift['jumlah_transaksi']) ?> transaksi</td>
                            <td class="num"><?= rupiah($openShift['tunai']) ?></td>
                            <td class="num"><?= rupiah($openShift['qris']) ?></td>
                            <td class="num"><?= rupiah($openShift['transfer']) ?></td>
                            <td class="num strong"><?= rupiah($openShift['total_penjualan']) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <?php if ($selfOpen): ?>
                <form method="post" action="<?= url('shift/' . $openShift['id'] . '/tutup') ?>" data-confirm="Tutup shift ini? Setelah ditutup, shift terkunci dan tidak bisa dibuka lagi">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="pengeluaran">Pengeluaran Kas Laci (Rp)</label>
                            <div class="input-group">
                                <span class="input-prefix">Rp</span>
                                <input type="number" id="pengeluaran" name="pengeluaran" class="input" min="0" step="1" value="<?= (int) $openShift['pengeluaran'] ?>">
                            </div>
                            <div class="form-hint">Uang laci yang dipakai untuk kebutuhan toko (dengan izin Pemilik)</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="pengeluaran_catatan">Keterangan Pengeluaran</label>
                            <input type="text" id="pengeluaran_catatan" name="pengeluaran_catatan" class="input" maxlength="255" value="<?= e($openShift['pengeluaran_catatan'] ?? '') ?>" placeholder="Contoh: beli plastik & air minum">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="uang_fisik">Uang Fisik di Laci (Rp) <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-prefix">Rp</span>
                                <input type="number" id="uang_fisik" name="uang_fisik" class="input" min="0" step="1" value="<?= (int) $openShift['uang_seharusnya'] ?>" required>
                            </div>
                            <div class="form-hint">Hitung seluruh uang tunai di laci, termasuk modal awal</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="catatan">Catatan Tutup Shift</label>
                            <input type="text" id="catatan" name="catatan" class="input" maxlength="255" placeholder="Opsional, contoh: selisih karena uang kembalian">
                            <div class="form-hint">Selisih = uang fisik − (modal + tunai − pengeluaran)</div>
                        </div>
                    </div>
                    <div class="form-actions" style="padding-top:0">
                        <button type="submit" class="btn btn-danger"><?= icon('lock', 16) ?> Tutup Shift</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('clock', 21) ?></div>
            <span class="tag">Total</span>
        </div>
        <div class="stat-label">Shift Tercatat</div>
        <div class="stat-value"><?= angka($summary['total_shift']) ?></div>
        <div class="stat-meta"><?= $isOwner ? 'Semua kasir' : 'Shift saya' ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('unlock', 21) ?></div>
            <span class="tag orange">Aktif</span>
        </div>
        <div class="stat-label">Shift Terbuka</div>
        <div class="stat-value"><?= angka($summary['terbuka']) ?></div>
        <div class="stat-meta">Masih menerima transaksi</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('lock', 21) ?></div>
            <span class="tag">Selesai</span>
        </div>
        <div class="stat-label">Shift Ditutup</div>
        <div class="stat-value"><?= angka($summary['ditutup']) ?></div>
        <div class="stat-meta">Terkunci dan tidak bisa diubah</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon('wallet', 21) ?></div>
            <span class="tag">Kas</span>
        </div>
        <div class="stat-label">Akumulasi Selisih</div>
        <div class="stat-value smaller <?= (float) $summary['total_selisih'] < 0 ? 'text-red' : '' ?>"><?= $signed($summary['total_selisih']) ?></div>
        <div class="stat-meta">Dari shift yang sudah ditutup</div>
    </div>
</div>

<div class="card">
    <div class="card-header with-border">
        <div>
            <div class="card-title">Daftar Shift</div>
            <div class="card-subtitle">Riwayat buka-tutup kasir, diurutkan dari yang terbaru</div>
        </div>
        <span class="badge badge-muted"><?= angka(count($shifts)) ?> baris</span>
    </div>

    <?php if ($shifts === []): ?>
        <div class="empty-state">
            <div class="empty-icon"><?= icon('clock', 24) ?></div>
            <h3>Belum ada shift</h3>
            <p><?= $isOwner ? 'Kasir belum pernah membuka shift' : 'Buka shift dulu sebelum mulai melayani transaksi' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Shift</th>
                        <?php if ($isOwner): ?><th>Kasir</th><?php endif; ?>
                        <th>Waktu</th>
                        <th class="num">Transaksi</th>
                        <th class="num">Modal</th>
                        <th class="num">Pengeluaran</th>
                        <th class="num">Seharusnya / Fisik</th>
                        <th>Selisih</th>
                        <th>Status</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($shifts as $row):
                        [$diffTone, $diffLabel] = selisih_state($row['selisih']);
                        $status = $row['waktu_tutup'] === null ? 'terbuka' : 'ditutup';
                        ?>
                        <tr>
                            <td class="mono strong">
                                Shift <?= (int) $row['shift_ke'] ?>
                                <span class="cell-sub">#<?= (int) $row['id'] ?></span>
                            </td>
                            <?php if ($isOwner): ?><td><?= e($row['kasir']) ?></td><?php endif; ?>
                            <td>
                                <span class="cell-main"><?= e(tanggal_id($row['waktu_buka'], true)) ?></span>
                                <span class="cell-sub">Tutup: <?= $row['waktu_tutup'] ? e(tanggal_id($row['waktu_tutup'], true)) : 'belum ditutup' ?></span>
                            </td>
                            <td class="num"><?= angka($row['jumlah_transaksi']) ?></td>
                            <td class="num"><?= rupiah($row['modal_awal']) ?></td>
                            <td class="num text-red"><?= (float) $row['pengeluaran'] > 0 ? '- ' . rupiah($row['pengeluaran']) : '—' ?></td>
                            <td class="num">
                                <span class="cell-main"><?= rupiah($row['uang_seharusnya']) ?></span>
                                <span class="cell-sub">Fisik: <?= $row['uang_fisik'] === null ? '—' : rupiah($row['uang_fisik']) ?></span>
                            </td>
                            <td>
                                <?php if ($row['selisih'] === null): ?>
                                    <span class="muted">—</span>
                                <?php else: ?>
                                    <span class="badge badge-<?= e($diffTone) ?>"><?= e($diffLabel) ?> - <?= $signed($row['selisih']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= status_badge($status) ?></td>
                            <td class="actions">
                                <a href="<?= url('shift/' . $row['id']) ?>" class="btn btn-outline btn-xs"><?= icon('eye', 13) ?> Detail</a>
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
    <div>Setiap kasir hanya bisa punya satu shift terbuka. Shift yang ditutup langsung terkunci; koreksi kas dicatat di catatan klarifikasi dan jejak perubahan</div>
</div>