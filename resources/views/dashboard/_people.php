<?php if ($people === []): ?>
    <div class="dash-empty">
        <span class="dash-empty-icon"><?= icon('users', 22) ?></span>
        <strong>Belum ada data</strong>
        <p>Data tim atau pemasok akan tampil di sini</p>
    </div>
<?php else: ?>
    <div class="people-list">
        <?php foreach ($people as $person): ?>
            <div class="person">
                <span class="person-avatar">
                    <?php if (!empty($person['avatar'])): ?>
                        <img src="<?= e($person['avatar']) ?>" alt="Avatar <?= e($person['name']) ?>">
                    <?php else: ?>
                        <span class="person-initials"><?= e(initials($person['name'])) ?></span>
                    <?php endif; ?>
                </span>
                <div class="person-info">
                    <strong><?= e($person['name']) ?></strong>
                    <span><?= e($person['sub'] ?? '') ?></span>
                </div>
                <?php if (!empty($person['badge'])): ?>
                    <span class="role-pill <?= e($person['badge_tone'] ?? '') ?>"><?= e($person['badge']) ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>