<?php

declare(strict_types=1);

use App\Core\View;

$theory = is_array($story['theory'] ?? null) ? $story['theory'] : [];
$introRaw = trim((string) ($theory['intro'] ?? ''));
$keyRules = is_array($theory['key_rules'] ?? null) ? $theory['key_rules'] : [];
$examples = is_array($theory['examples'] ?? null) ? $theory['examples'] : [];
$vocabulary = is_array($theory['vocabulary'] ?? null) ? $theory['vocabulary'] : [];
$exercises = is_array($story['exercises'] ?? null) ? $story['exercises'] : [];

$paragraphs = [];
if ($introRaw !== '') {
    $split = preg_split('/\r?\n+/', $introRaw);
    if (is_array($split)) {
        foreach ($split as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $paragraphs[] = $trimmed;
            }
        }
    }
}

$fullStoryText = implode(' ', $paragraphs);

$renderTappableText = static function (string $text): string {
    $pattern = '/([A-Za-z]+(?:[\'\x{2019}-][A-Za-z]+)*)/u';
    $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return View::e($text);
    }

    $html = '';
    foreach ($parts as $idx => $part) {
        if ($part === '') {
            continue;
        }
        if ($idx % 2 === 1) {
            $lookup = strtolower(preg_replace('/[\'\x{2019}]s$/iu', '', $part) ?? $part);
            $lookup = trim((string) (preg_replace('/^[^a-z]+|[^a-z-]+$/', '', $lookup) ?? ''), '-');
            if ($lookup !== '') {
                $html .= '<button type="button" class="fp-story-word" data-vocab-word="'
                    . View::e($lookup)
                    . '" title="Consultar &quot;' . View::e($lookup) . '&quot; en el diccionario">'
                    . View::e($part)
                    . '</button>';
                continue;
            }
        }
        $html .= View::e($part);
    }

    return $html;
};

$payloadJson = json_encode(
    [
        'lessonId' => (int) $story['id'],
        'slug' => (string) $story['slug'],
        'cefr_level' => (string) ($story['cefr_level'] ?? 'A1'),
        'lesson_kind' => 'story',
        'mode' => 'lesson',
        'title' => (string) $story['title'],
        'completeUrl' => View::url('/api/lessons/' . (int) $story['id'] . '/complete'),
        'dashboardUrl' => View::url('/stories'),
        'nextLessonUrl' => null,
        'exercises' => $exercises,
    ],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<style>
.fp-story-reader-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}

.fp-story-paragraphs {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
}

.fp-story-paragraph-card {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.85rem;
    padding: 1rem 1.15rem;
    border-radius: var(--fp-radius);
    border: 1px solid var(--fp-border);
    border-left: 4px solid var(--fp-primary);
    background-color: var(--fp-surface-muted);
}

.fp-story-paragraph-text {
    margin: 0;
    flex: 1 1 auto;
    color: var(--fp-text);
    font-size: 1.05rem;
    line-height: 1.8;
}

.fp-story-paragraph-tts {
    flex: 0 0 auto;
    white-space: nowrap;
}

.fp-story-word {
    display: inline;
    margin: 0;
    padding: 0.05rem 0.12rem;
    border: none;
    border-bottom: 1px dotted transparent;
    border-radius: 0.25rem;
    background: transparent;
    color: inherit;
    font: inherit;
    line-height: inherit;
    cursor: pointer;
    transition: background-color 0.12s ease, border-color 0.12s ease, color 0.12s ease;
}

.fp-story-word:hover,
.fp-story-word:focus-visible {
    background-color: var(--fp-primary-soft);
    border-bottom-color: var(--fp-primary);
    color: var(--fp-primary-hover);
}

:root[data-theme="dark"] .fp-story-word:hover,
:root[data-theme="dark"] .fp-story-word:focus-visible {
    color: #93c5fd;
}

.fp-story-section-heading {
    margin: 0 0 0.5rem;
    font-size: 1rem;
    font-weight: 700;
    color: var(--fp-text);
}

@media (max-width: 600px) {
    .fp-story-paragraph-card {
        flex-direction: column;
        padding: 0.9rem 1rem;
    }

    .fp-story-paragraph-text {
        font-size: 0.99rem;
        line-height: 1.75;
    }
}
</style>

<div class="fp-lesson-shell fp-stack">
    <div class="fp-topbar-row">
        <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/stories')) ?>">
            &larr; Historias
        </a>

        <div class="fp-actions" style="align-items: center; gap: 0.5rem;">
            <span class="fp-badge"><?= View::e($story['cefr_level']) ?></span>
            <span class="fp-badge">Historia graduada</span>
            <?php if (is_array($progress)): ?>
                <span class="fp-badge fp-badge-accent">
                    Mejor: <?= View::e((int) $progress['best_score']) ?>%
                </span>
            <?php endif; ?>
        </div>
    </div>

    <header class="fp-lesson-header">
        <h1 class="fp-lesson-title"><?= View::e($story['title']) ?></h1>
        <p class="fp-card-text"><?= View::e($story['summary']) ?></p>

        <ol class="fp-lesson-steps" aria-label="Etapas de la historia">
            <li class="fp-lesson-step is-active" data-lesson-step="theory">
                <span class="fp-lesson-step-dot">1</span>
                <span>Lectura</span>
            </li>
            <li class="fp-lesson-step" data-lesson-step="practice">
                <span class="fp-lesson-step-dot">2</span>
                <span>Comprensión (<?= View::e(count($exercises)) ?>)</span>
            </li>
            <li class="fp-lesson-step" data-lesson-step="summary">
                <span class="fp-lesson-step-dot">3</span>
                <span>Resultado</span>
            </li>
        </ol>
    </header>

    <section class="fp-card fp-stack" data-lesson-theory>
        <div class="fp-story-reader-head">
            <p class="fp-help-text" style="margin: 0;">
                Toca cualquier palabra en inglés para consultar su pronunciación y significado en el diccionario.
            </p>
            <?php if (count($paragraphs) > 1 && $fullStoryText !== ''): ?>
                <button
                    type="button"
                    class="fp-btn fp-btn-secondary fp-btn-sm fp-speak-btn"
                    data-speak-text="<?= View::e($fullStoryText) ?>"
                    aria-label="Escuchar la historia completa"
                >
                    <span aria-hidden="true">&#128266;</span> Escuchar completa
                </button>
            <?php endif; ?>
        </div>

        <?php if ($paragraphs !== []): ?>
            <div class="fp-story-paragraphs" lang="en">
                <?php foreach ($paragraphs as $index => $paragraph): ?>
                    <div class="fp-story-paragraph-card">
                        <p class="fp-story-paragraph-text"><?= $renderTappableText($paragraph) ?></p>
                        <button
                            type="button"
                            class="fp-btn fp-btn-secondary fp-btn-sm fp-speak-btn fp-story-paragraph-tts"
                            data-speak-text="<?= View::e($paragraph) ?>"
                            aria-label="Escuchar párrafo <?= View::e($index + 1) ?>"
                        >
                            <span aria-hidden="true">&#128266;</span> Escuchar
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($examples !== []): ?>
            <div>
                <h2 class="fp-story-section-heading">Frases destacadas</h2>
                <div class="fp-examples-grid">
                    <?php foreach ($examples as $example): ?>
                        <?php if (is_array($example)): ?>
                            <?php $enText = (string) ($example['en'] ?? ''); ?>
                            <div class="fp-example-item fp-example-audio">
                                <div class="fp-example-copy">
                                    <strong lang="en"><?= $renderTappableText($enText) ?></strong>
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
            <div>
                <h2 class="fp-story-section-heading">Vocabulario clave</h2>
                <div class="fp-vocab-list">
                    <?php foreach ($vocabulary as $word): ?>
                        <button type="button" class="fp-vocab-chip" data-vocab-word="<?= View::e($word) ?>">
                            <?= View::e($word) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($keyRules !== []): ?>
            <div>
                <h2 class="fp-story-section-heading">Notas de lectura</h2>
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

        <div class="fp-theory-cta">
            <?php if ($exercises !== []): ?>
                <button type="button" class="fp-btn fp-btn-primary fp-btn-lg fp-btn-full" data-start-practice>
                    Comenzar ejercicios de comprensión (<?= View::e(count($exercises)) ?>) &rarr;
                </button>
            <?php else: ?>
                <p class="fp-card-text">Esta historia aún no tiene ejercicios de comprensión cargados.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="fp-card fp-stack" data-lesson-practice hidden>
        <div class="fp-practice-topbar">
            <span class="fp-help-text" style="margin: 0; font-weight: 600;" data-progress-label>
                Ejercicio 1 de <?= View::e(count($exercises)) ?>
            </span>
            <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-back-to-theory>
                Volver a la lectura
            </button>
        </div>

        <div class="fp-progress-track">
            <div class="fp-progress-fill" data-progress-bar style="width: 0%;"></div>
        </div>

        <div data-exercise-stage></div>
    </section>

    <section class="fp-card fp-summary-card" data-lesson-summary hidden>
        <span class="fp-badge fp-badge-accent" data-summary-badge>Historia completada</span>
        <h2 class="fp-section-title" style="margin-top: 0.75rem;">¡Excelente lectura!</h2>
        <p class="fp-summary-score" data-summary-score>0%</p>
        <p class="fp-card-text" data-summary-status>Guardando tu progreso...</p>

        <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem;">
            <button type="button" class="fp-btn fp-btn-secondary" data-retry-lesson>Repetir ejercicios</button>
            <button type="button" class="fp-btn fp-btn-primary" data-retry-save hidden>Reintentar guardado</button>
            <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/stories')) ?>">Más historias</a>
            <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/dashboard')) ?>">Mis lecciones</a>
        </div>
    </section>
</div>

<script type="application/json" id="fp-lesson-payload"><?= $payloadJson ?: '{}' ?></script>
