<?php

declare(strict_types=1);

use App\Core\View;

/** @var array<string, array<string, string>> $topics */
/** @var string $activeTopic */
/** @var list<array<string, string>> $timeRules */
/** @var list<array<string, string>> $placeRules */
/** @var list<array<string, string>> $exceptions */
$topics = $topics ?? [];
$activeTopic = $activeTopic ?? 'prepositions';
$timeRules = $timeRules ?? [];
$placeRules = $placeRules ?? [];
$exceptions = $exceptions ?? [];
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
    <span class="fp-badge">Tiempo y lugar</span>
    <h1 class="fp-ref-title">Preposiciones: in, on, at</h1>
    <p class="fp-section-subtitle">
        Regla de la pirámide: <strong>IN</strong> es lo más general o cerrado, <strong>ON</strong> es intermedio (días y superficies) y <strong>AT</strong> es lo más específico (horas y puntos exactos).
    </p>
</section>

<section class="fp-section">
    <div class="fp-grid fp-grid-3 fp-prep-pyramid">
        <article class="fp-card fp-prep-card">
            <span class="fp-prep-tag is-in">IN</span>
            <h2 class="fp-card-title">General / Dentro de</h2>
            <p class="fp-card-text">Años, meses, estaciones, ciudades, países y espacios cerrados.</p>
        </article>
        <article class="fp-card fp-prep-card">
            <span class="fp-prep-tag is-on">ON</span>
            <h2 class="fp-card-title">Específico / Superficie</h2>
            <p class="fp-card-text">Días de la semana, fechas completas, calles, superficies y transporte público.</p>
        </article>
        <article class="fp-card fp-prep-card">
            <span class="fp-prep-tag is-at">AT</span>
            <h2 class="fp-card-title">Exacto / Punto concreto</h2>
            <p class="fp-card-text">Horas del reloj, momentos puntuales, direcciones con número y eventos.</p>
        </article>
    </div>
</section>

<section class="fp-section">
    <h2 class="fp-section-title">Preposiciones de tiempo</h2>
    <div class="fp-card fp-ref-table-card">
        <div class="fp-ref-table-wrap">
            <table class="fp-ref-table">
                <thead>
                    <tr>
                        <th>Preposición</th>
                        <th>Cuándo se usa</th>
                        <th>Ejemplos clave</th>
                        <th>En contexto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($timeRules as $rule): ?>
                        <tr>
                            <td>
                                <strong class="fp-ref-term"><?= View::e($rule['prep'] ?? '') ?></strong>
                                <span class="fp-ref-sub"><?= View::e($rule['scope'] ?? '') ?></span>
                            </td>
                            <td><?= View::e($rule['uses'] ?? '') ?></td>
                            <td><code><?= View::e($rule['examples'] ?? '') ?></code></td>
                            <td class="fp-ref-example-en"><?= View::e($rule['sentence'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="fp-section">
    <h2 class="fp-section-title">Preposiciones de lugar</h2>
    <div class="fp-card fp-ref-table-card">
        <div class="fp-ref-table-wrap">
            <table class="fp-ref-table">
                <thead>
                    <tr>
                        <th>Preposición</th>
                        <th>Cuándo se usa</th>
                        <th>Ejemplos clave</th>
                        <th>En contexto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($placeRules as $rule): ?>
                        <tr>
                            <td>
                                <strong class="fp-ref-term"><?= View::e($rule['prep'] ?? '') ?></strong>
                                <span class="fp-ref-sub"><?= View::e($rule['scope'] ?? '') ?></span>
                            </td>
                            <td><?= View::e($rule['uses'] ?? '') ?></td>
                            <td><code><?= View::e($rule['examples'] ?? '') ?></code></td>
                            <td class="fp-ref-example-en"><?= View::e($rule['sentence'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="fp-section">
    <h2 class="fp-section-title">Excepciones y contrastes frecuentes</h2>
    <div class="fp-grid fp-grid-2">
        <?php foreach ($exceptions as $item): ?>
            <article class="fp-card fp-ref-tip">
                <h3 class="fp-card-title"><?= View::e($item['contrast'] ?? '') ?></h3>
                <p class="fp-card-text"><?= View::e($item['note'] ?? '') ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
