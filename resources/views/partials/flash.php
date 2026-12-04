<?php if (!empty($flashMessages)): ?>
    <div class="flash-stack">
        <?php foreach ($flashMessages as $message):
            $type = in_array($message['type'], ['success', 'danger', 'warning', 'info'], true) ? $message['type'] : 'info';
            $typeIcon = [
                'success' => 'check-circle',
                'danger'  => 'x-circle',
                'warning' => 'warning',
                'info'    => 'info',
            ][$type];
            ?>
            <div class="alert alert-<?= e($type) ?>">
                <?= icon($typeIcon, 19) ?>
                <div><?= e($message['message']) ?></div>
                <button type="button" class="alert-close" aria-label="Tutup"><?= icon('close', 15) ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>