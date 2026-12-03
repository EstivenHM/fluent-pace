<?php

declare(strict_types=1);

use App\Core\View;

/** @var array<string, array<string, string>> $topics */
/** @var string $activeTopic */
/** @var list<array<string, mixed>> $phrasalGroups */
$topics = $topics ?? [];
$activeTopic = $activeTopic ?? 'phrasal-verbs';
$phrasalGroups = $phrasalGroups ?? [];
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
    <span class="fp-badge fp-badge-accent">32 phrasal verbs clave</span>
    <h1 class="fp-ref-title">Phrasal Verbs frecuentes</h1>
    <p class="fp-section-subtitle">
        Los phrasal verbs combinan un verbo con una partícula y cambian su significado original. Están agrupados por situaciones reales para recordarlos mejor.
    </p>
</section>

<section class="fp-section">
    <div class="fp-card fp-ref-tip">
        <h2 class="fp-card-title">¿Separable o inseparable?</h2>
        <p class="fp-card-text">
            En un phrasal verb <strong>separable</strong> puedes poner el objeto en medio (<em>turn off the light</em> / <em>turn the light off</em>). Si usas un pronombre (<em>it, them, me</em>), <strong>siempre va en medio</strong>: <em>turn it off</em> (nunca <em>turn off it</em>). Los <strong>inseparables</strong> siempre mantienen sus palabras juntas (<em>look after her</em>).
        </p>
    </div>
</section>

<?php foreach ($phrasalGroups as $group): ?>
    <section class="fp-section">
        <h2 class="fp-section-title"><?= View::e((string) ($group['category'] ?? '')) ?></h2>
        <div class="fp-card fp-ref-table-card">
            <div class="fp-ref-table-wrap">
                <table class="fp-ref-table">
                    <thead>
                        <tr>
                            <th>Phrasal Verb</th>
                            <th>Significado (ES)</th>
                            <th>Tipo</th>
                            <th>Ejemplo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($group['items'] ?? []) as $item): ?>
                            <?php $isSeparable = (($item['type'] ?? '') === 'Separable'); ?>
                            <tr>
                                <td><strong class="fp-ref-term"><?= View::e((string) ($item['verb'] ?? '')) ?></strong></td>
                                <td><?= View::e((string) ($item['es'] ?? '')) ?></td>
                                <td>
                                    <span class="fp-badge<?= $isSeparable ? ' fp-badge-accent' : '' ?>">
                                        <?= View::e((string) ($item['type'] ?? '')) ?>
                                    </span>
                                </td>
                                <td>
                                    <p class="fp-ref-example-en"><?= View::e((string) ($item['en'] ?? '')) ?></p>
                                    <p class="fp-ref-example-es"><?= View::e((string) ($item['tr'] ?? '')) ?></p>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php endforeach; ?>
