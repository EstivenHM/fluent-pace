<?php

declare(strict_types=1);

use App\Core\View;

$theory = is_array($lesson['theory'] ?? null) ? $lesson['theory'] : [];
$keyRules = is_array($theory['key_rules'] ?? null) ? $theory['key_rules'] : [];
$examples = is_array($theory['examples'] ?? null) ? $theory['examples'] : [];
$vocabulary = is_array($theory['vocabulary'] ?? null) ? $theory['vocabulary'] : [];
$exercises = is_array($lesson['exercises'] ?? null) ? $lesson['exercises'] : [];
$supportPolicy = is_array($spanishSupport ?? null) ? $spanishSupport : [
    'mode' => 'full',
    'a2_completed' => false,
    'hide_spanish' => false,
    'collapsible_spanish' => false,
    'label' => '',
];
$hideSpanish = !empty($supportPolicy['hide_spanish']);
$collapsibleSpanish = !empty($supportPolicy['collapsible_spanish']);

$nextSlug = $lesson['next_lesson_slug'] ?? null;
$nextLessonUrl = is_string($nextSlug) && $nextSlug !== ''
    ? View::url('/lessons/' . $nextSlug)
    : null;

$payloadJson = json_encode(
    [
        'lessonId' => (int) $lesson['id'],
        'slug' => (string) $lesson['slug'],
        'title' => (string) $lesson['title'],
        'completeUrl' => View::url('/api/lessons/' . (int) $lesson['id'] . '/complete'),
        'dashboardUrl' => View::url('/dashboard'),
        'nextLessonUrl' => $nextLessonUrl,
        'exercises' => $exercises,
        'spanishSupport' => $supportPolicy,
    ],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<div class="fp-lesson-shell fp-stack">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
        <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
            &larr; Volver al mapa
        </a>

        <div class="fp-actions" style="align-items: center; gap: 0.5rem;">
            <span class="fp-badge"><?= View::e($lesson['cefr_level']) ?></span>
            <?php if (!empty($supportPolicy['label'])): ?>
                <span class="fp-badge fp-badge-accent"><?= View::e((string) $supportPolicy['label']) ?></span>
            <?php endif; ?>
            <?php if (is_array($progress)): ?>
                <span class="fp-badge fp-badge-accent">
                    Mejor puntaje: <?= View::e((int) $progress['best_score']) ?>%
                </span>
            <?php endif; ?>
        </div>
    </div>

    <header class="fp-card">
        <h1 class="fp-section-title" style="margin-bottom: 0.35rem;"><?= View::e($lesson['title']) ?></h1>
        <p class="fp-card-text"><?= View::e($lesson['summary']) ?></p>
    </header>

    <section class="fp-card fp-stack" data-lesson-theory>
        <div>
            <span class="fp-badge fp-badge-accent">Paso 1 &middot; Explicación breve</span>
            <p style="margin: 0.75rem 0 0;"><?= View::e($theory['intro'] ?? '') ?></p>
        </div>

        <?php if ($keyRules !== []): ?>
            <div>
                <h2 class="fp-card-title" style="margin-top: 0;">Reglas clave</h2>
                <ul class="fp-rules-list">
                    <?php foreach ($keyRules as $rule): ?>
                        <li><?= View::e($rule) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($examples !== []): ?>
            <div>
                <h2 class="fp-card-title" style="margin-top: 0;">Ejemplos</h2>
                <div class="fp-examples-grid">
                    <?php foreach ($examples as $example): ?>
                        <?php if (is_array($example)): ?>
                            <?php $esText = trim((string) ($example['es'] ?? '')); ?>
                            <div class="fp-example-item">
                                <strong><?= View::e($example['en'] ?? '') ?></strong>
                                <?php if ($esText !== '' && !$hideSpanish): ?>
                                    <?php if ($collapsibleSpanish): ?>
                                        <details class="fp-es-toggle">
                                            <summary>Ver traducción</summary>
                                            <span><?= View::e($esText) ?></span>
                                        </details>
                                    <?php else: ?>
                                        <span><?= View::e($esText) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($vocabulary !== []): ?>
            <div>
                <h2 class="fp-card-title" style="margin-top: 0;">Vocabulario de la lección</h2>
                <div class="fp-vocab-list">
                    <?php foreach ($vocabulary as $word): ?>
                        <span class="fp-vocab-chip" data-vocab-word="<?= View::e($word) ?>"><?= View::e($word) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="fp-actions" style="padding-top: 0.5rem;">
            <?php if ($exercises !== []): ?>
                <button type="button" class="fp-btn fp-btn-primary" data-start-practice>
                    Comenzar práctica sin límite de tiempo (<?= View::e(count($exercises)) ?> ejercicios)
                </button>
            <?php else: ?>
                <p class="fp-card-text">Esta lección aún no tiene ejercicios cargados.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="fp-card fp-stack" data-lesson-practice hidden>
        <div class="fp-practice-topbar">
            <span class="fp-help-text" style="margin: 0;" data-progress-label>Ejercicio 1 de <?= View::e(count($exercises)) ?></span>
            <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-back-to-theory>Ver explicación</button>
        </div>

        <div class="fp-progress-track">
            <div class="fp-progress-fill" data-progress-bar style="width: 0%;"></div>
        </div>

        <div data-exercise-stage></div>
    </section>

    <section class="fp-card fp-summary-card" data-lesson-summary hidden>
        <span class="fp-badge fp-badge-accent" data-summary-badge>Bloque completado</span>
        <h2 class="fp-section-title" style="margin-top: 0.75rem;">¡Buen trabajo!</h2>
        <p class="fp-summary-score" data-summary-score>0%</p>
        <p class="fp-card-text" data-summary-status>Guardando tu progreso...</p>

        <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem;">
            <button type="button" class="fp-btn fp-btn-secondary" data-retry-lesson>Practicar otra vez</button>
            <button type="button" class="fp-btn fp-btn-primary" data-retry-save hidden>Reintentar guardado</button>
            <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/dashboard')) ?>">Volver al mapa</a>
            <?php if ($nextLessonUrl !== null): ?>
                <a class="fp-btn fp-btn-primary" href="<?= View::e($nextLessonUrl) ?>">Siguiente lección &rarr;</a>
            <?php endif; ?>
        </div>
    </section>
</div>

<script type="application/json" id="fp-lesson-payload"><?= $payloadJson ?: '{}' ?></script>
