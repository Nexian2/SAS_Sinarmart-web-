<?php
$user = auth_user();
$backUrl = $user ? url('dashboard') : url('login');
$backLabel = $user ? 'Kembali ke Dashboard' : 'Masuk ke Aplikasi';
?>
<div class="error-page">
    <div class="error-code">404</div>
    <h1><?= e($title ?? 'Halaman Tidak Ditemukan') ?></h1>
    <p><?= e($message ?? 'Halaman atau data ini tidak ditemukan. Cek lagi tautannya, atau kembali ke dashboard') ?></p>
    <div class="flex gap-10">
        <a href="<?= $backUrl ?>" class="btn btn-primary"><?= icon($user ? 'dashboard' : 'lock', 16) ?> <?= e($backLabel) ?></a>
        <?php if ($user): ?>
            <a href="<?= url('transaksi') ?>" class="btn btn-outline"><?= icon('receipt', 16) ?> Riwayat Transaksi</a>
        <?php endif; ?>
    </div>
</div>