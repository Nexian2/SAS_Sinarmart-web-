<?php
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#FF0000">
    <title><?= e($title ?? 'Login — Sinar Mart') ?></title>
    <link rel="icon" type="image/png" href="<?= asset('img/logo-mark.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-body">
    <div class="login-shell">
        <section class="login-visual">
            <div class="login-brand">
                <img src="<?= asset('img/logo-mark.png') ?>" alt="Logo Sinar Mart">
                <div>
                    <strong>Sinar Mart</strong>
                    <span>Grocery Store</span>
                </div>
            </div>

            <div class="login-hero">
                <div class="kicker"><?= icon('cart', 15) ?> Sistem Manajemen Toko</div>
                <h1>Belanja rapi,<br>kasir <em>presisi</em>,<br>laporan pasti</h1>
                <p>Satu aplikasi untuk transaksi kasir, pengelolaan stok, penerimaan barang, retur, dan laporan pemilik Toko Sinar Mart</p>
            </div>

            <div>
                <div class="login-points">
                    <div class="login-point">
                        <strong>Confidentiality</strong>
                        <span>Akses data sesuai peran dan kredensial</span>
                    </div>
                    <div class="login-point">
                        <strong>Integrity</strong>
                        <span>Data akurat, konsisten, dan tercatat</span>
                    </div>
                    <div class="login-point">
                        <strong>Availability</strong>
                        <span>Informasi siap saat dibutuhkan</span>
                    </div>
                </div>
                <div class="login-foot">© <?= date('Y') ?> Toko Sinar Mart | SMK Bina Informatika</div>
            </div>
        </section>

        <section class="login-panel">
            <?= $content ?? '' ?>
        </section>
    </div>

    <?php require VIEW_PATH . '/partials/flash.php'; ?>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>