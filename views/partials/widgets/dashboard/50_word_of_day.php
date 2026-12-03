<?php

declare(strict_types=1);

use App\Core\View;

$wordData = is_array($widgets['word_of_day'] ?? null) ? $widgets['word_of_day'] : null;
$word = trim((string) ($wordData['word'] ?? ''));

if ($word === '') {
    return;
}

$meaning = trim((string) ($wordData['meaning'] ?? ''));
$example = trim((string) ($wordData['example'] ?? ''));
$level = trim((string) ($wordData['level'] ?? ''));
?>
<section
    class="fp-card"
    aria-label="Palabra del día"
    style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.85rem; padding: 1rem 1.2rem;"
>
    <div style="display: flex; flex-direction: column; gap: 0.3rem; min-width: 0; flex: 1 1 240px;">
        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.45rem;">
            <span class="fp-badge fp-badge-accent">Palabra del día</span>
            <?php if ($level !== ''): ?>
                <span class="fp-badge">Nivel <?= View::e($level) ?></span>
            <?php endif; ?>
        </div>

        <div style="display: flex; align-items: baseline; flex-wrap: wrap; gap: 0.5rem;">
            <strong style="font-size: 1.15rem; color: var(--fp-text);">
                <?= View::e($word) ?>
            </strong>
            <?php if ($meaning !== ''): ?>
                <span class="fp-card-text" style="margin: 0; color: var(--fp-muted);">
                    &mdash; <?= View::e($meaning) ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($example !== ''): ?>
            <p class="fp-help-text" style="margin: 0; font-style: italic;">
                &ldquo;<?= View::e($example) ?>&rdquo;
            </p>
        <?php endif; ?>
    </div>

    <div class="fp-actions" style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin: 0;">
        <button
            type="button"
            class="fp-btn fp-btn-secondary fp-btn-sm fp-speak-btn"
            data-speak-text="<?= View::e($word) ?>"
            aria-label="Escuchar: <?= View::e($word) ?>"
        >
            <span aria-hidden="true">&#128266;</span> Escuchar
        </button>
        <button
            type="button"
            class="fp-btn fp-btn-secondary fp-btn-sm"
            data-vocab-word="<?= View::e($word) ?>"
        >
            Ver en diccionario
        </button>
    </div>
</section>
