<?php
$title = $title ?? 'Struk — Sinar Mart';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="icon" type="image/png" href="<?= asset('img/logo-mark.png') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="print-body">
    <?= $content ?? '' ?>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>