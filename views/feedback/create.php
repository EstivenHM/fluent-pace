<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

$oldValues = is_array($old ?? null) ? $old : [];
$selectedCategory = (string) ($categoryPrefill ?? $oldValues['category'] ?? 'suggestion');
$exerciseKeyValue = trim((string) ($exercisePrefill ?? $oldValues['exercise_key'] ?? ''));
$categoryLabels = is_array($categories ?? null) ? $categories : [];
$statusLabelsMap = is_array($statusLabels ?? null) ? $statusLabels : [];
$historyItems = is_array($history ?? null) ? $history : [];
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <span class="fp-badge fp-badge-accent">Tu opinión importa</span>
            <h1 class="fp-section-title" style="margin-top: 0.45rem; margin-bottom: 0.2rem;">
                Buzón de Feedback
            </h1>
            <p class="fp-card-text">
                Reporta errores de contenido, problemas técnicos o ideas para nuevas lecciones.
            </p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
                &larr; Volver a lecciones
            </a>
        </div>
    </section>

    <div class="fp-grid fp-grid-2">
        <section class="fp-card" aria-labelledby="feedback-form-title">
            <h2 class="fp-section-title" id="feedback-form-title">Enviar mensaje</h2>
            <form method="post" action="<?= View::e(View::url('/feedback')) ?>" style="margin-top: 1rem;">
                <?= Csrf::field() ?>

                <div class="fp-form-group">
                    <label class="fp-label" for="fb-category">Categoría</label>
                    <select class="fp-select" id="fb-category" name="category">
                        <?php foreach ($categoryLabels as $key => $label): ?>
                            <option value="<?= View::e($key) ?>" <?= $selectedCategory === $key ? 'selected' : '' ?>>
                                <?= View::e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fp-form-group">
                    <label class="fp-label" for="fb-subject">Asunto</label>
                    <input
                        class="fp-input"
                        type="text"
                        id="fb-subject"
                        name="subject"
                        value="<?= View::e($oldValues['subject'] ?? '') ?>"
                        minlength="3"
                        maxlength="150"
                        placeholder="Ej. Sugerencia sobre explicación de Phrasal Verbs"
                        required
                    >
                </div>

                <div class="fp-form-group">
                    <label class="fp-label" for="fb-lesson">Lección relacionada (opcional)</label>
                    <input
                        class="fp-input"
                        type="text"
                        id="fb-lesson"
                        name="lesson_reference"
                        value="<?= View::e($lessonPrefill ?? '') ?>"
                        maxlength="120"
                        placeholder="Ej. a1-present-simple-daily-routines"
                    >
                </div>

                <input type="hidden" name="exercise_key" value="<?= View::e($exerciseKeyValue) ?>">
                <?php if ($exerciseKeyValue !== ''): ?>
                    <div class="fp-form-group" style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span class="fp-badge fp-badge-accent">Ejercicio: <?= View::e($exerciseKeyValue) ?></span>
                        <span class="fp-help-text" style="margin: 0;">Se adjuntará automáticamente la referencia del ejercicio reportado.</span>
                    </div>
                <?php endif; ?>

                <div class="fp-form-group">
                    <label class="fp-label" for="fb-message">Mensaje</label>
                    <textarea
                        class="fp-textarea"
                        id="fb-message"
                        name="message"
                        rows="5"
                        minlength="10"
                        maxlength="2000"
                        placeholder="Cuéntanos con detalle qué encontraste o qué te gustaría ver..."
                        required
                    ><?= View::e($oldValues['message'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="fp-btn fp-btn-primary">Enviar feedback</button>
            </form>
        </section>

        <section class="fp-card fp-stack" aria-labelledby="feedback-history-title">
            <h2 class="fp-section-title" id="feedback-history-title" style="margin: 0;">Tus envíos recientes</h2>
            <?php if ($historyItems === []): ?>
                <p class="fp-card-text">Aún no has enviado mensajes de feedback.</p>
            <?php else: ?>
                <div class="fp-stack" style="gap: 0.75rem;">
                    <?php foreach ($historyItems as $item): ?>
                        <?php $st = (string) ($item['status'] ?? 'pending'); ?>
                        <article class="fp-example-item">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                                <strong><?= View::e($item['subject']) ?></strong>
                                <span class="fp-badge <?= $st === 'resolved' ? 'fp-badge-accent' : ($st === 'pending' ? 'fp-badge-streak' : '') ?>">
                                    <?= View::e($statusLabelsMap[$st] ?? $st) ?>
                                </span>
                            </div>
                            <span><?= View::e($categoryLabels[$item['category']] ?? $item['category']) ?> &bull; <?= View::e(date('d/m/Y', strtotime((string) $item['created_at']))) ?></span>
                            <p class="fp-card-text" style="margin-top: 0.25rem;"><?= View::e($item['message']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
