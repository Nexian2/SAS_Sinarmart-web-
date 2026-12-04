<?php if ($taskRows === []): ?>
    <div class="dash-empty">
        <span class="dash-empty-icon"><?= icon('check-circle', 22) ?></span>
        <strong>Semua beres</strong>
        <p>Tidak ada tugas yang menunggu saat ini</p>
    </div>
<?php else: ?>
    <div class="task-list">
        <?php foreach ($taskRows as $task):
            $percent = max(0, min(100, (float) ($task['percent'] ?? 0)));
            $tone = $task['tone'] ?? 'orange';
            $tag = !empty($task['url']) ? 'a' : 'div';
            $attributes = $tag === 'a' ? 'href="' . e($task['url']) . '"' : '';
            ?>
            <<?= $tag ?> class="task-row tone-<?= e($tone) ?>" <?= $attributes ?>>
                <span class="task-icon"><?= icon($task['icon'] ?? 'clipboard', 19) ?></span>
                <div class="task-body">
                    <div class="task-top">
                        <span class="task-title"><?= e($task['title']) ?></span>
                        <?php if (!empty($task['badge'])): ?>
                            <span class="mini-badge <?= e($task['badge_tone'] ?? 'muted') ?>"><?= e($task['badge']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="task-desc"><?= e($task['desc'] ?? '') ?></div>
                    <div class="task-bar"><span style="width: <?= $percent ?>%"></span></div>
                </div>
                <div class="task-side">
                    <strong><?= e($task['value'] ?? '') ?></strong>
                    <?php if ($tag === 'a'): ?>
                        <span class="task-link">Detail <?= icon('arrow-right', 12) ?></span>
                    <?php else: ?>
                        <span class="task-note">Info</span>
                    <?php endif; ?>
                </div>
            </<?= $tag ?>>
        <?php endforeach; ?>
    </div>
<?php endif; ?>