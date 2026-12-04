<?php
$old = old_flash();
$form = array_merge($user, $old);
$isEdit = $mode === 'edit';
$isSelf = $isEdit && (int) $user['id'] === (int) ($currentUser['id'] ?? 0);
$action = $isEdit ? url('pengguna/' . $user['id']) : url('pengguna');
$roles = ['pemilik' => 'Pemilik', 'admin_gudang' => 'Admin Gudang', 'kasir' => 'Kasir', 'pemasok' => 'Pemasok'];
?>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h1>
        <p class="page-subtitle">
            <?= $isEdit
                ? 'Perbarui identitas, peran, atau status akun. Kosongkan password kalau tidak ingin menggantinya'
                : 'Buat akun baru sesuai kebutuhan operasional toko. Password minimal 6 karakter' ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('pengguna') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Kembali</a>
    </div>
</div>

<div class="grid grid-side-main">
    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title">Panduan Peran</div>
                <div class="card-subtitle">Hak akses menyesuaikan peran akun</div>
            </div>
        </div>
        <div class="card-body">
            <ul class="list-clean" style="display:flex;flex-direction:column;gap:14px">
                <li class="flex gap-10">
                    <span class="stat-icon" style="width:34px;height:34px;flex-shrink:0"><?= icon('shield', 17) ?></span>
                    <div>
                        <strong class="small">Pemilik</strong>
                        <div class="xsmall muted">Akses penuh: laporan, jejak perubahan, kelola pengguna, verifikasi penerimaan dan retur, serta penandaan duplikat</div>
                    </div>
                </li>
                <li class="flex gap-10">
                    <span class="stat-icon orange" style="width:34px;height:34px;flex-shrink:0"><?= icon('package', 17) ?></span>
                    <div>
                        <strong class="small">Admin Gudang</strong>
                        <div class="xsmall muted">Kelola barang, pemasok, dan pencatatan penerimaan. Tidak bisa memverifikasi faktur atau mengakses kasir</div>
                    </div>
                </li>
                <li class="flex gap-10">
                    <span class="stat-icon blue" style="width:34px;height:34px;flex-shrink:0"><?= icon('cart', 17) ?></span>
                    <div>
                        <strong class="small">Kasir</strong>
                        <div class="xsmall muted">POS, struk, riwayat transaksi sendiri, pengajuan retur, dan pengelolaan shift</div>
                    </div>
                </li>
                <li class="flex gap-10">
                    <span class="stat-icon green" style="width:34px;height:34px;flex-shrink:0"><?= icon('truck', 17) ?></span>
                    <div>
                        <strong class="small">Pemasok</strong>
                        <div class="xsmall muted">Hanya bisa melihat faktur barang masuk dan data pemasok</div>
                    </div>
                </li>
                <li class="flex gap-10">
                    <span class="stat-icon green" style="width:34px;height:34px;flex-shrink:0"><?= icon('history', 17) ?></span>
                    <div>
                        <strong class="small">Tanpa hapus permanen</strong>
                        <div class="xsmall muted">Nonaktifkan akun supaya tidak bisa login, tanpa merusak relasi data lama</div>
                    </div>
                </li>
            </ul>

            <?php if ($isSelf): ?>
                <div class="callout mt-20">
                    <?= icon('info', 18) ?>
                    <div>Ini akun sendiri. Peran dan status dikunci agar akses pemilik tidak hilang</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header with-border">
            <div>
                <div class="card-title"><?= $isEdit ? 'Form Ubah Pengguna' : 'Form Pengguna Baru' ?></div>
                <div class="card-subtitle">Kolom bertanda <span class="text-red">*</span> harus diisi</div>
            </div>
            <?php if ($isEdit): ?>
                <span class="tag mono">@<?= e($user['username']) ?></span>
            <?php endif; ?>
        </div>
        <form method="post" action="<?= $action ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group span-2">
                        <label class="form-label" for="nama">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" id="nama" name="nama" class="input" value="<?= e($form['nama'] ?? '') ?>" maxlength="100" placeholder="Contoh: Rina Kasir" required autofocus autocomplete="name">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="username">Username <span class="req">*</span></label>
                        <input type="text" id="username" name="username" class="input mono" value="<?= e($form['username'] ?? '') ?>" maxlength="50" placeholder="contoh: rina" required autocomplete="username">
                        <div class="form-hint">3–50 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="peran">Peran <span class="req">*</span></label>
                        <select id="peran" name="peran" class="select" required <?= $isSelf ? 'disabled' : '' ?>>
                            <?php foreach ($roles as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= ($form['peran'] ?? 'kasir') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isSelf): ?>
                            <div class="form-hint">Peran akun sendiri terkunci sebagai Pemilik</div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group span-2">
                        <span class="form-label">Avatar Pengguna</span>
                        <div class="avatar-options">
                            <label class="avatar-option">
                                <input type="radio" name="jenis_kelamin" value="L" <?= ($form['jenis_kelamin'] ?? 'L') === 'L' ? 'checked' : '' ?>>
                                <img src="<?= asset('img/avatar-male.png') ?>" alt="Avatar laki-laki">
                                <span>
                                    <strong>Laki-laki</strong>
                                    <small>Avatar pria</small>
                                </span>
                            </label>
                            <label class="avatar-option">
                                <input type="radio" name="jenis_kelamin" value="P" <?= ($form['jenis_kelamin'] ?? 'L') === 'P' ? 'checked' : '' ?>>
                                <img src="<?= asset('img/avatar-female.png') ?>" alt="Avatar perempuan">
                                <span>
                                    <strong>Perempuan</strong>
                                    <small>Avatar wanita</small>
                                </span>
                            </label>
                        </div>
                        <div class="form-hint">Avatar tampil di sidebar, topbar, dan daftar pengguna</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">
                            Password <?= $isEdit ? '' : '<span class="req">*</span>' ?>
                        </label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" class="input" placeholder="<?= $isEdit ? 'Kosongkan bila tidak diganti' : 'Minimal 6 karakter' ?>" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
                            <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Tampilkan password">
                                <?= icon('eye', 17) ?>
                            </button>
                        </div>
                        <div class="form-hint"><?= $isEdit ? 'Isi hanya jika ingin mereset password' : 'Password disimpan sebagai hash bcrypt' ?></div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password_confirm">Konfirmasi Password <?= $isEdit ? '' : '<span class="req">*</span>' ?></label>
                        <div class="password-wrap">
                            <input type="password" id="password_confirm" name="password_confirm" class="input" placeholder="Ulangi password" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
                            <button type="button" class="password-toggle" data-toggle-password="password_confirm" aria-label="Tampilkan konfirmasi password">
                                <?= icon('eye', 17) ?>
                            </button>
                        </div>
                    </div>

                    <div class="form-group span-2">
                        <label class="checkbox-line">
                            <input type="checkbox" name="aktif" value="1" <?= (int) ($form['aktif'] ?? 1) === 1 ? 'checked' : '' ?> <?= $isSelf ? 'disabled' : '' ?>>
                            <span>Aktif — akun bisa login ke aplikasi</span>
                        </label>
                        <?php if ($isSelf): ?>
                            <div class="form-hint">Akun sendiri selalu aktif</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions" style="padding:16px 21px">
                <a href="<?= url('pengguna') ?>" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna' ?></button>
            </div>
        </form>
    </div>
</div>