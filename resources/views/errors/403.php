<?php
$user = auth_user();
$backUrl = $user ? url('dashboard') : url('login');
$backLabel = $user ? 'Kembali ke Dashboard' : 'Masuk ke Aplikasi';
?>
<div class="error-page">
    <div class="error-code">403</div>
    <h1>Akses Ditolak</h1>
    <p><?= e($message ?? 'Tidak ada akses ke modul ini') ?></p>
    <div class="flex gap-10">
        <a href="<?= $backUrl ?>" class="btn btn-primary"><?= icon($user ? 'dashboard' : 'lock', 16) ?> <?= e($backLabel) ?></a>
        <?php if ($user): ?>
            <a href="<?= url('dashboard') ?>" class="btn btn-outline"><?= icon('arrow-left', 16) ?> Dashboard</a>
        <?php endif; ?>
    </div>
</div>