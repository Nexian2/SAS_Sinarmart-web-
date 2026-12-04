<?php
$hasTransactions = $transactions !== [];
?>
<div class="page-header">
    <div>
        <h1>Ajukan Retur</h1>
        <p class="page-subtitle">Pilih transaksi, barang, dan jumlah yang diretur. Pengajuan diperiksa pemilik sebelum stok atau kerugian dicatat</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('retur') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
    </div>
</div>

<div class="grid grid-side-main">
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Ketentuan Retur</div>
                <div class="card-subtitle">Supaya pengajuan disetujui pemilik</div>
            </div>
        </div>
        <div class="card-body">
            <div class="timeline">
                <div class="timeline-item green">
                    <div class="timeline-dot"></div>
                    <div class="timeline-head">Maksimal 2 hari</div>
                    <div class="timeline-body">Dihitung dari waktu transaksi. Pengajuan dan persetujuan setelah batas ini akan ditolak sistem</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-head">Sisa jumlah barang</div>
                    <div class="timeline-body">Jumlah retur tidak boleh melebihi sisa barang yang belum pernah diretur dari transaksi itu</div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-head">Layak jual atau rusak</div>
                    <div class="timeline-body">Barang layak jual masuk lagi ke stok. Barang tidak layak jual dicatat sebagai kerugian sebesar harga beli</div>
                </div>
                <div class="timeline-item red">
                    <div class="timeline-dot"></div>
                    <div class="timeline-head">Persetujuan pemilik</div>
                    <div class="timeline-body">Kasir hanya mengajukan. Stok dan kerugian baru berubah setelah pemilik menyetujui</div>
                </div>
            </div>

            <div class="callout mt-20">
                <?= icon('info', 18) ?>
                <div>Transaksi yang ditandai duplikat tidak bisa diretur. Transaksi juga harus masih lunas</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Form Pengajuan Retur</div>
                <div class="card-subtitle">Semua kolom bertanda <span class="text-red">*</span> harus diisi</div>
            </div>
        </div>

        <?php if (!$hasTransactions): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= icon('return', 24) ?></div>
                <h3>Tidak ada transaksi yang bisa diretur</h3>
                <p>Hanya transaksi lunas dalam 2 hari terakhir yang masih punya sisa barang untuk diretur</p>
                <a href="<?= url('transaksi') ?>" class="btn btn-outline btn-sm mt-12">Lihat Riwayat Transaksi</a>
            </div>
        <?php else: ?>
            <form method="post" action="<?= url('retur') ?>" id="returForm">
                <?= csrf_field() ?>
                <script type="application/json" id="returData"><?= json_encode($details, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-group span-2">
                            <label class="form-label" for="transaksi_id">Transaksi Asal <span class="req">*</span></label>
                            <select id="transaksi_id" name="transaksi_id" class="select" required>
                                <option value="">Pilih transaksi…</option>
                                <?php foreach ($transactions as $transaction): ?>
                                    <option value="<?= (int) $transaction['id'] ?>">
                                        <?= e($transaction['no_transaksi']) ?> - <?= e(tanggal_id($transaction['waktu'], true)) ?> - <?= rupiah($transaction['total']) ?> - <?= e($transaction['kasir']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-hint">Hanya transaksi lunas dengan sisa barang yang bisa diretur</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="kode_barang">Barang <span class="req">*</span></label>
                            <select id="kode_barang" name="kode_barang" class="select" required>
                                <option value="">Pilih transaksi dulu…</option>
                            </select>
                            <div class="form-hint" id="returInfo">Pilih transaksi dulu, lalu pilih barang yang mau diretur</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="returJumlah">Jumlah Retur <span class="req">*</span></label>
                            <input type="number" id="returJumlah" name="jumlah" class="input" min="1" step="1" required disabled>
                            <div class="form-hint" id="returMax"></div>
                        </div>

                        <div class="form-group span-2">
                            <label class="form-label" for="alasanRetur">Alasan Retur <span class="req">*</span></label>
                            <textarea id="alasanRetur" name="alasan" class="textarea" rows="3" minlength="5" maxlength="255" required placeholder="Contoh: kemasan rusak saat dibawa pulang / salah ambil barang"></textarea>
                            <div class="form-hint">Minimal 5 karakter. Alasan disimpan di jejak perubahan</div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Tindakan Retur <span class="req">*</span></label>
                            <label class="checkbox-line">
                                <input type="radio" name="tindakan" value="uang_kembali" checked>
                                <span><strong>Uang kembali</strong><br><span class="muted xsmall">Pelanggan menerima pengembalian uang</span></span>
                            </label>
                            <label class="checkbox-line">
                                <input type="radio" name="tindakan" value="tukar_barang">
                                <span><strong>Tukar barang</strong><br><span class="muted xsmall">Pelanggan menukar dengan barang lain</span></span>
                            </label>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Kondisi Barang</label>
                            <label class="checkbox-line">
                                <input type="checkbox" name="layak_jual" value="1">
                                <span><strong>Layak dijual kembali</strong><br><span class="muted xsmall">Kalau dicentang, stok bertambah saat disetujui. Kalau tidak, dicatat sebagai kerugian</span></span>
                            </label>
                        </div>

                        <div class="form-group span-2">
                            <div class="receipt-total-bar" style="margin-top:0">
                                <div>
                                    <span class="muted small">Estimasi nilai retur</span>
                                    <div class="xsmall muted">Harga jual × jumlah retur</div>
                                </div>
                                <strong id="returEstimate">Rp0</strong>
                            </div>
                        </div>
                    </div>

                    <div class="callout mt-16">
                        <?= icon('warning', 18) ?>
                        <div>Periksa kondisi fisik barang sebelum mengajukan. Pengajuan yang sudah disetujui tidak bisa dibatalkan; kalau masih ada sisa, ajukan retur baru</div>
                    </div>
                </div>

                <div class="form-actions" style="padding:16px 21px">
                    <a href="<?= url('retur') ?>" class="btn btn-outline">Batal</a>
                    <button type="submit" class="btn btn-primary"><?= icon('return', 16) ?> Kirim Pengajuan</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>