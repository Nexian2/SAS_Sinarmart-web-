<?php
$progressEmptyIcon = $progressEmptyIcon ?? 'check-circle';
$progressEmptyTitle = $progressEmptyTitle ?? 'Belum ada data';
$progressEmptyText = $progressEmptyText ?? 'Data akan tampil di sini';
?>
<?php if ($progressRows === []): ?>
    <div class="dash-empty">
        <span class="dash-empty-icon"><?= icon($progressEmptyIcon, 22) ?></span>
        <strong><?= e($progressEmptyTitle) ?></strong>
        <p><?= e($progressEmptyText) ?></p>
    </div>
<?php else: ?>
    <div class="progress-list">
        <?php foreach ($progressRows as $row):
            $percent = max(0, min(100, (float) ($row['percent'] ?? 0)));
            $tone = $row['tone'] ?? 'red';
            ?>
            <div class="progress-row tone-<?= e($tone) ?>">
                <span class="row-icon"><?= icon($row['icon'] ?? 'package', 19) ?></span>
                <div class="row-body">
                    <div class="row-top">
                        <span class="row-title">
                            <?= e($row['title']) ?>
                            <?php if (!empty($row['status'])): ?>
                                <span class="mini-badge <?= e($row['status_tone'] ?? 'muted') ?>"><?= e($row['status']) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="row-value"><?= e($row['value'] ?? '') ?></span>
                    </div>
                    <div class="row-bar"><span style="width: <?= $percent ?>%"></span></div>
                    <div class="row-foot">
                        <span><?= e($row['foot_left'] ?? '') ?></span>
                        <span><?= e($row['foot_right'] ?? '') ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if (!empty($progressFooter)): ?>
    <div class="progress-summary">
        <?= icon($progressFooterIcon ?? 'chart', 14) ?>
        <span><?= e($progressFooter) ?></span>
    </div>
<?php endif; ?>