<?php

declare(strict_types=1);

use App\Core\View;

/** @var array<string, array<string, string>> $topics */
/** @var string $activeTopic */
/** @var list<array<string, mixed>> $tenseGroups */
$topics = $topics ?? [];
$activeTopic = $activeTopic ?? 'tenses';
$tenseGroups = $tenseGroups ?? [];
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
    <span class="fp-badge">12 tiempos clave</span>
    <h1 class="fp-ref-title">Tiempos verbales del inglés</h1>
    <p class="fp-section-subtitle">
        Guía compacta con estructura afirmativa (<code>+</code>), negativa (<code>-</code>) e interrogativa (<code>?</code>), usos principales y palabras señal.
    </p>
    <div class="fp-ref-anchors">
        <?php foreach ($tenseGroups as $group): ?>
            <a class="fp-btn fp-btn-ghost fp-btn-sm" href="#tense-<?= View::e((string) ($group['id'] ?? '')) ?>">
                <?= View::e((string) ($group['label'] ?? '')) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php foreach ($tenseGroups as $group): ?>
    <section class="fp-section" id="tense-<?= View::e((string) ($group['id'] ?? '')) ?>">
        <h2 class="fp-section-title"><?= View::e((string) ($group['label'] ?? '')) ?></h2>
        <div class="fp-card fp-ref-table-card">
            <div class="fp-ref-table-wrap">
                <table class="fp-ref-table">
                    <thead>
                        <tr>
                            <th>Tiempo verbal</th>
                            <th>Estructura</th>
                            <th>Cuándo se usa y señales</th>
                            <th>Ejemplo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($group['items'] ?? []) as $item): ?>
                            <tr>
                                <td>
                                    <strong class="fp-ref-term"><?= View::e((string) ($item['name'] ?? '')) ?></strong>
                                    <span class="fp-ref-sub"><?= View::e((string) ($item['es'] ?? '')) ?></span>
                                </td>
                                <td>
                                    <ul class="fp-ref-formulas">
                                        <li><span class="fp-ref-sign is-pos">+</span> <code><?= View::e((string) ($item['affirmative'] ?? '')) ?></code></li>
                                        <li><span class="fp-ref-sign is-neg">-</span> <code><?= View::e((string) ($item['negative'] ?? '')) ?></code></li>
                                        <li><span class="fp-ref-sign is-q">?</span> <code><?= View::e((string) ($item['question'] ?? '')) ?></code></li>
                                    </ul>
                                </td>
                                <td>
                                    <p class="fp-ref-cell-text"><?= View::e((string) ($item['use'] ?? '')) ?></p>
                                    <span class="fp-ref-markers">
                                        <strong>Señales:</strong> <?= View::e((string) ($item['markers'] ?? '')) ?>
                                    </span>
                                </td>
                                <td>
                                    <p class="fp-ref-example-en"><?= View::e((string) ($item['exampleEn'] ?? '')) ?></p>
                                    <p class="fp-ref-example-es"><?= View::e((string) ($item['exampleEs'] ?? '')) ?></p>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php endforeach; ?>

<section class="fp-section">
    <div class="fp-card fp-ref-tip">
        <h2 class="fp-card-title">Tip rápido: <code>will</code> vs. <code>be going to</code></h2>
        <p class="fp-card-text">
            Usa <strong>will</strong> para decisiones espontáneas o promesas (<em>I'll answer the phone</em>).
            Usa <strong>be going to + V</strong> para planes ya decididos o predicciones con evidencia visible (<em>Look at those clouds, it's going to rain</em>).
        </p>
    </div>
</section>
