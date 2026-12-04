<?php
$old = old_flash();
$form = array_merge($item, $old);
$isEdit = $mode === 'edit';
$action = $isEdit ? url('barang/' . urlencode($item['kode'])) : url('barang');
?>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Ubah Barang' : 'Tambah Barang' ?></h1>
        <p class="page-subtitle">
            <?= $isEdit
                ? 'Perbarui data barang. Perubahan harga atau stok perlu alasan untuk jejak perubahan'
                : 'Isi data barang baru. Pastikan harga jual tidak lebih rendah dari harga beli' ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('barang') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
    </div>
</div>

<div class="grid grid-side-main">
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Panduan Pengisian</div>
                <div class="card-subtitle">Aturan bisnis yang dijaga aplikasi dan database</div>
            </div>
        </div>
        <div class="card-body">
            <ul class="list-clean" style="display:flex;flex-direction:column;gap:14px">
                <li class="flex gap-10">
                    <span class="stat-icon" style="width:34px;height:34px;flex-shrink:0"><?= icon('bag', 17) ?></span>
                    <div>
                        <strong class="small">Kode unik</strong>
                        <div class="xsmall muted">Maksimal 10 karakter, huruf kapital, angka, titik, garis bawah, atau tanda hubung</div>
                    </div>
                </li>
                <li class="flex gap-10">
                    <span class="stat-icon orange" style="width:34px;height:34px;flex-shrink:0"><?= icon('coins', 17) ?></span>
                    <div>
                        <strong class="small">Harga jual ≥ harga beli</strong>
                        <div class="xsmall muted">Aturan ini juga ditegakkan oleh CHECK constraint di tabel barang</div>
                    </div>
                </li>
                <li class="flex gap-10">
                    <span class="stat-icon blue" style="width:34px;height:34px;flex-shrink:0"><?= icon('history', 17) ?></span>
                    <div>
                        <strong class="small">Perubahan tercatat</strong>
                        <div class="xsmall muted">Perubahan harga dan penyesuaian stok otomatis masuk ke jejak perubahan</div>
                    </div>
                </li>
                <li class="flex gap-10">
                    <span class="stat-icon green" style="width:34px;height:34px;flex-shrink:0"><?= icon('package-check', 17) ?></span>
                    <div>
                        <strong class="small">Tanpa hapus data</strong>
                        <div class="xsmall muted">Gunakan status nonaktif agar riwayat transaksi tetap utuh</div>
                    </div>
                </li>
            </ul>

            <div class="callout mt-20">
                <?= icon('warning', 18) ?>
                <div>Penyesuaian stok manual sebaiknya hanya untuk koreksi. Barang masuk dari pemasok dicatat melalui menu Penerimaan</div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title"><?= $isEdit ? 'Form Ubah Barang' : 'Form Barang Baru' ?></div>
                <div class="card-subtitle">Kolom bertanda <span class="text-red">*</span> harus diisi</div>
            </div>
            <?php if ($isEdit): ?>
                <span class="tag orange mono"><?= e($item['kode']) ?></span>
            <?php endif; ?>
        </div>
        <form method="post" action="<?= $action ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="kode">Kode Barcode / Barang <span class="req">*</span></label>
                        <?php if ($isEdit): ?>
                            <input type="text" id="kode" class="input mono" value="<?= e($item['kode']) ?>" readonly>
                            <div class="form-hint">Kode barang tidak bisa diubah karena jadi kunci relasi transaksi</div>
                        <?php else: ?>
                            <input type="text" id="kode" name="kode" class="input mono" value="<?= e($form['kode'] ?? '') ?>" maxlength="10" placeholder="Contoh: B006" required autofocus autocomplete="off">
                            <div class="form-hint">Barcode unik maksimal 10 karakter, tanpa spasi. Bisa dipindai saat transaksi kasir</div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="kategori">Kategori <span class="req">*</span></label>
                        <input type="text" id="kategori" name="kategori" class="input" value="<?= e($form['kategori'] ?? '') ?>" list="daftar-kategori" placeholder="Contoh: Sembako" required autocomplete="off">
                        <datalist id="daftar-kategori">
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= e($category) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="form-group span-2">
                        <label class="form-label" for="nama">Nama Barang <span class="req">*</span></label>
                        <input type="text" id="nama" name="nama" class="input" value="<?= e($form['nama'] ?? '') ?>" maxlength="150" placeholder="Contoh: Beras 5 kg" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="satuan">Satuan <span class="req">*</span></label>
                        <input type="text" id="satuan" name="satuan" class="input" value="<?= e($form['satuan'] ?? 'pcs') ?>" maxlength="20" placeholder="pcs / botol / kg" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="stok_minimum">Stok Minimum <span class="req">*</span></label>
                        <input type="number" id="stok_minimum" name="stok_minimum" class="input" value="<?= e($form['stok_minimum'] ?? '0') ?>" min="0" step="1" required>
                        <div class="form-hint">Batas peringatan stok menipis</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="harga_beli">Harga Beli (Rp) <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-prefix">Rp</span>
                            <input type="number" id="harga_beli" name="harga_beli" class="input" value="<?= e($form['harga_beli'] ?? '') ?>" min="0" step="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="harga_jual">Harga Jual (Rp) <span class="req">*</span></label>
                        <div class="input-group">
                            <span class="input-prefix">Rp</span>
                            <input type="number" id="harga_jual" name="harga_jual" class="input" value="<?= e($form['harga_jual'] ?? '') ?>" min="0" step="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="stok">Stok Awal / Stok Saat Ini <span class="req">*</span></label>
                        <input type="number" id="stok" name="stok" class="input" value="<?= e($form['stok'] ?? '0') ?>" min="0" step="1" required>
                        <div class="form-hint">Stok tidak boleh negatif (dijaga CHECK constraint)</div>
                    </div>

                    <div class="form-group span-2">
                        <label class="form-label" for="alasan">
                            Alasan Perubahan
                            <?php if ($isEdit): ?><span class="muted">(perlu diisi kalau harga atau stok berubah)</span><?php endif; ?>
                        </label>
                        <textarea id="alasan" name="alasan" class="textarea" rows="3" placeholder="<?= $isEdit ? 'Contoh: koreksi harga dari pemasok / hasil stock opname' : 'Alasan penambahan barang baru (opsional)' ?>"><?= e($form['alasan'] ?? '') ?></textarea>
                        <div class="form-hint">
                            <?= $isEdit
                                ? 'Alasan dikirim ke trigger database dan tersimpan di tabel jejak_perubahan'
                                : 'Data barang baru juga akan dicatat di jejak perubahan' ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-actions" style="padding:16px 21px">
                <a href="<?= url('barang') ?>" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' ?></button>
            </div>
        </form>
    </div>
</div>