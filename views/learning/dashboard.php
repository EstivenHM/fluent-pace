<?php

declare(strict_types=1);

use App\Core\View;

$totalLessons = (int) ($catalog['total_lessons'] ?? 0);
$completedLessons = (int) ($catalog['completed_lessons'] ?? 0);
$globalPercent = $totalLessons > 0 ? (int) round(($completedLessons / $totalLessons) * 100) : 0;
$currentLevel = (string) ($user['current_level'] ?? 'A1');
$currentStreak = (int) ($streak['current_streak'] ?? 0);
$levels = is_array($catalog['levels'] ?? null) ? $catalog['levels'] : [];
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <div class="fp-actions" style="align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                <span class="fp-badge">Tu nivel: <?= View::e($currentLevel) ?></span>
                <span class="fp-badge fp-badge-streak">Racha: <?= View::e($currentStreak) ?> días</span>
            </div>
            <h1 class="fp-section-title" style="margin-bottom: 0.25rem;">
                Hola, <?= View::e($user['display_name'] ?? 'Estudiante') ?>
            </h1>
            <p class="fp-card-text">
                Elige una lección para repasar la explicación y practicar sin límite de tiempo.
            </p>
        </div>

        <div style="min-width: 210px;">
            <div style="display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 0.35rem;">
                <span>Progreso total</span>
                <strong><?= View::e($completedLessons) ?> / <?= View::e($totalLessons) ?> (<?= View::e($globalPercent) ?>%)</strong>
            </div>
            <div class="fp-progress-track" aria-label="Progreso total de lecciones">
                <div class="fp-progress-fill" style="width: <?= View::e($globalPercent) ?>%;"></div>
            </div>
        </div>
    </section>

    <nav class="fp-actions" aria-label="Saltar a nivel CEFR">
        <?php foreach ($levels as $levelGroup): ?>
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="#level-<?= View::e($levelGroup['code']) ?>">
                <?= View::e($levelGroup['code']) ?> &middot; <?= View::e($levelGroup['name']) ?>
                (<?= View::e($levelGroup['completed']) ?>/<?= View::e($levelGroup['total']) ?>)
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($totalLessons === 0): ?>
        <section class="fp-card">
            <h2 class="fp-section-title">Aún no hay lecciones publicadas</h2>
            <p class="fp-card-text">
                Importa el archivo semilla <code>database/seeds/initial_lessons.sql</code> en tu base de datos MySQL para cargar las primeras 8 lecciones (A1–B2).
            </p>
        </section>
    <?php else: ?>
        <?php foreach ($levels as $levelGroup): ?>
            <section class="fp-stack" id="level-<?= View::e($levelGroup['code']) ?>" aria-labelledby="heading-<?= View::e($levelGroup['code']) ?>">
                <div class="fp-profile-header">
                    <div>
                        <div class="fp-actions" style="align-items: center; gap: 0.5rem;">
                            <span class="fp-level-code"><?= View::e($levelGroup['code']) ?></span>
                            <h2 class="fp-section-title" id="heading-<?= View::e($levelGroup['code']) ?>" style="margin: 0;">
                                <?= View::e($levelGroup['name']) ?>
                            </h2>
                        </div>
                        <p class="fp-section-subtitle" style="margin-top: 0.35rem; margin-bottom: 0;">
                            <?= View::e($levelGroup['description']) ?>
                        </p>
                    </div>
                    <div class="fp-actions" style="align-items: center; gap: 0.5rem;">
                        <span class="fp-badge fp-badge-accent">
                            <?= View::e($levelGroup['completed']) ?> / <?= View::e($levelGroup['total']) ?> completadas
                        </span>
                        <?php if ($levelGroup['total'] > 0): ?>
                            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/levels/' . $levelGroup['code'])) ?>">
                                Ver lista general &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($levelGroup['lessons'] === []): ?>
                    <p class="fp-card-text">No hay lecciones disponibles en este nivel todavía.</p>
                <?php else: ?>
                    <div class="fp-grid fp-grid-3">
                        <?php foreach ($levelGroup['lessons'] as $item): ?>
                            <?php
                            $isDone = !empty($item['is_completed']);
                            $attempts = (int) ($item['attempts_count'] ?? 0);
                            $bestScore = (int) ($item['best_score'] ?? 0);
                            ?>
                            <article class="fp-card" style="display: flex; flex-direction: column; justify-content: space-between; gap: 1rem;">
                                <div>
                                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                                        <span class="fp-help-text" style="margin: 0;">Lección <?= View::e($item['sort_order']) ?></span>
                                        <?php if ($isDone): ?>
                                            <span class="fp-badge fp-badge-accent">Completada &bull; <?= View::e($bestScore) ?>%</span>
                                        <?php elseif ($attempts > 0): ?>
                                            <span class="fp-badge fp-badge-streak">En progreso &bull; Mejor: <?= View::e($bestScore) ?>%</span>
                                        <?php else: ?>
                                            <span class="fp-badge">Nueva</span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="fp-card-title" style="margin-top: 0;"><?= View::e($item['title']) ?></h3>
                                    <p class="fp-card-text"><?= View::e($item['summary']) ?></p>
                                </div>

                                <div>
                                    <a class="fp-btn <?= $isDone ? 'fp-btn-secondary' : 'fp-btn-primary' ?> fp-btn-sm" href="<?= View::e(View::url('/lessons/' . $item['slug'])) ?>">
                                        <?= $isDone ? 'Repasar lección' : 'Comenzar lección' ?>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($levelGroup['has_more'])): ?>
                        <div class="fp-level-more">
                            <span class="fp-pagination-info">
                                Mostrando 3 de <?= View::e($levelGroup['total']) ?> clases del bloque <?= View::e($levelGroup['code']) ?>.
                            </span>
                            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/levels/' . $levelGroup['code'])) ?>">
                                Ver todas las clases de <?= View::e($levelGroup['code']) ?> (<?= View::e($levelGroup['total']) ?>) &rarr;
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
