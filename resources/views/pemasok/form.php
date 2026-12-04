<?php
$old = old_flash();
$form = array_merge($supplier, $old);
$isEdit = $mode === 'edit';
$action = $isEdit ? url('pemasok/' . $supplier['id']) : url('pemasok');
?>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Ubah Pemasok' : 'Tambah Pemasok' ?></h1>
        <p class="page-subtitle">Isi data pemasok. Kontak memudahkan admin gudang saat menindaklanjuti faktur</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('pemasok') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
    </div>
</div>

<div class="grid grid-side-main">
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Informasi Pemasok</div>
                <div class="card-subtitle">Data dipakai di faktur penerimaan</div>
            </div>
        </div>
        <div class="card-body">
            <div class="callout">
                <?= icon('store', 18) ?>
                <div>Nama pemasok sebaiknya pakai nama badan usaha atau toko yang jelas supaya mudah dikenali di laporan penerimaan</div>
            </div>

            <?php if ($isEdit): ?>
                <div class="detail-list mt-20">
                    <div class="detail-item">
                        <div class="dt">ID Pemasok</div>
                        <div class="dd mono">#<?= (int) $supplier['id'] ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="dt">Jumlah Penerimaan</div>
                        <div class="dd">Lihat daftar penerimaan</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title"><?= $isEdit ? 'Form Ubah Pemasok' : 'Form Pemasok Baru' ?></div>
                <div class="card-subtitle">Kolom bertanda <span class="text-red">*</span> harus diisi</div>
            </div>
        </div>
        <form method="post" action="<?= $action ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group span-2">
                        <label class="form-label" for="nama">Nama Pemasok <span class="req">*</span></label>
                        <input type="text" id="nama" name="nama" class="input" value="<?= e($form['nama'] ?? '') ?>" maxlength="150" placeholder="Contoh: CV Tirta Makmur" required autofocus>
                    </div>
                    <div class="form-group span-2">
                        <label class="form-label" for="kontak">Kontak</label>
                        <input type="text" id="kontak" name="kontak" class="input" value="<?= e($form['kontak'] ?? '') ?>" maxlength="50" placeholder="Nomor telepon / WhatsApp" autocomplete="off">
                        <div class="form-hint">Opsional. Maksimal 50 karakter</div>
                    </div>
                </div>
            </div>
            <div class="form-actions" style="padding:16px 21px">
                <a href="<?= url('pemasok') ?>" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pemasok' ?></button>
            </div>
        </form>
    </div>
</div>