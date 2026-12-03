<?php

declare(strict_types=1);

use App\Core\View;

$exercises = is_array($exercises ?? null) ? $exercises : [];
$totalActive = (int) ($totalActive ?? count($exercises));
$hasExercises = $exercises !== [];

$payloadJson = $hasExercises
    ? json_encode(
        [
            'mode' => 'review',
            'title' => 'Repaso de errores',
            'completeUrl' => View::url('/api/review/complete'),
            'dashboardUrl' => View::url('/dashboard'),
            'exercises' => $exercises,
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    )
    : null;
?>
<div class="fp-lesson-shell fp-stack">
    <div class="fp-topbar-row">
        <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
            &larr; Mis lecciones
        </a>

        <div class="fp-actions" style="align-items: center; gap: 0.5rem;">
            <span class="fp-badge fp-badge-accent">Repaso de errores</span>
            <?php if ($totalActive > 0): ?>
                <span class="fp-badge">
                    Pendientes: <?= View::e($totalActive) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <header class="fp-lesson-header">
        <h1 class="fp-lesson-title">Repaso de errores</h1>
        <p class="fp-card-text">
            Refuerza los ejercicios en los que fallaste anteriormente. Al responder correctamente, se marcarán como dominados.
        </p>

        <?php if ($hasExercises): ?>
            <ol class="fp-lesson-steps" aria-label="Etapas del repaso">
                <li class="fp-lesson-step is-active" data-lesson-step="practice">
                    <span class="fp-lesson-step-dot">1</span>
                    <span>Práctica (<?= View::e(count($exercises)) ?>)</span>
                </li>
                <li class="fp-lesson-step" data-lesson-step="summary">
                    <span class="fp-lesson-step-dot">2</span>
                    <span>Resultado</span>
                </li>
            </ol>
        <?php endif; ?>
    </header>

    <?php if (!$hasExercises): ?>
        <section class="fp-card fp-summary-card">
            <span class="fp-badge fp-badge-accent">¡Todo al día!</span>
            <h2 class="fp-section-title" style="margin-top: 0.75rem;">No tienes errores pendientes por repasar</h2>
            <p class="fp-card-text">
                Cuando falles algún ejercicio durante tus lecciones, aparecerá aquí automáticamente para que puedas practicarlo sin presión.
            </p>

            <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem;">
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/dashboard')) ?>">
                    Volver al mapa de lecciones
                </a>
            </div>
        </section>
    <?php else: ?>
        <section class="fp-card fp-stack" data-lesson-practice>
            <div class="fp-practice-topbar">
                <span class="fp-help-text" style="margin: 0; font-weight: 600;" data-progress-label>
                    Ejercicio 1 de <?= View::e(count($exercises)) ?>
                </span>
                <span class="fp-help-text" style="margin: 0;">
                    Sin límite de tiempo
                </span>
            </div>

            <div class="fp-progress-track">
                <div class="fp-progress-fill" data-progress-bar style="width: 0%;"></div>
            </div>

            <div data-exercise-stage></div>
        </section>

        <section class="fp-card fp-summary-card" data-lesson-summary hidden>
            <span class="fp-badge fp-badge-accent" data-summary-badge>¡Repaso completado!</span>
            <h2 class="fp-section-title" style="margin-top: 0.75rem;">¡Buen trabajo!</h2>
            <p class="fp-summary-score" data-summary-score>0%</p>
            <p class="fp-card-text" data-summary-status>Guardando tu progreso...</p>

            <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem;">
                <button type="button" class="fp-btn fp-btn-primary" data-retry-save hidden>Reintentar guardado</button>
                <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/review')) ?>">Seguir repasando</a>
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/dashboard')) ?>">Volver al mapa</a>
            </div>
        </section>

        <script type="application/json" id="fp-lesson-payload"><?= $payloadJson ?: '{}' ?></script>
    <?php endif; ?>
</div>
