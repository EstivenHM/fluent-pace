<?php

declare(strict_types=1);

use App\Core\View;

$cards = is_array($deck['cards'] ?? null) ? $deck['cards'] : [];
$counts = is_array($deck['counts'] ?? null) ? $deck['counts'] : ['total' => 0, 'review_later' => 0, 'mastered' => 0];
$activeFilter = $deck['active_filter'] ?? null;
$srsEnabled = !empty($srsEnabled) || !empty($deck['srs_enabled']);
$dueCount = (int) ($deck['due_count'] ?? ($counts['due'] ?? 0));
$availableLevels = is_array($levels ?? null) ? $levels : ['A1', 'A2', 'B1', 'B2'];
$defaultLevel = (string) ($user['current_level'] ?? 'A1');

$payloadJson = json_encode(
    [
        'syncUrl' => View::url('/api/flashcards/sync'),
        'srsEnabled' => $srsEnabled,
        'cards' => array_map(static function (array $card) use ($srsEnabled): array {
            $entry = [
                'word' => (string) $card['word'],
                'translation_hint' => (string) $card['translation_hint'],
                'cefr_level' => (string) $card['cefr_level'],
                'status' => (string) $card['status'],
                'review_count' => (int) $card['review_count'],
            ];

            if ($srsEnabled) {
                $entry['ease_factor'] = isset($card['ease_factor']) ? (float) $card['ease_factor'] : 2.50;
                $entry['interval_days'] = isset($card['interval_days']) ? (int) $card['interval_days'] : 0;
                $entry['next_review_at'] = isset($card['next_review_at']) && $card['next_review_at'] !== null
                    ? (string) $card['next_review_at']
                    : null;
                $entry['is_due'] = !isset($card['is_due']) || (int) $card['is_due'] === 1;
            }

            return $entry;
        }, $cards),
    ],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <div class="fp-metric-pills" style="margin-bottom: 0.4rem;">
                <?php if ($srsEnabled): ?>
                    <span class="fp-badge fp-badge-streak">
                        Para hoy: <strong data-fc-count-due><?= View::e($dueCount) ?></strong>
                    </span>
                <?php endif; ?>
                <span class="fp-badge fp-badge-streak">
                    Por repasar: <strong data-fc-count-review><?= View::e((int) $counts['review_later']) ?></strong>
                </span>
                <span class="fp-badge fp-badge-accent">
                    Dominadas: <strong data-fc-count-mastered><?= View::e((int) $counts['mastered']) ?></strong>
                </span>
                <span class="fp-badge">
                    Total: <strong data-fc-count-total><?= View::e((int) $counts['total']) ?></strong>
                </span>
            </div>
            <h1 class="fp-section-title" style="margin-bottom: 0.15rem;">Mis Flashcards</h1>
            <p class="fp-card-text">
                Toca una tarjeta para descubrir su significado o abre el diccionario para escucharla.
            </p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
                &larr; Lecciones
            </a>
        </div>
    </section>

    <section class="fp-card fp-stack" data-flashcard-deck>
        <div class="fp-topbar-row">
            <div class="fp-filter-pills" role="navigation" aria-label="Filtrar tarjetas">
                <a class="fp-pill-link <?= $activeFilter === null ? 'is-active' : '' ?>" href="<?= View::e(View::url('/flashcards')) ?>">
                    Todas
                </a>
                <a class="fp-pill-link <?= $activeFilter === 'review_later' ? 'is-active' : '' ?>" href="<?= View::e(View::url('/flashcards?status=review_later')) ?>">
                    Por repasar
                </a>
                <a class="fp-pill-link <?= $activeFilter === 'mastered' ? 'is-active' : '' ?>" href="<?= View::e(View::url('/flashcards?status=mastered')) ?>">
                    Dominadas
                </a>
            </div>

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

    <details class="fp-card fp-collapsible" <?= $cards === [] ? 'open' : '' ?>>
        <summary class="fp-collapsible-summary">
            <span>+ Agregar palabra nueva a tu mazo</span>
            <span class="fp-collapsible-hint">Opcional</span>
        </summary>

        <form class="fp-grid fp-grid-3" data-fc-add-form style="align-items: end; margin-top: 1rem;">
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
    </details>

    <?php if ($cards !== []): ?>
        <details class="fp-card fp-collapsible">
            <summary class="fp-collapsible-summary">
                <span>Ver lista completa de vocabulario (<?= View::e(count($cards)) ?>)</span>
                <span class="fp-collapsible-hint">Toca para expandir</span>
            </summary>

            <div class="fp-grid fp-grid-2" style="margin-top: 1rem;">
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
                            <?php if ($srsEnabled && !empty($card['next_review_at'])): ?>
                                <p class="fp-help-text" style="margin: 0.25rem 0 0;">
                                    Próximo repaso: <?= View::e((string) $card['next_review_at']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <span class="fp-badge <?= $card['status'] === 'mastered' ? 'fp-badge-accent' : 'fp-badge-streak' ?>">
                            <?= $card['status'] === 'mastered' ? 'Dominada' : 'Repasar' ?>
                        </span>
                    </article>
                <?php endforeach; ?>
            </div>
        </details>
    <?php endif; ?>
</div>

<script type="application/json" id="fp-flashcards-payload"><?= $payloadJson ?: '{}' ?></script>
