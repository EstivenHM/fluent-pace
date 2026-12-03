<?php

declare(strict_types=1);

use App\Core\View;

$levels = is_array($allowedLevels ?? null) ? $allowedLevels : ['A1', 'A2', 'B1', 'B2'];
$selectedLevel = is_string($defaultLevel ?? null) ? $defaultLevel : 'A1';
$levelLabels = [
    'A1' => 'A1 — Principiante',
    'A2' => 'A2 — Elemental',
    'B1' => 'B1 — Intermedio',
    'B2' => 'B2 — Intermedio alto',
];
?>
<style>
    .fp-writing-notice {
        padding: 0.9rem 1rem;
        border-radius: var(--fp-radius);
        background: var(--fp-streak-soft);
        border: 1px solid var(--fp-streak);
        color: var(--fp-text);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
    }

    .fp-writing-notice[hidden] {
        display: none;
    }

    .fp-writing-prompts {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .fp-writing-prompt-chip {
        appearance: none;
        border: 1px solid var(--fp-border);
        background: var(--fp-surface-muted);
        color: var(--fp-text);
        border-radius: 999px;
        padding: 0.45rem 0.85rem;
        font-size: 0.88rem;
        cursor: pointer;
        text-align: left;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .fp-writing-prompt-chip:hover,
    .fp-writing-prompt-chip.is-active {
        border-color: var(--fp-primary);
        background: var(--fp-primary-soft);
        color: var(--fp-text);
    }

    .fp-writing-selected-prompt {
        padding: 0.7rem 0.9rem;
        border-radius: var(--fp-radius);
        background: var(--fp-primary-soft);
        border: 1px solid var(--fp-primary);
        color: var(--fp-text);
        font-size: 0.92rem;
    }

    .fp-writing-corrected-box {
        padding: 1rem;
        border-radius: var(--fp-radius);
        background: var(--fp-success-soft);
        border: 1px solid var(--fp-success);
        color: var(--fp-text);
        white-space: pre-wrap;
        line-height: 1.7;
        font-size: 1rem;
    }

    .fp-writing-error-list {
        display: grid;
        gap: 0.75rem;
    }

    .fp-writing-error-item {
        padding: 0.85rem 1rem;
        border-radius: var(--fp-radius);
        background: var(--fp-surface-muted);
        border: 1px solid var(--fp-border);
    }

    .fp-writing-diff-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
        margin-bottom: 0.4rem;
        font-size: 0.95rem;
    }

    .fp-writing-original {
        padding: 0.15rem 0.45rem;
        border-radius: 0.35rem;
        background: var(--fp-danger-soft);
        color: var(--fp-danger);
        text-decoration: line-through;
        font-weight: 600;
    }

    .fp-writing-correction {
        padding: 0.15rem 0.45rem;
        border-radius: 0.35rem;
        background: var(--fp-success-soft);
        color: var(--fp-success);
        font-weight: 600;
    }

    .fp-writing-tips-list {
        margin: 0;
        padding-left: 1.25rem;
        display: grid;
        gap: 0.45rem;
        color: var(--fp-text);
    }

    .fp-writing-status-error {
        padding: 0.75rem 0.95rem;
        border-radius: var(--fp-radius);
        background: var(--fp-danger-soft);
        border: 1px solid var(--fp-danger);
        color: var(--fp-text);
        font-size: 0.92rem;
    }
</style>

<div class="fp-stack" data-writing-tutor>
    <section class="fp-card fp-profile-header">
        <div>
            <span class="fp-badge fp-badge-accent" style="margin-bottom: 0.4rem;">Práctica con IA</span>
            <h1 class="fp-section-title" style="margin-bottom: 0.2rem;">Tutor de escritura IA</h1>
            <p class="fp-card-text" style="margin: 0;">
                Escribe un párrafo en inglés y recibe una versión corregida, explicaciones en español y consejos de vocabulario según tu nivel CEFR.
            </p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
                &larr; Lecciones
            </a>
        </div>
    </section>

    <section class="fp-card fp-stack">
        <div class="fp-grid fp-grid-2" style="align-items: end;">
            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="fp-writing-level">Nivel CEFR objetivo</label>
                <select class="fp-select" id="fp-writing-level" data-writing-level>
                    <?php foreach ($levels as $lvl): ?>
                        <option value="<?= View::e($lvl) ?>" <?= $selectedLevel === $lvl ? 'selected' : '' ?>>
                            <?= View::e($levelLabels[$lvl] ?? $lvl) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="fp-help-text" style="margin: 0;">
                La evaluación con IA está habilitada para tu cuenta (no necesitas configurar ninguna clave).
            </div>
        </div>

        <div>
            <p class="fp-label" style="margin-bottom: 0.45rem;">Temas sugeridos para este nivel (opcional)</p>
            <div class="fp-writing-prompts" data-writing-prompts role="group" aria-label="Temas sugeridos de escritura"></div>
        </div>

        <div class="fp-writing-selected-prompt" data-writing-selected-prompt hidden></div>

        <div class="fp-form-group" style="margin-bottom: 0;">
            <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 0.5rem; margin-bottom: 0.35rem;">
                <label class="fp-label" for="fp-writing-textarea" style="margin: 0;">Tu párrafo en inglés</label>
                <span class="fp-help-text" data-writing-counter style="margin: 0;">0 palabras</span>
            </div>
            <textarea
                class="fp-textarea"
                id="fp-writing-textarea"
                rows="6"
                maxlength="2500"
                placeholder="Write a short paragraph in English here..."
                data-writing-input
            ></textarea>
        </div>

        <div class="fp-actions" style="align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <button type="button" class="fp-btn fp-btn-primary" data-writing-submit>
                Corregir con IA
            </button>
            <button type="button" class="fp-btn fp-btn-secondary" data-writing-clear>
                Limpiar
            </button>
        </div>

        <div role="status" aria-live="polite" data-writing-status hidden></div>
    </section>

    <section class="fp-card fp-stack" data-writing-results hidden aria-live="polite">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <h2 class="fp-section-title" style="margin: 0;">Resultado de tu corrección</h2>
            <span class="fp-badge fp-badge-accent" data-writing-result-level></span>
        </div>

        <div>
            <h3 class="fp-label" style="margin-bottom: 0.35rem;">Resumen general</h3>
            <p class="fp-card-text" style="margin: 0;" data-writing-summary></p>
        </div>

        <div>
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.45rem;">
                <h3 class="fp-label" style="margin: 0;">Texto corregido</h3>
                <div class="fp-actions" style="gap: 0.45rem;">
                    <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-writing-speak hidden>
                        Escuchar
                    </button>
                    <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-writing-copy>
                        Copiar texto
                    </button>
                </div>
            </div>
            <div class="fp-writing-corrected-box" data-writing-corrected></div>
        </div>

        <div>
            <h3 class="fp-label" style="margin-bottom: 0.45rem;">Correcciones y explicaciones</h3>
            <div class="fp-writing-error-list" data-writing-errors></div>
        </div>

        <div>
            <h3 class="fp-label" style="margin-bottom: 0.45rem;">Consejos de vocabulario y estilo</h3>
            <ul class="fp-writing-tips-list" data-writing-tips></ul>
        </div>
    </section>
</div>
