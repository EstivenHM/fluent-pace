<?php

declare(strict_types=1);

use App\Core\View;

$cards = is_array($deck['cards'] ?? null) ? $deck['cards'] : [];
$counts = is_array($deck['counts'] ?? null) ? $deck['counts'] : ['total' => 0, 'review_later' => 0, 'mastered' => 0];
$activeFilter = $deck['active_filter'] ?? null;
$availableLevels = is_array($levels ?? null) ? $levels : ['A1', 'A2', 'B1', 'B2'];
$defaultLevel = (string) ($user['current_level'] ?? 'A1');

$payloadJson = json_encode(
    [
        'syncUrl' => View::url('/api/flashcards/sync'),
        'cards' => array_map(static function (array $card): array {
            return [
                'word' => (string) $card['word'],
                'translation_hint' => (string) $card['translation_hint'],
                'cefr_level' => (string) $card['cefr_level'],
                'status' => (string) $card['status'],
                'review_count' => (int) $card['review_count'],
            ];
        }, $cards),
    ],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <span class="fp-badge fp-badge-accent">Vocabulario personal</span>
            <h1 class="fp-section-title" style="margin-top: 0.45rem; margin-bottom: 0.2rem;">Mis Flashcards</h1>
            <p class="fp-card-text">
                Repasa las palabras guardadas de tus lecciones y toca cualquiera para escucharla en el diccionario.
            </p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
                &larr; Volver a lecciones
            </a>
        </div>
    </section>

    <section class="fp-grid fp-grid-3" aria-label="Resumen de flashcards">
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value" data-fc-count-review><?= View::e((int) $counts['review_later']) ?></span>
            <span class="fp-stat-label">Por repasar luego</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value" data-fc-count-mastered><?= View::e((int) $counts['mastered']) ?></span>
            <span class="fp-stat-label">Dominadas</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value" data-fc-count-total><?= View::e((int) $counts['total']) ?></span>
            <span class="fp-stat-label">Total en tu mazo</span>
        </article>
    </section>

    <div class="fp-actions" role="navigation" aria-label="Filtrar tarjetas">
        <a class="fp-btn fp-btn-sm <?= $activeFilter === null ? 'fp-btn-primary' : 'fp-btn-secondary' ?>" href="<?= View::e(View::url('/flashcards')) ?>">
            Todas
        </a>
        <a class="fp-btn fp-btn-sm <?= $activeFilter === 'review_later' ? 'fp-btn-primary' : 'fp-btn-secondary' ?>" href="<?= View::e(View::url('/flashcards?status=review_later')) ?>">
            Por repasar
        </a>
        <a class="fp-btn fp-btn-sm <?= $activeFilter === 'mastered' ? 'fp-btn-primary' : 'fp-btn-secondary' ?>" href="<?= View::e(View::url('/flashcards?status=mastered')) ?>">
            Dominadas
        </a>
    </div>

    <section class="fp-card fp-stack" data-flashcard-deck>
        <div class="fp-practice-topbar">
            <h2 class="fp-section-title" style="margin: 0;">Modo repaso</h2>
            <button type="button" class="fp-btn fp-btn-primary fp-btn-sm" data-fc-sync-btn hidden>
                Guardar cambios (0)
            </button>
        </div>

        <div data-fc-stage>
            <?php if ($cards === []): ?>
                <p class="fp-card-text">
                    Todavía no tienes tarjetas en esta vista. Practica una lección o agrega una palabra nueva abajo.
                </p>
            <?php endif; ?>
        </div>

        <p class="fp-help-text" data-fc-sync-status style="margin: 0;"></p>
    </section>

    <section class="fp-card" aria-labelledby="add-card-heading">
        <h2 class="fp-section-title" id="add-card-heading">Agregar palabra a tu mazo</h2>
        <form class="fp-grid fp-grid-3" data-fc-add-form style="align-items: end; margin-top: 0.75rem;">
            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="fc-word">Palabra en inglés</label>
                <input class="fp-input" type="text" id="fc-word" name="word" maxlength="100" placeholder="Ej. reliable" required>
            </div>
            <div class="fp-form-group" style="margin-bottom: 0;">
                <label class="fp-label" for="fc-hint">Significado / pista</label>
                <input class="fp-input" type="text" id="fc-hint" name="translation_hint" maxlength="255" placeholder="Ej. Confiable" required>
            </div>
            <div class="fp-actions" style="align-items: end;">
                <div style="flex: 1; min-width: 85px;">
                    <label class="fp-label" for="fc-level">Nivel</label>
                    <select class="fp-select" id="fc-level" name="cefr_level">
                        <?php foreach ($availableLevels as $lvl): ?>
                            <option value="<?= View::e($lvl) ?>" <?= $defaultLevel === $lvl ? 'selected' : '' ?>>
                                <?= View::e($lvl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="fp-btn fp-btn-primary">Agregar</button>
            </div>
        </form>
    </section>

    <?php if ($cards !== []): ?>
        <section class="fp-card fp-stack" aria-labelledby="saved-cards-heading">
            <h2 class="fp-section-title" id="saved-cards-heading" style="margin: 0;">Listado de vocabulario</h2>
            <div class="fp-grid fp-grid-2">
                <?php foreach ($cards as $card): ?>
                    <article class="fp-example-item" style="flex-direction: row; justify-content: space-between; align-items: center; gap: 0.75rem;">
                        <div>
                            <button
                                type="button"
                                class="fp-vocab-chip"
                                data-vocab-word="<?= View::e($card['word']) ?>"
                            >
                                <?= View::e($card['word']) ?>
                            </button>
                            <?php if (!empty($card['translation_hint'])): ?>
                                <p class="fp-card-text" style="margin-top: 0.35rem;"><?= View::e($card['translation_hint']) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="fp-badge <?= $card['status'] === 'mastered' ? 'fp-badge-accent' : 'fp-badge-streak' ?>">
                            <?= $card['status'] === 'mastered' ? 'Dominada' : 'Repasar' ?>
                        </span>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script type="application/json" id="fp-flashcards-payload"><?= $payloadJson ?: '{}' ?></script>
