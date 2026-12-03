<?php

declare(strict_types=1);

use App\Core\Feature;
use App\Core\View;

if (!Feature::enabled('lesson_notes')) {
    return;
}

$lessonSlug = is_array($lesson ?? null) ? (string) ($lesson['slug'] ?? '') : '';
?>
<details class="fp-card fp-notes-widget">
    <summary class="fp-collapsible-summary">
        <span>Mis notas de esta lección</span>
        <span class="fp-collapsible-hint">Guardadas en este dispositivo</span>
    </summary>

    <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--fp-border); display: flex; flex-direction: column; gap: 0.75rem;">
        <div>
            <label class="fp-label" for="fp-lesson-notes-input">
                Apuntes personales
            </label>
            <textarea
                id="fp-lesson-notes-input"
                class="fp-textarea"
                rows="4"
                data-lesson-notes
                data-lesson-slug="<?= View::e($lessonSlug) ?>"
                placeholder="Anota dudas, ejemplos propios o palabras clave de esta lección..."
                style="resize: vertical; min-height: 6rem;"
            ></textarea>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
            <span class="fp-help-text" data-lesson-notes-status aria-live="polite" style="margin: 0;">
                Guardado localmente
            </span>
            <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-lesson-notes-clear>
                Limpiar nota
            </button>
        </div>
    </div>
</details>
