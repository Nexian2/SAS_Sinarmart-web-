<?php
$donutTotal = 0.0;
foreach ($donutSegments as $segment) {
    $donutTotal += max(0, (float) $segment['value']);
}

$stops = [];
$offset = 0.0;
if ($donutTotal > 0) {
    foreach ($donutSegments as $segment) {
        $value = max(0, (float) $segment['value']);
        if ($value <= 0) {
            continue;
        }
        $end = $offset + ($value / $donutTotal) * 100;
        $stops[] = $segment['color'] . ' ' . round($offset, 2) . '% ' . round($end, 2) . '%';
        $offset = $end;
    }
}
$donutGradient = $stops === []
    ? 'conic-gradient(#eef1f7 0% 100%)'
    : 'conic-gradient(' . implode(', ', $stops) . ')';
?>
<section class="dash-card donut-card">
    <div class="dash-card-head">
        <div>
            <h2><?= e($donutTitle) ?></h2>
            <p><?= e($donutSubtitle ?? '') ?></p>
        </div>
    </div>

    <div class="donut-body">
        <div class="donut" style="background: <?= e($donutGradient) ?>">
            <div class="donut-center">
                <strong><?= e($donutCenterValue ?? '0%') ?></strong>
                <span><?= e($donutCenterLabel ?? '') ?></span>
            </div>
        </div>

        <div class="donut-legend">
            <?php foreach ($donutSegments as $segment):
                $value = max(0, (float) $segment['value']);
                $percent = $donutTotal > 0 ? round(($value / $donutTotal) * 100) : 0;
                ?>
                <div class="donut-legend-item">
                    <span class="legend-swatch" style="background: <?= e($segment['color']) ?>"></span>
                    <div class="legend-text">
                        <span class="legend-label"><?= e($segment['label']) ?></span>
                        <small><?= e($segment['display'] ?? rupiah($value)) ?></small>
                    </div>
                    <span class="legend-percent"><?= $percent ?>%</span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>