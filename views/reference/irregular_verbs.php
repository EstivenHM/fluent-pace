<?php

declare(strict_types=1);

use App\Core\View;

/** @var array<string, array<string, string>> $topics */
/** @var string $activeTopic */
/** @var list<array<string, string>> $verbs */
$topics = $topics ?? [];
$activeTopic = $activeTopic ?? 'irregular-verbs';
$verbs = $verbs ?? [];
$verbsJson = json_encode(
    $verbs,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
if (!is_string($verbsJson)) {
    $verbsJson = '[]';
}
$totalVerbs = count($verbs);
?>

<nav class="fp-ref-nav" aria-label="Navegación de guías de referencia">
    <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/reference')) ?>">
        ← Todas las guías
    </a>
    <div class="fp-ref-tabs">
        <?php foreach ($topics as $slug => $topic): ?>
            <a
                class="fp-ref-tab<?= $slug === $activeTopic ? ' is-active' : '' ?>"
                href="<?= View::e(View::url('/reference/' . $slug)) ?>"
            >
                <?= View::e($topic['title'] ?? '') ?>
            </a>
        <?php endforeach; ?>
    </div>
</nav>

<section class="fp-section fp-ref-header">
    <span class="fp-badge fp-badge-accent"><?= View::e((string) $totalVerbs) ?> verbos frecuentes</span>
    <h1 class="fp-ref-title">Verbos irregulares + práctica rápida</h1>
    <p class="fp-section-subtitle">
        Practica al instante sin salir de esta página o filtra la tabla por texto y patrón de conjugación (A-A-A, A-B-B, A-B-C, A-B-A).
    </p>
</section>

<section class="fp-section">
    <div class="fp-card fp-iv-quiz" data-irregular-quiz>
        <div class="fp-iv-quiz-head">
            <div>
                <h2 class="fp-section-title">Práctica rápida</h2>
                <p class="fp-card-text">Escribe el <strong>Past Simple</strong> y el <strong>Past Participle</strong> del verbo mostrado.</p>
            </div>
            <div class="fp-iv-scores" aria-label="Marcador de práctica">
                <div class="fp-iv-score-pill">
                    <span class="fp-iv-score-label">Aciertos</span>
                    <strong class="fp-iv-score-val" data-iv-correct>0</strong>
                </div>
                <div class="fp-iv-score-pill">
                    <span class="fp-iv-score-label">Intentos</span>
                    <strong class="fp-iv-score-val" data-iv-attempts>0</strong>
                </div>
                <div class="fp-iv-score-pill">
                    <span class="fp-iv-score-label">Racha</span>
                    <strong class="fp-iv-score-val" data-iv-streak>0</strong>
                </div>
            </div>
        </div>

        <div class="fp-iv-prompt">
            <div class="fp-iv-prompt-main">
                <span class="fp-iv-prompt-label">Base Form (Infinitivo)</span>
                <strong class="fp-iv-base" data-iv-base>—</strong>
                <span class="fp-iv-meaning" data-iv-meaning></span>
            </div>
            <span class="fp-badge" data-iv-pattern>—</span>
        </div>

        <form class="fp-iv-form" data-iv-form autocomplete="off">
            <div class="fp-grid fp-grid-2">
                <div class="fp-form-group">
                    <label class="fp-label" for="fp-iv-past">Past Simple (V2)</label>
                    <input
                        id="fp-iv-past"
                        class="fp-input"
                        type="text"
                        name="past"
                        placeholder="Ej.: went"
                        spellcheck="false"
                        autocapitalize="none"
                        data-iv-past
                    >
                </div>
                <div class="fp-form-group">
                    <label class="fp-label" for="fp-iv-participle">Past Participle (V3)</label>
                    <input
                        id="fp-iv-participle"
                        class="fp-input"
                        type="text"
                        name="participle"
                        placeholder="Ej.: gone"
                        spellcheck="false"
                        autocapitalize="none"
                        data-iv-participle
                    >
                </div>
            </div>

            <div class="fp-iv-actions">
                <button type="submit" class="fp-btn fp-btn-primary" data-iv-check>Comprobar</button>
                <button type="button" class="fp-btn fp-btn-secondary" data-iv-next>Siguiente verbo</button>
                <button type="button" class="fp-btn fp-btn-ghost" data-iv-reveal>Ver respuesta</button>
                <button type="button" class="fp-btn fp-btn-ghost fp-btn-sm" data-iv-reset>Reiniciar marcador</button>
            </div>
        </form>

        <div class="fp-iv-feedback" data-iv-feedback role="status" aria-live="polite" hidden></div>
    </div>
</section>

<section class="fp-section">
    <div class="fp-ref-toolbar">
        <div class="fp-ref-search-wrap">
            <label class="fp-label" for="fp-verb-search">Buscar verbo (inglés o español)</label>
            <input
                id="fp-verb-search"
                class="fp-input"
                type="search"
                placeholder="Ej.: go, went, escribir, comprar..."
                data-verb-search
            >
        </div>
        <div class="fp-ref-filter-wrap">
            <span class="fp-label">Filtrar por patrón</span>
            <div class="fp-ref-filter-pills" role="group" aria-label="Filtrar verbos por patrón">
                <button type="button" class="fp-ref-pill is-active" data-pattern-filter="all">Todos</button>
                <button type="button" class="fp-ref-pill" data-pattern-filter="A-A-A">A-A-A</button>
                <button type="button" class="fp-ref-pill" data-pattern-filter="A-B-B">A-B-B</button>
                <button type="button" class="fp-ref-pill" data-pattern-filter="A-B-C">A-B-C</button>
                <button type="button" class="fp-ref-pill" data-pattern-filter="A-B-A">A-B-A</button>
            </div>
        </div>
    </div>

    <p class="fp-help-text fp-ref-count" data-verb-count>
        Mostrando <?= View::e((string) $totalVerbs) ?> de <?= View::e((string) $totalVerbs) ?> verbos.
    </p>

    <div class="fp-card fp-ref-table-card">
        <div class="fp-ref-table-wrap">
            <table class="fp-ref-table" data-verb-table>
                <thead>
                    <tr>
                        <th>Base Form</th>
                        <th>Past Simple (V2)</th>
                        <th>Past Participle (V3)</th>
                        <th>Español</th>
                        <th>Patrón</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($verbs as $verb): ?>
                        <?php
                        $searchBlob = strtolower(implode(' ', [
                            $verb['base'] ?? '',
                            $verb['past'] ?? '',
                            $verb['participle'] ?? '',
                            $verb['es'] ?? '',
                        ]));
                        ?>
                        <tr
                            data-verb-row
                            data-search="<?= View::e($searchBlob) ?>"
                            data-pattern="<?= View::e($verb['pattern'] ?? '') ?>"
                        >
                            <td><strong class="fp-ref-term"><?= View::e($verb['base'] ?? '') ?></strong></td>
                            <td><code><?= View::e($verb['past'] ?? '') ?></code></td>
                            <td><code><?= View::e($verb['participle'] ?? '') ?></code></td>
                            <td><?= View::e($verb['es'] ?? '') ?></td>
                            <td><span class="fp-badge"><?= View::e($verb['pattern'] ?? '') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="fp-ref-empty" data-verb-empty hidden>
            No se encontraron verbos que coincidan con tu búsqueda.
        </p>
    </div>
</section>

<script type="application/json" id="fp-irregular-verbs-data"><?= $verbsJson ?></script>
