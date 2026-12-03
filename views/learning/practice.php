<?php

declare(strict_types=1);

use App\Core\View;

$currentLevel = (string) ($level ?? 'A1');
$meta = is_array($levelMeta ?? null) ? $levelMeta : ['name' => '', 'description' => ''];
$levelsMap = is_array($allLevels ?? null) ? $allLevels : [];
$countsByLevel = is_array($completedCounts ?? null) ? $completedCounts : [];
$sessionData = is_array($session ?? null) ? $session : [];

$exercises = is_array($sessionData['exercises'] ?? null) ? $sessionData['exercises'] : [];
$completedLessonsCount = (int) ($sessionData['completed_lessons_count'] ?? 0);
$availableExercisesCount = (int) ($sessionData['available_exercises_count'] ?? 0);

$payloadJson = json_encode(
    [
        'mode' => 'practice',
        'cefr_level' => $currentLevel,
        'title' => 'Práctica mixta ' . $currentLevel,
        'completeUrl' => View::url('/api/practice/complete?level=' . $currentLevel),
        'dashboardUrl' => View::url('/dashboard'),
        'exercises' => $exercises,
    ],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<div class="fp-lesson-shell fp-stack">
    <div class="fp-topbar-row">
        <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
            &larr; Mis lecciones
        </a>

        <nav class="fp-level-switcher" aria-label="Elegir nivel CEFR para práctica mixta">
            <?php foreach ($levelsMap as $lvlCode => $lvlMeta): ?>
                <?php $lvlCompleted = (int) ($countsByLevel[$lvlCode] ?? 0); ?>
                <a
                    class="fp-pill-link <?= $lvlCode === $currentLevel ? 'is-active' : '' ?>"
                    href="<?= View::e(View::url('/practice/' . $lvlCode)) ?>"
                    <?= $lvlCode === $currentLevel ? 'aria-current="page"' : '' ?>
                >
                    <?= View::e($lvlCode) ?>
                    <?php if ($lvlCompleted > 0): ?>
                        <span class="fp-pill-count"><?= View::e($lvlCompleted) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <header class="fp-lesson-header">
        <div class="fp-actions" style="align-items: center; gap: 0.6rem; margin-bottom: 0.35rem;">
            <span class="fp-level-code"><?= View::e($currentLevel) ?></span>
            <h1 class="fp-lesson-title" style="margin: 0;">
                Práctica mixta &middot; <?= View::e($meta['name'] ?? '') ?>
            </h1>
        </div>
        <p class="fp-card-text">
            <?php if ($exercises !== []): ?>
                Mezcla aleatoria de <?= View::e(count($exercises)) ?> ejercicios tomados de tus
                <?= View::e($completedLessonsCount) ?> lección(es) completadas del nivel <?= View::e($currentLevel) ?>
                (<?= View::e($availableExercisesCount) ?> disponibles). Sin límite de tiempo y sin afectar tus puntuaciones previas.
            <?php else: ?>
                Refuerza tu nivel <?= View::e($currentLevel) ?> combinando ejercicios al azar de las lecciones que ya completaste.
            <?php endif; ?>
        </p>
    </header>

    <?php if ($exercises === []): ?>
        <section class="fp-card fp-summary-card">
            <span class="fp-badge">Nivel <?= View::e($currentLevel) ?></span>
            <h2 class="fp-section-title" style="margin-top: 0.75rem;">
                Aún no tienes lecciones completadas en <?= View::e($currentLevel) ?>
            </h2>
            <p class="fp-card-text">
                Completa al menos una lección del bloque <?= View::e($currentLevel) ?> (con 60% o más) para desbloquear la práctica mixta de este nivel.
            </p>
            <div class="fp-actions" style="justify-content: center; margin-top: 1.25rem;">
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/levels/' . $currentLevel)) ?>">
                    Ir a lecciones de <?= View::e($currentLevel) ?> &rarr;
                </a>
                <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/dashboard')) ?>">
                    Volver al mapa
                </a>
            </div>
        </section>
    <?php else: ?>
        <section class="fp-card fp-stack" data-lesson-practice>
            <div class="fp-practice-topbar">
                <span class="fp-help-text" style="margin: 0; font-weight: 600;" data-progress-label>
                    Ejercicio 1 de <?= View::e(count($exercises)) ?>
                </span>
                <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/practice/' . $currentLevel)) ?>">
                    Nueva mezcla
                </a>
            </div>

            <div class="fp-progress-track">
                <div class="fp-progress-fill" data-progress-bar style="width: 0%;"></div>
            </div>

            <div data-exercise-stage></div>
        </section>

        <section class="fp-card fp-summary-card" data-lesson-summary hidden>
            <span class="fp-badge fp-badge-accent" data-summary-badge>Práctica completada</span>
            <h2 class="fp-section-title" style="margin-top: 0.75rem;">¡Excelente repaso!</h2>
            <p class="fp-summary-score" data-summary-score>0%</p>
            <p class="fp-card-text" data-summary-status>Guardando tu actividad...</p>

            <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem;">
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/practice/' . $currentLevel)) ?>">
                    Nueva práctica mixta &rarr;
                </a>
                <button type="button" class="fp-btn fp-btn-secondary" data-retry-lesson>
                    Repetir esta mezcla
                </button>
                <button type="button" class="fp-btn fp-btn-primary" data-retry-save hidden>
                    Reintentar guardado
                </button>
                <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/levels/' . $currentLevel)) ?>">
                    Ver nivel <?= View::e($currentLevel) ?>
                </a>
            </div>
        </section>

        <script type="application/json" id="fp-lesson-payload"><?= $payloadJson ?: '{}' ?></script>
    <?php endif; ?>
</div>
