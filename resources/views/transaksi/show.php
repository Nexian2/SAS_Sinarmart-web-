<?php
$currentUser = $currentUser ?? auth_user();
$totalQty = 0;
$lineTotalSum = 0.0;
foreach ($items as $row) {
    $totalQty += (int) $row['jumlah'];
    $lineTotalSum += (float) $row['harga_satuan'] * (int) $row['jumlah'];
}
$backUrl = $isOwner ? url('transaksi') : url('transaksi');
?>
<div class="page-header">
    <div>
        <h1>Detail Transaksi</h1>
        <p class="page-subtitle">
            <span class="mono strong"><?= e($transaction['no_transaksi']) ?></span> - <?= e(tanggal_id($transaction['waktu'], true)) ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= $backUrl ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
        <a href="<?= url('kasir/struk/' . $transaction['id']) ?>" class="btn btn-primary"><?= icon('printer', 16) ?> Cetak Struk</a>
    </div>
</div>

<?php if ($transaction['status'] === 'diduga_duplikat'): ?>
    <div class="alert-banner red">
        <span class="icon"><?= icon('warning', 20) ?></span>
        <div class="body">
            <strong>Duplikat terdeteksi</strong>
            <p>Transaksi tetap tersimpan, tapi tidak dihitung sebagai omzet di laporan. Alasan penandaan tercatat di jejak perubahan</p>
        </div>
        <span class="badge badge-danger">Duplikat Terdeteksi</span>
    </div>
<?php else: ?>
    <div class="alert-banner">
        <span class="icon"><?= icon('lock', 20) ?></span>
        <div class="body">
            <strong>Transaksi lunas tidak bisa diubah</strong>
            <p>Data transaksi tidak bisa diedit atau dihapus. Koreksi hanya lewat retur pelanggan</p>
        </div>
        <span class="badge badge-success">Terkunci</span>
    </div>
<?php endif; ?>

<div class="grid grid-main-side">
    <div>
        <div class="card mb-20">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Rincian Belanja</div>
                    <div class="card-subtitle"><?= angka($totalQty) ?> unit dari <?= count($items) ?> jenis barang</div>
                </div>
                <?= status_badge($transaction['status']) ?>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="num">Harga</th>
                            <th class="num">Jumlah</th>
                            <th class="num">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $row): ?>
                            <tr>
                                <td>
                                    <span class="cell-main"><?= e($row['nama']) ?></span>
                                    <span class="cell-sub mono"><?= e($row['kode_barang']) ?> - <?= e($row['satuan']) ?></span>
                                </td>
                                <td class="num"><?= rupiah($row['harga_satuan']) ?></td>
                                <td class="num"><?= angka($row['jumlah']) ?></td>
                                <td class="num strong"><?= rupiah((float) $row['harga_satuan'] * (int) $row['jumlah']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="padding:0 21px 21px">
                <div class="summary-line mt-16">
                    <span>Subtotal</span>
                    <span class="value"><?= rupiah($transaction['subtotal']) ?></span>
                </div>
                <?php if ((float) $transaction['diskon'] > 0): ?>
                    <div class="summary-line discount">
                        <span>Diskon (5% &gt; Rp100.000)</span>
                        <span class="value">-<?= rupiah($transaction['diskon']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="summary-total">
                    <span class="label">Total Dibayar</span>
                    <span class="value"><?= rupiah($transaction['total']) ?></span>
                </div>

                <div class="payment-card">
                    <div class="method">
                        <span class="method-icon"><?= icon($transaction['metode_bayar'] === 'tunai' ? 'banknote' : ($transaction['metode_bayar'] === 'qris' ? 'qris' : 'card'), 19) ?></span>
                        <div>
                            <strong><?= e(ucfirst($transaction['metode_bayar'])) ?></strong>
                            <span>Nominal <?= rupiah($transaction['nominal_bayar']) ?></span>
                        </div>
                    </div>
                    <div class="amount">
                        <strong><?= rupiah($transaction['total']) ?></strong>
                        <span>Kembalian <?= rupiah($transaction['kembalian']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($isOwner && $transaction['status'] === 'lunas'): ?>
            <div class="card" style="border-color:var(--orange-soft-2)">
                <div class="card-header with-border">
                    <div>
                        <div class="card-title">Tandai Duplikat</div>
                        <div class="card-subtitle">Pakai kalau transaksi tercatat lebih dari sekali</div>
                    </div>
                    <?= icon('warning', 20) ?>
                </div>
                <form method="post" action="<?= url('transaksi/' . $transaction['id'] . '/duplikat') ?>" data-confirm="Tandai transaksi ini sebagai duplikat? Transaksi tidak akan dihapus dan statusnya tidak bisa dikembalikan">
                    <?= csrf_field() ?>
                    <div class="card-body">
                        <?php if ($candidates !== []): ?>
                            <div class="callout mb-16">
                                <?= icon('info', 18) ?>
                                <div>
                                    Ada <?= count($candidates) ?> transaksi lain dengan total sama di shift ini:
                                    <?php foreach ($candidates as $candidate): ?>
                                        <div class="mt-4 xsmall">
                                            <a class="mono strong" href="<?= url('transaksi/' . $candidate['id']) ?>"><?= e($candidate['no_transaksi']) ?></a>
                                            - <?= rupiah($candidate['total']) ?> - selisih <?= angka($candidate['beda_detik']) ?> detik
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label class="form-label" for="alasan-duplikat">Alasan <span class="req">*</span></label>
                            <textarea id="alasan-duplikat" name="alasan" class="textarea" rows="3" minlength="8" maxlength="240" required placeholder="Contoh: transaksi tercatat dua kali karena tombol bayar tertekan ulang"></textarea>
                            <div class="form-hint">Minimal 8 karakter. Penandaan tetap tercatat di jejak perubahan dan transaksi tidak dihapus</div>
                        </div>
                    </div>
                    <div class="form-actions" style="padding:16px 21px">
                        <button type="submit" class="btn btn-danger"><?= icon('warning', 16) ?> Tandai Duplikat</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div>
        <div class="card mb-20">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Informasi Transaksi</div>
                    <div class="card-subtitle">Data kasir, shift, dan pembayaran</div>
                </div>
            </div>
            <div class="card-body">
                <div class="detail-list" style="grid-template-columns:1fr">
                    <div class="detail-item">
                        <div class="dt">Nomor Transaksi</div>
                        <div class="dd mono"><?= e($transaction['no_transaksi']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Waktu</div>
                        <div class="dd"><?= e(tanggal_id($transaction['waktu'], true)) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Kasir</div>
                        <div class="dd"><?= e($transaction['kasir']) ?> <span class="muted small">@<?= e($transaction['username']) ?></span></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Shift</div>
                        <div class="dd"><a class="text-red strong" href="<?= url('shift/' . $transaction['shift_id']) ?>">Shift #<?= (int) $transaction['shift_id'] ?></a></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Metode Bayar</div>
                        <div class="dd"><?= status_badge($transaction['metode_bayar']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Referensi Non-Tunai</div>
                        <div class="dd mono"><?= !empty($transaction['referensi_bayar']) ? e($transaction['referensi_bayar']) : '—' ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Status</div>
                        <div class="dd"><?= status_badge($transaction['status']) ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Kunci Idempoten</div>
                        <div class="dd" style="word-break:break-all"><?= $transaction['kunci_idempoten'] ? e($transaction['kunci_idempoten']) : '—' ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Total</div>
                        <div class="dd text-red"><?= rupiah($transaction['total']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header with-border">
                <div>
                    <div class="card-title">Jejak Perubahan Transaksi</div>
                    <div class="card-subtitle">Catatan perubahan status oleh pemilik</div>
                </div>
            </div>
            <div class="card-body">
                <?php if ($auditTrail === []): ?>
                    <div class="empty-state" style="padding:26px 12px">
                        <div class="empty-icon"><?= icon('history', 20) ?></div>
                        <h3>Belum ada jejak</h3>
                        <p>Tidak ada perubahan status yang tercatat untuk transaksi ini</p>
                    </div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($auditTrail as $entry):
                            $isDuplicate = str_contains((string) $entry['aksi'], 'DUPLIKAT');
                            ?>
                            <div class="timeline-item <?= $isDuplicate ? 'red' : 'green' ?>">
                                <div class="timeline-dot"></div>
                                <div class="timeline-head">
                                    <?= e($entry['aksi']) ?>
                                    <span class="tag <?= $isDuplicate ? 'red' : 'orange' ?>"><?= e($entry['pengguna']) ?></span>
                                </div>
                                <div class="timeline-time"><?= e(tanggal_id($entry['waktu'], true)) ?></div>
                                <div class="timeline-body">
                                    <?php if ($entry['nilai_lama'] || $entry['nilai_baru']): ?>
                                        <div>Status: <span class="mono"><?= e(audit_value_label($entry['nilai_lama'] ?? '-')) ?></span> → <span class="mono"><?= e(audit_value_label($entry['nilai_baru'] ?? '-')) ?></span></div>
                                    <?php endif; ?>
                                    <?= e($entry['alasan'] ?? '') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>