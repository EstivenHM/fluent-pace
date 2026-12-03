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

$theoryTabs = [];
if ($keyRules !== []) {
    $theoryTabs[] = ['id' => 'rules', 'label' => 'Reglas clave', 'count' => count($keyRules)];
}
if ($examples !== []) {
    $theoryTabs[] = ['id' => 'examples', 'label' => 'Ejemplos con audio', 'count' => count($examples)];
}
if ($vocabulary !== []) {
    $theoryTabs[] = ['id' => 'vocab', 'label' => 'Vocabulario', 'count' => count($vocabulary)];
}
$firstTabId = $theoryTabs[0]['id'] ?? null;

$payloadJson = json_encode(
    [
        'lessonId' => (int) $lesson['id'],
        'slug' => (string) $lesson['slug'],
        'cefr_level' => (string) ($lesson['cefr_level'] ?? 'A1'),
        'lesson_kind' => (string) ($lesson['lesson_kind'] ?? 'lesson'),
        'mode' => 'lesson',
        'title' => (string) $lesson['title'],
        'completeUrl' => View::url('/api/lessons/' . (int) $lesson['id'] . '/complete'),
        'dashboardUrl' => View::url('/dashboard'),
        'nextLessonUrl' => $nextLessonUrl,
        'exercises' => $exercises,
        'spanishSupport' => $supportPolicy,
    ],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);

$lessonSlotsBase = defined('ROOT_PATH')
    ? ROOT_PATH . '/views/partials/lesson_slots'
    : dirname(__DIR__) . '/partials/lesson_slots';
?>
<div class="fp-lesson-shell fp-stack">
    <div class="fp-topbar-row">
        <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
            &larr; Mis lecciones
        </a>

        <div class="fp-actions" style="align-items: center; gap: 0.5rem;">
            <span class="fp-badge"><?= View::e($lesson['cefr_level']) ?></span>
            <?php if (!empty($supportPolicy['label'])): ?>
                <span class="fp-badge fp-badge-accent"><?= View::e((string) $supportPolicy['label']) ?></span>
            <?php endif; ?>
            <?php if (is_array($progress)): ?>
                <span class="fp-badge fp-badge-accent">
                    Mejor: <?= View::e((int) $progress['best_score']) ?>%
                </span>
            <?php endif; ?>
        </div>
    </div>

    <header class="fp-lesson-header">
        <h1 class="fp-lesson-title"><?= View::e($lesson['title']) ?></h1>
        <p class="fp-card-text"><?= View::e($lesson['summary']) ?></p>

        <ol class="fp-lesson-steps" aria-label="Etapas de la lección">
            <li class="fp-lesson-step is-active" data-lesson-step="theory">
                <span class="fp-lesson-step-dot">1</span>
                <span>Teoría breve</span>
            </li>
            <li class="fp-lesson-step" data-lesson-step="practice">
                <span class="fp-lesson-step-dot">2</span>
                <span>Práctica (<?= View::e(count($exercises)) ?>)</span>
            </li>
            <li class="fp-lesson-step" data-lesson-step="summary">
                <span class="fp-lesson-step-dot">3</span>
                <span>Resultado</span>
            </li>
        </ol>
    </header>

    <section class="fp-card fp-stack" data-lesson-theory>
        <?php if (!empty($theory['intro'])): ?>
            <div class="fp-theory-intro">
                <p style="margin: 0;"><?= View::e($theory['intro']) ?></p>
            </div>
        <?php endif; ?>


        <?php if ($theoryTabs !== []): ?>
            <div class="fp-theory-tabs" data-tabs-group="lesson-theory">
                <div class="fp-pill-tabs" role="tablist" aria-label="Secciones de la explicación">
                    <?php foreach ($theoryTabs as $tab): ?>
                        <?php $isFirst = $tab['id'] === $firstTabId; ?>
                        <button
                            type="button"
                            class="fp-pill-btn <?= $isFirst ? 'is-active' : '' ?>"
                            role="tab"
                            id="tab-theory-<?= View::e($tab['id']) ?>"
                            aria-selected="<?= $isFirst ? 'true' : 'false' ?>"
                            aria-controls="panel-theory-<?= View::e($tab['id']) ?>"
                            data-tab-trigger="<?= View::e($tab['id']) ?>"
                        >
                            <?= View::e($tab['label']) ?>
                            <span class="fp-pill-count"><?= View::e($tab['count']) ?></span>
                        </button>

                    <?php endforeach; ?>
                </div>

                <?php if ($keyRules !== []): ?>
                    <div
                        class="fp-theory-panel"
                        role="tabpanel"
                        id="panel-theory-rules"
                        aria-labelledby="tab-theory-rules"
                        data-tab-panel="rules"
                        <?= $firstTabId === 'rules' ? '' : 'hidden' ?>
                    >
                        <ol class="fp-rules-cards">
                            <?php foreach ($keyRules as $idx => $rule): ?>
                                <li class="fp-rule-row">
                                    <span class="fp-rule-num" aria-hidden="true"><?= View::e($idx + 1) ?></span>
                                    <span><?= View::e($rule) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endif; ?>

                <?php if ($examples !== []): ?>
                    <div
                        class="fp-theory-panel"
                        role="tabpanel"
                        id="panel-theory-examples"
                        aria-labelledby="tab-theory-examples"
                        data-tab-panel="examples"
                        <?= $firstTabId === 'examples' ? '' : 'hidden' ?>
                    >
                        <div class="fp-examples-grid">
                            <?php foreach ($examples as $example): ?>
                                <?php if (is_array($example)): ?>
                                    <?php $enText = (string) ($example['en'] ?? ''); ?>
                                    <div class="fp-example-item fp-example-audio">
                                        <div class="fp-example-copy">
                                            <strong><?= View::e($enText) ?></strong>
                                            <span><?= View::e($example['es'] ?? '') ?></span>
                                        </div>
                                        <?php if ($enText !== ''): ?>
                                            <button
                                                type="button"
                                                class="fp-btn fp-btn-secondary fp-btn-sm fp-speak-btn"
                                                data-speak-text="<?= View::e($enText) ?>"
                                                aria-label="Escuchar: <?= View::e($enText) ?>"
                                            >
                                                <span aria-hidden="true">&#128266;</span> Escuchar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($vocabulary !== []): ?>
                    <div
                        class="fp-theory-panel"
                        role="tabpanel"
                        id="panel-theory-vocab"
                        aria-labelledby="tab-theory-vocab"
                        data-tab-panel="vocab"
                        <?= $firstTabId === 'vocab' ? '' : 'hidden' ?>
                    >
                        <p class="fp-help-text" style="margin: 0 0 0.65rem;">
                            Toca cualquier palabra para ver su pronunciación IPA, audio y definición.
                        </p>
                        <div class="fp-vocab-list">
                            <?php foreach ($vocabulary as $word): ?>
                                <button type="button" class="fp-vocab-chip" data-vocab-word="<?= View::e($word) ?>">
                                    <?= View::e($word) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="fp-theory-cta">
            <?php if ($exercises !== []): ?>
                <button type="button" class="fp-btn fp-btn-primary fp-btn-lg fp-btn-full" data-start-practice>
                    Comenzar práctica sin límite de tiempo (<?= View::e(count($exercises)) ?> ejercicios) &rarr;
                </button>
            <?php else: ?>
                <p class="fp-card-text">Esta lección aún no tiene ejercicios cargados.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="fp-card fp-stack" data-lesson-practice hidden>
        <div class="fp-practice-topbar">
            <span class="fp-help-text" style="margin: 0; font-weight: 600;" data-progress-label>
                Ejercicio 1 de <?= View::e(count($exercises)) ?>
            </span>
            <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-back-to-theory>
                Ver teoría
            </button>
        </div>

        <div class="fp-progress-track">
            <div class="fp-progress-fill" data-progress-bar style="width: 0%;"></div>
        </div>

        <div data-exercise-stage></div>
    </section>

    <?php
    $asideSlotDir = $lessonSlotsBase . '/aside';
    $asideSlotFiles = is_dir($asideSlotDir) ? glob($asideSlotDir . '/*.php') : false;
    if (is_array($asideSlotFiles) && $asideSlotFiles !== []) {
        sort($asideSlotFiles);
        foreach ($asideSlotFiles as $slotFile) {
            ob_start();
            try {
                require $slotFile;
                echo ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                error_log('[Fluent Pace][LessonSlot:aside:' . basename($slotFile) . '] ' . $e->getMessage());
            }
        }
    }
    ?>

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

    <?php
    $afterSummarySlotDir = $lessonSlotsBase . '/after_summary';
    $afterSummarySlotFiles = is_dir($afterSummarySlotDir) ? glob($afterSummarySlotDir . '/*.php') : false;
    if (is_array($afterSummarySlotFiles) && $afterSummarySlotFiles !== []) {
        sort($afterSummarySlotFiles);
        foreach ($afterSummarySlotFiles as $slotFile) {
            ob_start();
            try {
                require $slotFile;
                echo ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                error_log('[Fluent Pace][LessonSlot:after_summary:' . basename($slotFile) . '] ' . $e->getMessage());
            }
        }
    }
    ?>
</div>

<script type="application/json" id="fp-lesson-payload"><?= $payloadJson ?: '{}' ?></script>
