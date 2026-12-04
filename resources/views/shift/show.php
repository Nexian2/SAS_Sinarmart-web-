<?php
$signed = static function (mixed $value): string {
    $value = (float) $value;
    $prefix = $value < 0 ? '-' : ($value > 0 ? '+' : '');

    return $prefix . rupiah(abs($value));
};
$isOpen = $shift['waktu_tutup'] === null && (int) $shift['terkunci'] === 0;
$canClose = $isOpen && !$isOwner && (int) $shift['kasir_id'] === (int) ($currentUser['id'] ?? 0);
[$diffTone, $diffLabel] = selisih_state($shift['selisih']);
?>
<div class="page-header">
    <div>
        <h1>Shift <?= (int) $shift['shift_ke'] ?> - #<?= (int) $shift['id'] ?></h1>
        <p class="page-subtitle">
            <?= e($shift['kasir']) ?> - dibuka <?= e(tanggal_id($shift['waktu_buka'], true)) ?>
            <?php if (!$isOpen): ?>
                - ditutup <?= e(tanggal_id($shift['waktu_tutup'], true)) ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('shift') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
        <?= status_badge($isOpen ? 'terbuka' : 'ditutup') ?>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon"><?= icon('wallet', 21) ?></div>
            <span class="tag">Modal</span>
        </div>
        <div class="stat-label">Modal Awal</div>
        <div class="stat-value smaller"><?= rupiah($shift['modal_awal']) ?></div>
        <div class="stat-meta">Uang tunai saat shift dibuka</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon orange"><?= icon('receipt', 21) ?></div>
            <span class="tag orange">Penjualan</span>
        </div>
        <div class="stat-label">Total Penjualan Lunas</div>
        <div class="stat-value smaller"><?= rupiah($shift['total_penjualan']) ?></div>
        <div class="stat-meta"><?= angka($shift['jumlah_transaksi']) ?> transaksi lunas</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon green"><?= icon('banknote', 21) ?></div>
            <span class="tag">Tunai</span>
        </div>
        <div class="stat-label">Uang Seharusnya</div>
        <div class="stat-value smaller"><?= rupiah($shift['uang_seharusnya']) ?></div>
        <div class="stat-meta">Modal awal + penjualan tunai − pengeluaran</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">
            <div class="stat-icon blue"><?= icon($isOpen ? 'clock' : 'lock', 21) ?></div>
            <span class="tag"><?= $isOpen ? 'Berjalan' : 'Rekonsiliasi' ?></span>
        </div>
        <div class="stat-label">Selisih Kas</div>
        <div class="stat-value smaller <?= (float) ($shift['selisih'] ?? 0) < 0 ? 'text-red' : '' ?>">
            <?= $shift['selisih'] === null ? '—' : $signed($shift['selisih']) ?>
        </div>
        <div class="stat-meta"><?= $shift['selisih'] === null ? 'Dihitung saat shift ditutup' : 'Uang fisik − uang seharusnya' ?></div>
    </div>
</div>

<div class="grid grid-main-side">
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Transaksi di Shift Ini</div>
                <div class="card-subtitle">Termasuk transaksi yang ditandai duplikat</div>
            </div>
            <span class="badge badge-muted"><?= angka(count($transactions)) ?> transaksi</span>
        </div>

        <?php if ($transactions === []): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= icon('receipt', 24) ?></div>
                <h3>Belum ada transaksi</h3>
                <p>Shift ini belum mencatat penjualan</p>
                <?php if ($isOpen): ?>
                    <a href="<?= url('kasir') ?>" class="btn btn-primary btn-sm mt-12">Mulai Transaksi</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Waktu</th>
                            <th class="num">Item</th>
                            <th>Metode</th>
                            <th class="num">Total</th>
                            <th>Status</th>
                            <th class="actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $row): ?>
                            <tr>
                                <td class="cell-main mono"><?= e($row['no_transaksi']) ?></td>
                                <td class="muted"><?= e(tanggal_id($row['waktu'], true)) ?></td>
                                <td class="num"><?= angka($row['qty']) ?></td>
                                <td><?= status_badge($row['metode_bayar']) ?></td>
                                <td class="num strong"><?= rupiah($row['total']) ?></td>
                                <td><?= status_badge($row['status']) ?></td>
                                <td class="actions">
                                    <div class="table-actions">
                                        <a href="<?= url('transaksi/' . $row['id']) ?>" class="btn btn-outline btn-xs"><?= icon('eye', 13) ?> Detail</a>
                                        <a href="<?= url('kasir/struk/' . $row['id']) ?>" class="btn btn-ghost btn-xs" title="Cetak struk"><?= icon('printer', 13) ?></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <div class="card mb-20">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Rekonsiliasi Kas</div>
                    <div class="card-subtitle">Ringkasan uang laci shift ini</div>
                </div>
            </div>
            <div class="card-body">
                <div class="summary-line">
                    <span>Modal awal</span>
                    <span class="value"><?= rupiah($shift['modal_awal']) ?></span>
                </div>
                <div class="summary-line">
                    <span>Penjualan tunai</span>
                    <span class="value"><?= rupiah($shift['tunai']) ?></span>
                </div>
                <div class="summary-line">
                    <span>Penjualan QRIS</span>
                    <span class="value"><?= rupiah($shift['qris']) ?></span>
                </div>
                <div class="summary-line">
                    <span>Penjualan transfer</span>
                    <span class="value"><?= rupiah($shift['transfer']) ?></span>
                </div>
                <div class="summary-line">
                    <span>Pengeluaran kas laci</span>
                    <span class="value text-red">- <?= rupiah($shift['pengeluaran']) ?></span>
                </div>
                <div class="divider"></div>
                <div class="summary-line">
                    <span class="strong">Uang seharusnya</span>
                    <span class="value strong text-red"><?= rupiah($shift['uang_seharusnya']) ?></span>
                </div>
                <div class="summary-line">
                    <span>Uang fisik</span>
                    <span class="value"><?= $shift['uang_fisik'] === null ? 'Belum dihitung' : rupiah($shift['uang_fisik']) ?></span>
                </div>
                <div class="summary-line">
                    <span class="strong">Selisih</span>
                    <span class="value">
                        <?php if ($shift['selisih'] === null): ?>
                            <span class="badge badge-muted"><?= e($diffLabel) ?></span>
                        <?php else: ?>
                            <span class="badge badge-<?= e($diffTone) ?>"><?= e($diffLabel) ?> - <?= $signed($shift['selisih']) ?></span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>

        <?php if ($canClose): ?>
            <div class="card" style="border-color:var(--orange-soft-2)">
                <div class="card-header with-border">
                    <div>
                        <div class="card-title">Tutup Shift</div>
                        <div class="card-subtitle">Hitung uang fisik sebelum menutup</div>
                    </div>
                    <?= icon('lock', 20) ?>
                </div>
                <form method="post" action="<?= url('shift/' . $shift['id'] . '/tutup') ?>" data-confirm="Tutup shift ini? Setelah ditutup, shift terkunci dan tidak bisa dibuka lagi">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <div class="form-group">
                            <label class="form-label" for="pengeluaran">Pengeluaran Kas Laci (Rp)</label>
                            <div class="input-group">
                                <span class="input-prefix">Rp</span>
                                <input type="number" id="pengeluaran" name="pengeluaran" class="input" min="0" step="1" value="<?= (int) $shift['pengeluaran'] ?>">
                            </div>
                            <div class="form-hint">Uang laci untuk kebutuhan toko dengan izin Pemilik</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="pengeluaran_catatan">Keterangan Pengeluaran</label>
                            <input type="text" id="pengeluaran_catatan" name="pengeluaran_catatan" class="input" maxlength="255" value="<?= e($shift['pengeluaran_catatan'] ?? '') ?>" placeholder="Contoh: beli plastik & air minum">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="uang_fisik">Uang Fisik di Laci (Rp) <span class="req">*</span></label>
                            <div class="input-group">
                                <span class="input-prefix">Rp</span>
                                <input type="number" id="uang_fisik" name="uang_fisik" class="input" min="0" step="1" value="<?= (int) $shift['uang_seharusnya'] ?>" required>
                            </div>
                            <div class="form-hint">Modal awal + tunai − pengeluaran = uang seharusnya</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="catatan">Catatan Klarifikasi</label>
                            <textarea id="catatan" name="catatan" class="textarea" rows="3" maxlength="255" placeholder="Isi bila ada selisih kas, contoh: uang kembalian kurang"></textarea>
                        </div>
                    </div>
                    <div class="form-actions" style="padding:0 21px 16px">
                        <button type="submit" class="btn btn-danger btn-block"><?= icon('lock', 16) ?> Tutup Shift</button>
                    </div>
                </form>
            </div>
        <?php elseif ($isOpen): ?>
            <div class="callout">
                <?= icon('info', 18) ?>
                <div>
                    Shift masih berjalan
                    <?= $isOwner ? 'Hanya kasir yang membuka shift ini yang bisa menutup rekonsiliasi kas' : 'Shift ini hanya bisa ditutup oleh kasir yang membukanya' ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($shift['catatan_klarifikasi'])): ?>
    <div class="card mt-20">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Catatan Klarifikasi</div>
                <div class="card-subtitle">Disimpan saat atau setelah shift ditutup</div>
            </div>
            <?= icon('clipboard', 20) ?>
        </div>
        <div class="card-body">
            <p style="white-space:pre-line;margin:0"><?= e($shift['catatan_klarifikasi']) ?></p>
        </div>
    </div>
<?php endif; ?>