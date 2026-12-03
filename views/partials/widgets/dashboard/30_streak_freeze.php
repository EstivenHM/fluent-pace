<?php

declare(strict_types=1);

use App\Core\View;

if (!isset($widgets['streak_freeze']) || !is_array($widgets['streak_freeze'])) {
    return;
}

$freezeData = $widgets['streak_freeze'];
$freezesAvailable = (int) ($freezeData['freezes_available'] ?? 0);
$lastFreezeUsedAt = isset($freezeData['last_freeze_used_at']) && $freezeData['last_freeze_used_at'] !== null
    ? (string) $freezeData['last_freeze_used_at']
    : null;
$currentStreak = (int) ($freezeData['current_streak'] ?? 0);
?>
<section
    class="fp-card"
    aria-label="Protector de racha"
    style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 0.9rem 1.15rem;"
>
    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.6rem;">
        <?php if ($freezesAvailable >= 1): ?>
            <span class="fp-badge fp-badge-accent">
                Protector de racha disponible (<?= View::e($freezesAvailable) ?>/semana)
            </span>
            <span class="fp-card-text" style="margin: 0;">
                Cubre automáticamente 1 día sin práctica.
                <?php if ($lastFreezeUsedAt !== null): ?>
                    Último uso: <?= View::e($lastFreezeUsedAt) ?>.
                <?php endif; ?>
            </span>
        <?php else: ?>
            <span class="fp-badge fp-badge-streak">
                Protector de racha usado
            </span>
            <span class="fp-card-text" style="margin: 0;">
                <?php if ($lastFreezeUsedAt !== null): ?>
                    Usado el <?= View::e($lastFreezeUsedAt) ?>. Se recarga 7 días después de su último uso.
                <?php else: ?>
                    Se recargará automáticamente la próxima semana.
                <?php endif; ?>
            </span>
        <?php endif; ?>
    </div>

    <?php if ($currentStreak > 0): ?>
        <span class="fp-help-text" style="margin: 0;">
            Racha protegida: <?= View::e($currentStreak) ?> <?= $currentStreak === 1 ? 'día' : 'días' ?>
        </span>
    <?php endif; ?>
</section>
