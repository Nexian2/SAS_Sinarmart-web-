<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Sinar Mart') ?></title>
    <link rel="icon" type="image/png" href="<?= asset('img/logo-mark.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <style>
        .plain-head { display:flex; align-items:center; gap:10px; padding:18px 24px; border-bottom:1px solid var(--line); }
        .plain-head img { width:38px; height:38px; object-fit:contain; }
        .plain-head strong { font-weight:900; letter-spacing:-.02em; }
        .plain-wrap { max-width: 720px; margin: 0 auto; padding: 24px; }
    </style>
</head>
<body class="auth-body">
    <header class="plain-head">
        <img src="<?= asset('img/logo-mark.png') ?>" alt="Sinar Mart">
        <strong>Sinar Mart</strong>
    </header>
    <main class="plain-wrap">
        <?= $content ?? '' ?>
    </main>
    <?php require VIEW_PATH . '/partials/flash.php'; ?>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>