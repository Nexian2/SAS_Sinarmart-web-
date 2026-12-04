<?php
$isOpen = $order['status'] === 'menunggu_penerimaan';
?>
<div class="page-header">
    <div>
        <h1>Detail Pesanan Pembelian</h1>
        <p class="page-subtitle">
            <span class="mono strong"><?= e($order['no_po']) ?></span> - <?= e(tanggal_id($order['tanggal'])) ?> - <?= e($order['pemasok']) ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('pembelian') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
        <?php if ($isOpen): ?>
            <a href="<?= url('penerimaan/create?po_id=' . $order['id']) ?>" class="btn btn-primary"><?= icon('truck', 16) ?> Catat Penerimaan</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($isOpen): ?>
    <div class="alert-banner">
        <span class="icon"><?= icon('clock', 20) ?></span>
        <div class="body">
            <strong>Menunggu Penerimaan</strong>
            <p>PO sudah dibuat dan tercatat di log pengadaan. Stok belum bertambah sampai barang diterima dan diverifikasi pemilik</p>
        </div>
        <?= status_badge($order['status']) ?>
    </div>
<?php elseif ($order['status'] === 'diterima'): ?>
    <div class="alert-banner" style="background:var(--green-soft);border-color:#ccefdb">
        <span class="icon" style="color:var(--green)"><?= icon('check-circle', 20) ?></span>
        <div class="body">
            <strong style="color:#116c38">PO sudah diterima</strong>
            <p style="color:#2f7a51">Barang dari PO ini sudah tercatat melalui faktur penerimaan yang disetujui pemilik</p>
        </div>
        <?= status_badge($order['status']) ?>
    </div>
<?php else: ?>
    <div class="alert-banner red">
        <span class="icon"><?= icon('x-circle', 20) ?></span>
        <div class="body">
            <strong>PO dibatalkan</strong>
            <p>Dokumen ini tidak lagi menunggu penerimaan barang</p>
        </div>
        <?= status_badge($order['status']) ?>
    </div>
<?php endif; ?>

<div class="grid grid-main-side">
    <div>
        <div class="card mb-20">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Rincian Barang Pesanan</div>
                    <div class="card-subtitle"><?= angka($totalUnit) ?> unit dari <?= count($items) ?> jenis barang</div>
                </div>
                <span class="tag mono"><?= e($order['no_po']) ?></span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="num">Jumlah</th>
                            <th class="num">Harga Beli</th>
                            <th class="num">Subtotal</th>
                            <th class="num">Stok Saat Ini</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $row): ?>
                            <tr>
                                <td>
                                    <span class="cell-main"><?= e($row['nama']) ?></span>
                                    <span class="cell-sub mono"><?= e($row['kode_barang']) ?> - <?= e($row['satuan']) ?></span>
                                </td>
                                <td class="num strong"><?= angka($row['jumlah']) ?></td>
                                <td class="num"><?= rupiah($row['harga_beli']) ?></td>
                                <td class="num strong"><?= rupiah((float) $row['harga_beli'] * (int) $row['jumlah']) ?></td>
                                <td class="num"><?= angka($row['stok']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="receipt-total-bar">
                <div>
                    <span class="muted small">Total nilai pesanan</span>
                    <div class="xsmall muted">Harga beli saat PO dibuat</div>
                </div>
                <strong><?= rupiah($totalValue) ?></strong>
            </div>
        </div>

        <?php if ($receipts !== []): ?>
            <div class="card">
                <div class="card-header with-border">
                    <div>
                        <div class="card-title">Faktur Penerimaan Terkait</div>
                        <div class="card-subtitle">Penerimaan yang dibuat dari PO ini</div>
                    </div>
                    <span class="badge badge-muted"><?= angka(count($receipts)) ?> faktur</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No. Faktur</th>
                                <th>Tanggal</th>
                                <th>Verifikasi</th>
                                <th class="actions">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($receipts as $receipt): ?>
                                <tr>
                                    <td class="mono strong"><?= e($receipt['no_faktur']) ?></td>
                                    <td class="muted"><?= e(tanggal_id($receipt['tanggal'], true)) ?></td>
                                    <td><?= status_badge($receipt['status_verifikasi']) ?></td>
                                    <td class="actions">
                                        <a href="<?= url('penerimaan/' . $receipt['id']) ?>" class="btn btn-outline btn-xs"><?= icon('eye', 13) ?> Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <div class="card">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Informasi PO</div>
                    <div class="card-subtitle">Data administratif pengadaan</div>
                </div>
            </div>
            <div class="card-body">
                <div class="detail-list" style="grid-template-columns:1fr">
                    <div class="detail-item">
                        <div class="dt">Nomor PO</div>
                        <div class="dd mono"><?= e($order['no_po']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Status</div>
                        <div class="dd"><?= status_badge($order['status']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Pemasok</div>
                        <div class="dd"><?= e($order['pemasok']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Kontak Pemasok</div>
                        <div class="dd"><?= $order['kontak'] ? e($order['kontak']) : '—' ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Tanggal Pesanan</div>
                        <div class="dd"><?= e(tanggal_id($order['tanggal'])) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Dibuat Oleh</div>
                        <div class="dd"><?= e($order['pembuat']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Dibuat Pada</div>
                        <div class="dd"><?= e(tanggal_id($order['dibuat_pada'], true)) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Catatan</div>
                        <div class="dd"><?= $order['catatan'] ? e($order['catatan']) : '—' ?></div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($isOpen): ?>
            <div class="card mt-20" style="border-color:var(--orange-soft-2)">
                <div class="card-header with-border">
                    <div>
                        <div class="card-title">Langkah Berikutnya</div>
                        <div class="card-subtitle">Saat barang tiba dari pemasok</div>
                    </div>
                    <?= icon('truck', 20) ?>
                </div>
                <div class="card-body">
                    <p class="muted small" style="margin-top:0">Buat faktur penerimaan dari PO ini. Isi jumlah faktur, pisahkan barang baik dan rusak, lalu ajukan verifikasi pemilik</p>
                    <a href="<?= url('penerimaan/create?po_id=' . $order['id']) ?>" class="btn btn-primary btn-block"><?= icon('truck', 16) ?> Catat Penerimaan</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>