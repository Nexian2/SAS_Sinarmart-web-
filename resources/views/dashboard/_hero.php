<?php
$heroActions = $hero['actions'] ?? [];
$heroMetrics = $hero['metrics'] ?? [];
?>
<section class="dash-hero">
    <span class="dash-hero-glow glow-a"></span>
    <span class="dash-hero-glow glow-b"></span>

    <div class="dash-hero-copy">
        <div class="dash-hero-eyebrow">
            <span class="eyebrow-dot"></span>
            <?= e($hero['eyebrow']) ?>
        </div>
        <h1><?= e($hero['title']) ?></h1>
        <p><?= e($hero['subtitle']) ?></p>

        <?php if ($heroActions !== []): ?>
            <div class="dash-hero-actions">
                <?php foreach ($heroActions as $action): ?>
                    <a href="<?= e($action['url']) ?>" class="btn <?= e($action['class'] ?? 'btn-primary') ?> btn-sm">
                        <?= icon($action['icon'] ?? 'arrow-right', 15) ?>
                        <?= e($action['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($heroMetrics !== []): ?>
            <div class="dash-hero-metrics">
                <?php foreach ($heroMetrics as $metric): ?>
                    <div class="hero-metric">
                        <span><?= e($metric['label']) ?></span>
                        <strong><?= e($metric['value']) ?></strong>
                        <small><?= e($metric['meta'] ?? '') ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="dash-hero-art" aria-hidden="true">
        <?php require __DIR__ . '/_hero_art.php'; ?>
    </div>
</section>