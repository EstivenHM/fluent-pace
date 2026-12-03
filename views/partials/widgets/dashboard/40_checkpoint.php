<?php

declare(strict_types=1);

use App\Core\View;

$checkpointData = is_array($widgets['checkpoint'] ?? null) ? $widgets['checkpoint'] : null;
$availableExams = is_array($checkpointData['available'] ?? null) ? $checkpointData['available'] : [];

if ($availableExams === []) {
    return;
}
?>
<section class="fp-card fp-stack" aria-label="Examen de bloque disponible">
    <div class="fp-topbar-row" style="gap: 0.75rem;">
        <div>
            <span class="fp-badge fp-badge-accent" style="margin-bottom: 0.35rem;">Examen de bloque disponible</span>
            <p class="fp-card-text" style="margin: 0; font-weight: 600; color: var(--fp-text);">
                Has completado suficiente avance para presentar tu evaluación de nivel.
            </p>
        </div>
    </div>

    <div class="fp-stack" style="gap: 0.6rem;">
        <?php foreach ($availableExams as $item): ?>
            <?php
            $lvl = (string) ($item['level'] ?? '');
            $lvlName = (string) ($item['level_name'] ?? $lvl);
            $examTitle = (string) ($item['title'] ?? ('Examen de bloque ' . $lvl));
            $pct = (int) ($item['percent'] ?? 0);
            ?>
            <div class="fp-topbar-row" style="gap: 0.75rem; padding-top: 0.5rem; border-top: 1px solid var(--fp-border);">
                <div>
                    <strong style="color: var(--fp-text);">
                        <?= View::e($lvl) ?> &middot; <?= View::e($examTitle) ?>
                    </strong>
                    <p class="fp-help-text" style="margin: 0.15rem 0 0;">
                        <?= View::e($lvlName) ?> &middot; <?= View::e($pct) ?>% completado
                    </p>
                </div>
                <a
                    class="fp-btn fp-btn-primary fp-btn-sm"
                    href="<?= View::e(View::url('/levels/' . $lvl . '/checkpoint')) ?>"
                >
                    Presentar examen <?= View::e($lvl) ?> &rarr;
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
