<?php
$old = old_flash();
$username = $old['username'] ?? '';
?>
<div class="login-card">
    <h2>Login</h2>
    <p class="intro">Masuk pakai akun sesuai peran. Hak akses menyesuaikan otomatis</p>

    <form method="post" action="<?= url('login') ?>" class="login-form">
        <?= csrf_field() ?>

        <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                class="input"
                value="<?= e($username) ?>"
                placeholder="contoh: pemilik"
                autocomplete="username"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <div class="password-wrap">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="input"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >
                <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Tampilkan password">
                    <?= icon('eye', 18) ?>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block login-submit">
            Login
        </button>
    </form>

    <div class="login-copyright">Aplikasi SAS Pemrograman Web 2 | XI RPL</div>
</div>