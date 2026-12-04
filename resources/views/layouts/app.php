<?php
$pageName = $topbarTitle ?? explode(' — ', (string) ($title ?? 'Sinar Mart'))[0];
$user = $currentUser ?? auth_user();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#FF0000">
    <title><?= e($title ?? 'Sinar Mart') ?></title>
    <link rel="icon" type="image/png" href="<?= asset('img/logo-mark.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require VIEW_PATH . '/partials/sidebar.php'; ?>
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <div class="app-main">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu">
                        <?= icon('menu', 21) ?>
                    </button>
                    <div>
                        <div class="topbar-eyebrow">Sinar Mart</div>
                        <div class="topbar-title"><?= e($pageName) ?></div>
                    </div>
                </div>

                <div class="topbar-right">
                    <?php
                    $notificationCount = (int) ($notificationCount ?? 0);
                    $notificationUrl = $notificationUrl ?? url('dashboard');
                    ?>
                    <a class="topbar-bell" href="<?= e($notificationUrl) ?>" aria-label="Notifikasi">
                        <?= icon('bell', 19) ?>
                        <?php if ($notificationCount > 0): ?>
                            <span class="topbar-bell-badge"><?= $notificationCount > 99 ? '99+' : $notificationCount ?></span>
                        <?php endif; ?>
                    </a>

                    <span class="date-chip">
                        <?= icon('calendar', 15) ?>
                        <?= e(tanggal_id(date('Y-m-d'))) ?>
                    </span>

                    <?php if ($user): ?>
                        <div class="topbar-user">
                            <?= avatar_img($user, true) ?>
                            <div class="topbar-user-meta">
                                <strong><?= e($user['nama']) ?></strong>
                                <span><?= e(role_label($user['peran'])) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </header>

            <main class="page">
                <?= $content ?? '' ?>
            </main>
        </div>
    </div>

    <?php require VIEW_PATH . '/partials/flash.php'; ?>

    <script src="<?= asset('js/app.js') ?>"></script>
    <script src="<?= asset('js/forms.js') ?>"></script>
    <?php if (str_starts_with($currentPath, '/kasir')): ?>
        <script src="<?= asset('js/pos.js') ?>"></script>
    <?php endif; ?>
</body>
</html>