<?php

declare(strict_types=1);

use App\Core\View;

$stories = is_array($stories ?? null) ? $stories : [];
$activeLevel = isset($activeLevel) && is_string($activeLevel) && $activeLevel !== '' ? $activeLevel : null;
$allowedLevels = is_array($allowedLevels ?? null) ? $allowedLevels : ['A1', 'A2', 'B1', 'B2'];
$levelMeta = is_array($levelMeta ?? null) ? $levelMeta : [];
?>
<style>
.fp-stories-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1rem;
}

.fp-story-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 0.85rem;
    padding: 1.25rem;
    border-radius: var(--fp-radius);
    border: 1px solid var(--fp-border);
    background-color: var(--fp-surface);
    box-shadow: var(--fp-shadow-sm);
    transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
}

.fp-story-card:hover {
    border-color: var(--fp-primary);
    transform: translateY(-2px);
    box-shadow: var(--fp-shadow-md);
}

.fp-story-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

.fp-story-card-title {
    margin: 0.35rem 0 0.4rem;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--fp-text);
    line-height: 1.3;
}

.fp-story-card-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.84rem;
    color: var(--fp-text-muted);
}

.fp-stories-empty {
    text-align: center;
    padding: 2.25rem 1.25rem;
}

.fp-stories-empty-icon {
    font-size: 2rem;
    line-height: 1;
    margin-bottom: 0.5rem;
}
</style>

<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <h1 class="fp-section-title" style="margin: 0 0 0.35rem;">Historias graduadas</h1>
            <p class="fp-card-text" style="margin: 0;">
                Lee relatos adaptados a tu nivel CEFR, toca cualquier palabra en inglés para consultar el diccionario,
                escucha cada párrafo y pon a prueba tu comprensión.
            </p>
        </div>

        <nav class="fp-level-switcher" aria-label="Filtrar historias por nivel CEFR">
            <a
                class="fp-pill-link <?= $activeLevel === null ? 'is-active' : '' ?>"
                href="<?= View::e(View::url('/stories')) ?>"
                <?= $activeLevel === null ? 'aria-current="page"' : '' ?>
            >
                Todos
            </a>
            <?php foreach ($allowedLevels as $lvlCode): ?>
                <a
                    class="fp-pill-link <?= $activeLevel === $lvlCode ? 'is-active' : '' ?>"
                    href="<?= View::e(View::url('/stories?level=' . $lvlCode)) ?>"
                    <?= $activeLevel === $lvlCode ? 'aria-current="page"' : '' ?>
                >
                    <?= View::e($lvlCode) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </section>

    <?php if ($activeLevel !== null && isset($levelMeta[$activeLevel])): ?>
        <p class="fp-help-text" style="margin: 0;">
            Mostrando historias del nivel <strong><?= View::e($activeLevel) ?> · <?= View::e($levelMeta[$activeLevel]['name'] ?? '') ?></strong>
            (<?= View::e(count($stories)) ?> <?= count($stories) === 1 ? 'historia' : 'historias' ?>).
        </p>
    <?php endif; ?>

    <?php if ($stories === []): ?>
        <section class="fp-card fp-stories-empty">
            <div class="fp-stories-empty-icon" aria-hidden="true">&#128214;</div>
            <h2 class="fp-section-title" style="margin: 0 0 0.45rem; font-size: 1.15rem;">
                <?php if ($activeLevel !== null): ?>
                    Aún no hay historias publicadas para el nivel <?= View::e($activeLevel) ?>
                <?php else: ?>
                    Todavía no hay historias graduadas publicadas
                <?php endif; ?>
            </h2>
            <p class="fp-card-text" style="max-width: 480px; margin: 0 auto 1.25rem;">
                <?php if ($activeLevel !== null): ?>
                    Prueba explorar otro nivel CEFR o vuelve más adelante cuando se publiquen nuevas lecturas.
                <?php else: ?>
                    Pronto encontrarás lecturas cortas con audio y ejercicios de comprensión para reforzar tu inglés.
                <?php endif; ?>
            </p>
            <div class="fp-actions" style="justify-content: center;">
                <?php if ($activeLevel !== null): ?>
                    <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/stories')) ?>">
                        Ver todos los niveles
                    </a>
                <?php endif; ?>
                <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/dashboard')) ?>">
                    Volver a Mis lecciones
                </a>
            </div>
        </section>
    <?php else: ?>
        <div class="fp-stories-grid" aria-label="Catálogo de historias graduadas">
            <?php foreach ($stories as $item): ?>
                <?php
                $lvl = (string) ($item['cefr_level'] ?? 'A1');
                $exercisesCount = (int) ($item['exercises_count'] ?? 0);
                $wordCount = (int) ($item['word_count'] ?? 0);
                $storyUrl = View::url('/stories/' . (string) $item['slug']);
                ?>
                <article class="fp-story-card">
                    <div>
                        <div class="fp-story-card-head">
                            <span class="fp-badge"><?= View::e($lvl) ?></span>
                            <?php if ($exercisesCount > 0): ?>
                                <span class="fp-help-text" style="margin: 0;">
                                    <?= View::e($exercisesCount) ?> <?= $exercisesCount === 1 ? 'ejercicio' : 'ejercicios' ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h2 class="fp-story-card-title"><?= View::e($item['title']) ?></h2>
                        <p class="fp-card-text" style="margin: 0;"><?= View::e($item['summary']) ?></p>
                    </div>

                    <div class="fp-stack" style="gap: 0.75rem;">
                        <?php if ($wordCount > 0): ?>
                            <div class="fp-story-card-meta">
                                <span>Lectura con audio y diccionario</span>
                            </div>
                        <?php endif; ?>

                        <a class="fp-btn fp-btn-primary fp-btn-full" href="<?= View::e($storyUrl) ?>">
                            Leer historia &rarr;
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
