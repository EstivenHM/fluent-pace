<?php

declare(strict_types=1);

use App\Core\View;

if (!isset($widgets['achievements']) || !is_array($widgets['achievements'])) {
    return;
}

$achievementData = $widgets['achievements'];
$items = is_array($achievementData['items'] ?? null) ? $achievementData['items'] : [];
$unlockedCount = (int) ($achievementData['unlocked_count'] ?? 0);
$totalCount = (int) ($achievementData['total_count'] ?? count($items));

if ($items === []) {
    return;
}
?>
<section class="fp-card" aria-labelledby="achievements-heading">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
        <div>
            <h2 class="fp-section-title" id="achievements-heading" style="margin-bottom: 0.15rem;">Logros e insignias</h2>
            <p class="fp-card-text" style="margin: 0;">Desbloquea insignias al completar lecciones, rachas y vocabulario.</p>
        </div>
        <span class="fp-badge fp-badge-accent">
            <?= View::e($unlockedCount) ?> / <?= View::e($totalCount) ?> desbloqueados
        </span>
    </div>

    <div class="fp-grid fp-grid-2" style="gap: 0.85rem;">
        <?php foreach ($items as $badge): ?>
            <?php
            $isUnlocked = !empty($badge['unlocked']);
            $unlockedRaw = is_string($badge['unlocked_at'] ?? null) ? $badge['unlocked_at'] : '';
            $unlockedDate = $unlockedRaw !== '' ? date('d/m/Y', strtotime($unlockedRaw)) : '';
            $cardStyle = $isUnlocked
                ? 'display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.9rem; border-radius: var(--fp-radius); background: var(--fp-surface); border: 1px solid var(--fp-accent); box-shadow: var(--fp-shadow-sm);'
                : 'display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.9rem; border-radius: var(--fp-radius); background: var(--fp-surface-muted); border: 1px dashed var(--fp-border); opacity: 0.65;';
            ?>
            <article style="<?= View::e($cardStyle) ?>">
                <span
                    aria-hidden="true"
                    style="font-size: 1.75rem; line-height: 1; flex-shrink: 0; <?= $isUnlocked ? '' : 'filter: grayscale(1);' ?>"
                ><?= View::e((string) ($badge['icon'] ?? '🏆')) ?></span>
                <div style="min-width: 0; flex: 1;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                        <strong style="color: var(--fp-text); font-size: 0.96rem;">
                            <?= View::e((string) ($badge['title'] ?? '')) ?>
                        </strong>
                        <?php if ($isUnlocked): ?>
                            <span class="fp-badge" style="font-size: 0.75rem;">
                                <?= $unlockedDate !== '' ? 'Logrado ' . View::e($unlockedDate) : 'Desbloqueado' ?>
                            </span>
                        <?php else: ?>
                            <span class="fp-help-text" style="margin: 0; font-size: 0.75rem;">Bloqueado</span>
                        <?php endif; ?>
                    </div>
                    <p class="fp-card-text" style="margin: 0.25rem 0 0; font-size: 0.86rem;">
                        <?= View::e((string) ($badge['description'] ?? '')) ?>
                    </p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
