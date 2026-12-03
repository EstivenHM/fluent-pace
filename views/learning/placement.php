<?php

declare(strict_types=1);

use App\Core\View;

$hasPlacement = is_array($placement ?? null) && !empty($placement['exercises']);
$exercises = $hasPlacement ? (array) $placement['exercises'] : [];
$theory = $hasPlacement && is_array($placement['theory'] ?? null) ? $placement['theory'] : [];
$introText = (string) ($theory['intro'] ?? '');
$levelsInfo = is_array($levelMeta ?? null) ? $levelMeta : [];

$payloadJson = '';
if ($hasPlacement) {
    $payloadJson = (string) json_encode(
        [
            'lessonId' => (int) $placement['id'],
            'slug' => (string) $placement['slug'],
            'cefr_level' => (string) ($placement['cefr_level'] ?? 'A1'),
            'lesson_kind' => 'placement',
            'mode' => 'exam',
            'title' => (string) $placement['title'],
            'completeUrl' => View::url('/api/placement/complete'),
            'dashboardUrl' => View::url('/dashboard'),
            'levelsBaseUrl' => View::url('/levels/'),
            'levelMeta' => $levelsInfo,
            'exercises' => $exercises,
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
}
?>
<div class="fp-lesson-shell fp-stack">
    <div class="fp-topbar-row">
        <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
            Saltar prueba e ir al dashboard &rarr;
        </a>
        <span class="fp-badge fp-badge-accent">Diagnóstico CEFR</span>
    </div>

    <?php if (!$hasPlacement): ?>
        <section class="fp-card fp-summary-card">
            <span class="fp-badge">Prueba de nivel</span>
            <h1 class="fp-section-title" style="margin-top: 0.75rem;">
                La prueba de nivel aún no está disponible
            </h1>
            <p class="fp-card-text">
                Por ahora puedes explorar libremente las lecciones de todos los niveles (A1 a B2) y ajustar tu nivel inicial desde tu perfil en cualquier momento.
            </p>
            <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem;">
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/dashboard')) ?>">
                    Ir al dashboard &rarr;
                </a>
            </div>
        </section>
    <?php else: ?>
        <header class="fp-lesson-header">
            <h1 class="fp-lesson-title"><?= View::e($placement['title']) ?></h1>
            <?php if (!empty($placement['summary'])): ?>
                <p class="fp-card-text"><?= View::e($placement['summary']) ?></p>
            <?php else: ?>
                <p class="fp-card-text">
                    Descubre tu punto de partida ideal entre A1 y B2 con una evaluación breve, sin límite de tiempo ni presión.
                </p>
            <?php endif; ?>

            <ol class="fp-lesson-steps" aria-label="Etapas de la prueba de nivel">
                <li class="fp-lesson-step is-active" data-lesson-step="theory">
                    <span class="fp-lesson-step-dot">1</span>
                    <span>Bienvenida</span>
                </li>
                <li class="fp-lesson-step" data-lesson-step="practice">
                    <span class="fp-lesson-step-dot">2</span>
                    <span>Evaluación (<?= View::e(count($exercises)) ?>)</span>
                </li>
                <li class="fp-lesson-step" data-lesson-step="summary">
                    <span class="fp-lesson-step-dot">3</span>
                    <span>Tu nivel</span>
                </li>
            </ol>
        </header>

        <section class="fp-card fp-stack" data-lesson-theory>
            <div class="fp-theory-intro">
                <p style="margin: 0;">
                    <?php if ($introText !== ''): ?>
                        <?= View::e($introText) ?>
                    <?php else: ?>
                        Responderás <?= View::e(count($exercises)) ?> ejercicios progresivos de nivel A1 a B2. Al terminar, ajustaremos automáticamente tu nivel recomendado en Fluent Pace. Si prefieres empezar directamente, puedes saltar la prueba.
                    <?php endif; ?>
                </p>
            </div>

            <div class="fp-actions" style="flex-wrap: wrap; gap: 0.75rem;">
                <button type="button" class="fp-btn fp-btn-primary fp-btn-lg" data-start-practice>
                    Comenzar prueba de nivel (<?= View::e(count($exercises)) ?> ejercicios) &rarr;
                </button>
                <a class="fp-btn fp-btn-secondary fp-btn-lg" href="<?= View::e(View::url('/dashboard')) ?>">
                    Saltar prueba e ir al dashboard
                </a>
            </div>
        </section>

        <section class="fp-card fp-stack" data-lesson-practice hidden>
            <div class="fp-practice-topbar">
                <span class="fp-help-text" style="margin: 0; font-weight: 600;" data-progress-label>
                    Ejercicio 1 de <?= View::e(count($exercises)) ?>
                </span>
                <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
                    Saltar prueba
                </a>
            </div>

            <div class="fp-progress-track">
                <div class="fp-progress-fill" data-progress-bar style="width: 0%;"></div>
            </div>

            <div data-exercise-stage></div>
        </section>

        <section class="fp-card fp-summary-card" data-lesson-summary hidden>
            <span class="fp-badge fp-badge-accent" data-summary-badge>Evaluación completada</span>
            <h2 class="fp-section-title" style="margin-top: 0.75rem;" data-placement-heading>¡Resultado listo!</h2>
            <p class="fp-summary-score" data-summary-score>0%</p>
            <p class="fp-card-text" data-summary-status>Calculando tu nivel recomendado...</p>

            <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem; flex-wrap: wrap;">
                <button type="button" class="fp-btn fp-btn-primary" data-retry-save hidden>Reintentar guardado</button>
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/dashboard')) ?>" data-placement-level-link>
                    Ir a mi nivel &rarr;
                </a>
                <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/dashboard')) ?>">
                    Ir al dashboard
                </a>
                <button type="button" class="fp-btn fp-btn-secondary" data-retry-lesson>Repetir prueba</button>
            </div>
        </section>

        <script type="application/json" id="fp-lesson-payload"><?= $payloadJson ?: '{}' ?></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (!window.FluentPaceEngine || !window.FluentPaceEngine.hooks) {
                    return;
                }

                window.FluentPaceEngine.hooks.on('lessonFinished', function (eventData) {
                    var res = eventData && eventData.response ? eventData.response : null;
                    if (!res || !res.assigned_level) {
                        return;
                    }

                    var level = String(res.assigned_level);
                    var payload = eventData.payload || {};
                    var levelMeta = payload.levelMeta && payload.levelMeta[level] ? payload.levelMeta[level] : null;
                    var levelName = levelMeta && levelMeta.name ? String(levelMeta.name) : level;

                    var badge = document.querySelector('[data-summary-badge]');
                    var heading = document.querySelector('[data-placement-heading]');
                    var status = document.querySelector('[data-summary-status]');
                    var levelLink = document.querySelector('[data-placement-level-link]');

                    if (badge) {
                        badge.textContent = 'Nivel recomendado: ' + level;
                    }
                    if (heading) {
                        heading.textContent = 'Tu nivel inicial es ' + level + ' (' + levelName + ')';
                    }
                    if (status) {
                        status.textContent = 'Hemos actualizado tu perfil al nivel ' + level + '. Puedes cambiarlo en cualquier momento desde tu perfil.';
                    }
                    if (levelLink && typeof payload.levelsBaseUrl === 'string') {
                        levelLink.setAttribute('href', payload.levelsBaseUrl + encodeURIComponent(level));
                        levelLink.textContent = 'Empezar nivel ' + level + ' →';
                    }
                });
            });
        </script>
    <?php endif; ?>
</div>
