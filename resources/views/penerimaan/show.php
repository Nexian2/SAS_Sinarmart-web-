<?php
$totalValue = 0.0;
foreach ($items as $row) {
    $totalValue += (float) $row['harga_beli'] * (int) $row['jumlah_faktur'];
}
$currentUser = $currentUser ?? auth_user();
$role = $currentUser['peran'] ?? null;
$canManage = in_array($role, ['pemilik', 'admin_gudang'], true);
$canVerify = $role === 'pemilik' && $receipt['status_verifikasi'] === 'menunggu';
?>
<div class="page-header">
    <div>
        <h1>Detail Penerimaan</h1>
        <p class="page-subtitle">
            Faktur <span class="mono strong"><?= e($receipt['no_faktur']) ?></span> dari <?= e($receipt['pemasok']) ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('penerimaan') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
        <?php if ($canManage && $receipt['status_verifikasi'] === 'disetujui'): ?>
            <a href="<?= url('barang') ?>" class="btn btn-outline"><?= icon('package', 16) ?> Data Barang</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($receipt['status_verifikasi'] === 'menunggu'): ?>
    <div class="alert-banner">
        <span class="icon"><?= icon('clock', 20) ?></span>
        <div class="body">
            <strong>Menunggu verifikasi pemilik</strong>
            <p>Stok belum bertambah. Jumlah baik akan ditambahkan ke stok setelah pemilik menyetujui faktur ini</p>
        </div>
        <span class="badge badge-warning">Menunggu</span>
    </div>
<?php elseif ($receipt['status_verifikasi'] === 'disetujui'): ?>
    <div class="alert-banner" style="background:var(--green-soft);border-color:#ccefdb">
        <span class="icon" style="color:var(--green)"><?= icon('check-circle', 20) ?></span>
        <div class="body">
            <strong style="color:#116c38">Penerimaan telah disetujui</strong>
            <p style="color:#2f7a51">Stok bertambah <?= angka($totalBaik) ?> unit baik. Verifikasi oleh <?= e($receipt['verifikator'] ?? '-') ?></p>
        </div>
        <span class="badge badge-success">Disetujui</span>
    </div>
<?php else: ?>
    <div class="alert-banner red">
        <span class="icon"><?= icon('x-circle', 20) ?></span>
        <div class="body">
            <strong>Penerimaan ditolak</strong>
            <p>Stok tidak berubah. Hubungi pemilik atau perbaiki data melalui faktur baru</p>
        </div>
        <span class="badge badge-danger">Ditolak</span>
    </div>
<?php endif; ?>

<div class="grid grid-main-side">
    <div>
        <div class="card mb-20">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Rincian Barang</div>
                    <div class="card-subtitle"><?= count($items) ?> baris barang di faktur ini</div>
                </div>
                <span class="tag mono"><?= e($receipt['no_faktur']) ?></span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="num">Faktur</th>
                            <th class="num">Baik</th>
                            <th class="num">Rusak</th>
                            <th class="num">Nilai Faktur</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $row): ?>
                            <tr>
                                <td>
                                    <span class="cell-main"><?= e($row['nama']) ?></span>
                                    <span class="cell-sub mono"><?= e($row['kode_barang']) ?> - <?= e($row['satuan']) ?> - <?= rupiah($row['harga_beli']) ?>/unit</span>
                                </td>
                                <td class="num strong"><?= angka($row['jumlah_faktur']) ?></td>
                                <td class="num text-green strong">+<?= angka($row['jumlah_baik']) ?></td>
                                <td class="num <?= (int) $row['jumlah_rusak'] > 0 ? 'text-danger strong' : 'muted' ?>">
                                    <?= angka($row['jumlah_rusak']) ?>
                                    <?php if ((int) $row['jumlah_rusak'] > 0): ?>
                                        <span class="cell-sub">
                                            <?php if ($receipt['status_verifikasi'] === 'menunggu'): ?>
                                                <span class="badge badge-warning">Menunggu Verifikasi Pemilik</span>
                                            <?php else: ?>
                                                <?= status_badge($row['status_klaim']) ?>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="num"><?= rupiah((float) $row['harga_beli'] * (int) $row['jumlah_faktur']) ?></td>
                                <td class="muted"><?= $row['catatan'] ? e($row['catatan']) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="receipt-summary" style="padding:0 21px">
                <div class="box"><span>Total Faktur</span><strong><?= angka($totalFaktur) ?></strong></div>
                <div class="box"><span>Barang Baik</span><strong class="text-green"><?= angka($totalBaik) ?></strong></div>
                <div class="box"><span>Barang Rusak</span><strong class="<?= $totalRusak > 0 ? 'text-danger' : '' ?>"><?= angka($totalRusak) ?></strong></div>
                <div class="box"><span>Nilai Faktur</span><strong><?= rupiah($totalValue) ?></strong></div>
            </div>
            <?php if ($totalLoss > 0): ?>
                <div style="padding:0 21px 21px">
                    <div class="callout red">
                        <?= icon('warning', 18) ?>
                        <div>
                            Kerugian barang rusak: <strong><?= rupiah($totalLoss) ?></strong>
                            Barang rusak tidak menambah stok jual
                            <?php if ($canManage && $receipt['status_verifikasi'] === 'disetujui'): ?>
                                <a class="strong" href="<?= url('retur-pemasok') ?>">Lihat daftar retur pemasok</a>
                            <?php else: ?>
                                Barang rusak akan masuk daftar retur pemasok setelah pemilik menyetujui faktur
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Informasi Faktur</div>
                    <div class="card-subtitle">Data administratif penerimaan</div>
                </div>
            </div>
            <div class="card-body">
                <div class="detail-list">
                    <div class="detail-item">
                        <div class="dt">Nomor Faktur</div>
                        <div class="dd mono"><?= e($receipt['no_faktur']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Tanggal Penerimaan</div>
                        <div class="dd"><?= e(tanggal_id($receipt['tanggal'], true)) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Pemasok</div>
                        <div class="dd"><?= e($receipt['pemasok']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Kontak Pemasok</div>
                        <div class="dd"><?= $receipt['kontak'] ? e($receipt['kontak']) : '—' ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Status Pembayaran</div>
                        <div class="dd"><?= status_badge($receipt['status_bayar']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Pelunasan</div>
                        <div class="dd">
                            <?= status_badge($receipt['status_pelunasan']) ?>
                            <?php if (!empty($receipt['dibayar_pada'])): ?>
                                <span class="cell-sub">Dibayar <?= e(tanggal_id($receipt['dibayar_pada'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Nomor PO</div>
                        <div class="dd">
                            <?php if (!empty($receipt['po_id'])): ?>
                                <?php if ($canManage): ?>
                                    <a class="strong mono" href="<?= url('pembelian/' . $receipt['po_id']) ?>"><?= e($receipt['no_po'] ?? ('#' . $receipt['po_id'])) ?></a>
                                <?php else: ?>
                                    <span class="mono"><?= e($receipt['no_po'] ?? ('#' . $receipt['po_id'])) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Jatuh Tempo</div>
                        <div class="dd"><?= $receipt['jatuh_tempo'] ? e(tanggal_id($receipt['jatuh_tempo'])) : '—' ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Dibuat Oleh</div>
                        <div class="dd"><?= e($receipt['pembuat']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Diverifikasi Oleh</div>
                        <div class="dd"><?= $receipt['verifikator'] ? e($receipt['verifikator']) : 'Belum diverifikasi' ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div>
        <?php if ($canVerify): ?>
            <div class="card" style="border-color:var(--red-soft-2)">
                <div class="card-header with-border">
                    <div>
                        <div class="card-title">Verifikasi Pemilik</div>
                        <div class="card-subtitle">Keputusan hanya bisa diambil sekali</div>
                    </div>
                    <?= icon('shield', 20) ?>
                </div>
                <form method="post" action="<?= url('penerimaan/' . $receipt['id'] . '/verifikasi') ?>" data-confirm="Simpan keputusan verifikasi? Tindakan ini tidak bisa dibatalkan">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <div class="callout">
                            <?= icon('info', 18) ?>
                            <div>Setujui untuk menambah <strong><?= angka($totalBaik) ?></strong> unit baik ke stok. Tolak untuk membatalkan tanpa mengubah stok</div>
                        </div>
                        <div class="form-group mt-16">
                            <label class="form-label" for="alasan">Catatan Verifikasi</label>
                            <textarea id="alasan" name="alasan" class="textarea" rows="3" maxlength="255" placeholder="Catatan pemeriksaan fisik (opsional)"></textarea>
                        </div>
                    </div>
                    <div class="form-actions" style="padding:16px 21px;flex-direction:column">
                        <button type="submit" name="aksi" value="setuju" class="btn btn-primary btn-block">
                            <?= icon('check-circle', 16) ?> Setujui & Tambah Stok
                        </button>
                        <button type="submit" name="aksi" value="tolak" class="btn btn-danger btn-block">
                            <?= icon('x-circle', 16) ?> Tolak Penerimaan
                        </button>
                    </div>
                </form>
            </div>
        <?php elseif ($receipt['status_verifikasi'] === 'menunggu'): ?>
            <div class="card">
                <div class="card-header with-border">
                    <div>
                        <div class="card-title">Menunggu Pemilik</div>
                        <div class="card-subtitle">Admin gudang tidak bisa menyetujui fakturnya sendiri</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="callout">
                        <?= icon('lock', 18) ?>
                        <div>Verifikasi adalah kewenangan pemilik. Hubungi pemilik untuk memeriksa faktur ini. Stok belum bertambah sampai persetujuan diberikan</div>
                    </div>
                    <div class="metric-inline mt-16">
                        <span class="label">Baris barang</span>
                        <span class="value"><?= count($items) ?></span>
                    </div>
                    <div class="metric-inline">
                        <span class="label">Unit baik</span>
                        <span class="value text-green"><?= angka($totalBaik) ?></span>
                    </div>
                    <div class="metric-inline">
                        <span class="label">Unit rusak</span>
                        <span class="value text-danger"><?= angka($totalRusak) ?></span>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header with-border">
                    <div>
                        <div class="card-title">Hasil Verifikasi</div>
                        <div class="card-subtitle">Keputusan pemilik atas faktur</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="detail-list" style="grid-template-columns:1fr">
                        <div class="detail-item">
                            <div class="dt">Status</div>
                            <div class="dd"><?= status_badge($receipt['status_verifikasi']) ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="dt">Diverifikasi Oleh</div>
                            <div class="dd"><?= e($receipt['verifikator'] ?? '-') ?></div>
                        </div>
                    </div>
                    <?php if ($receipt['status_verifikasi'] === 'disetujui'): ?>
                        <div class="callout green mt-16">
                            <?= icon('check-circle', 18) ?>
                            <div><?= angka($totalBaik) ?> unit baik telah masuk ke stok. <?= angka($totalRusak) ?> unit rusak dicatat sebagai kerugian</div>
                        </div>
                    <?php else: ?>
                        <div class="callout red mt-16">
                            <?= icon('x-circle', 18) ?>
                            <div>Faktur ditolak dan tidak menambah stok. Buat faktur baru bila barang tetap diterima</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>