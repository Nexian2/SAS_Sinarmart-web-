<?php
$user = auth_user();
$backUrl = $user ? url('dashboard') : url('login');
$backLabel = $user ? 'Kembali ke Dashboard' : 'Masuk ke Aplikasi';
?>
<div class="error-page">
    <div class="error-code">500</div>
    <h1>Terjadi Kesalahan</h1>
    <p><?= e($message ?? 'Aplikasi sedang bermasalah saat memproses permintaan. Coba lagi nanti') ?></p>
    <div class="flex gap-10">
        <a href="<?= $backUrl ?>" class="btn btn-primary"><?= icon($user ? 'dashboard' : 'lock', 16) ?> <?= e($backLabel) ?></a>
        <button type="button" class="btn btn-outline" onclick="window.location.reload()"><?= icon('refresh', 16) ?> Muat Ulang</button>
    </div>
</div>