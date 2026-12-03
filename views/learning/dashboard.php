<?php

declare(strict_types=1);

use App\Core\View;

$totalLessons = (int) ($catalog['total_lessons'] ?? 0);
$completedLessons = (int) ($catalog['completed_lessons'] ?? 0);
$globalPercent = $totalLessons > 0 ? (int) round(($completedLessons / $totalLessons) * 100) : 0;
$currentLevel = (string) ($user['current_level'] ?? 'A1');
$currentStreak = (int) ($streak['current_streak'] ?? 0);
$levels = is_array($catalog['levels'] ?? null) ? $catalog['levels'] : [];

if (!isset($levels[$currentLevel]) && $levels !== []) {
    $currentLevel = (string) array_key_first($levels);
}

// Pick the best next lesson so the student has one clear primary action
$recommendedLesson = null;
if (isset($levels[$currentLevel]['lessons']) && is_array($levels[$currentLevel]['lessons'])) {
    foreach ($levels[$currentLevel]['lessons'] as $candidate) {
        if (empty($candidate['is_completed'])) {
            $recommendedLesson = $candidate;
            break;
        }
    }
}
if ($recommendedLesson === null) {
    foreach ($levels as $group) {
        foreach ($group['lessons'] as $candidate) {
            if (empty($candidate['is_completed'])) {
                $recommendedLesson = $candidate;
                break 2;
            }
        }
    }
}
if ($recommendedLesson === null && isset($levels[$currentLevel]['lessons'][0])) {
    $recommendedLesson = $levels[$currentLevel]['lessons'][0];
}
?>
<div class="fp-stack">
    <section class="fp-dashboard-hero">
        <div class="fp-dashboard-hero-main">
            <div class="fp-metric-pills">
                <span class="fp-badge">Nivel <?= View::e($currentLevel) ?></span>
                <span class="fp-badge fp-badge-streak">Racha: <?= View::e($currentStreak) ?> días</span>
                <span class="fp-badge fp-badge-accent"><?= View::e($completedLessons) ?>/<?= View::e($totalLessons) ?> completadas</span>
            </div>

            <h1 class="fp-dashboard-greeting">
                Hola, <?= View::e($user['display_name'] ?? 'Estudiante') ?>
            </h1>

            <div class="fp-progress-inline">
                <div class="fp-progress-track" aria-label="Progreso total de lecciones">
                    <div class="fp-progress-fill" style="width: <?= View::e($globalPercent) ?>%;"></div>
                </div>
                <span class="fp-progress-pct"><?= View::e($globalPercent) ?>%</span>
            </div>

            <div class="fp-quick-tools">
                <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/flashcards')) ?>">
                    Mis Flashcards
                </a>
                <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-open-dictionary>
                    Abrir diccionario
                </button>
            </div>
        </div>

        <?php if ($recommendedLesson !== null): ?>
            <?php
            $recDone = !empty($recommendedLesson['is_completed']);
            $recInProgress = !$recDone && ((int) ($recommendedLesson['attempts_count'] ?? 0) > 0);
            ?>
            <aside class="fp-next-card" aria-label="Siguiente lección recomendada">
                <span class="fp-next-kicker">
                    <?= $recDone ? 'Repaso sugerido' : ($recInProgress ? 'Continúa donde lo dejaste' : 'Tu siguiente clase') ?>
                </span>
                <div class="fp-next-meta">
                    <span class="fp-level-code fp-level-code-sm"><?= View::e($recommendedLesson['cefr_level']) ?></span>
                    <span class="fp-help-text" style="margin: 0;">Clase #<?= View::e($recommendedLesson['sort_order']) ?></span>
                </div>
                <h2 class="fp-next-title"><?= View::e($recommendedLesson['title']) ?></h2>
                <p class="fp-next-summary"><?= View::e($recommendedLesson['summary']) ?></p>
                <a
                    class="fp-btn fp-btn-primary fp-btn-full"
                    href="<?= View::e(View::url('/lessons/' . $recommendedLesson['slug'])) ?>"
                >
                    <?= $recDone ? 'Repasar ahora' : 'Comenzar clase' ?> &rarr;
                </a>
            </aside>
        <?php endif; ?>
    </section>

    <?php
    $widgets = is_array($widgets ?? null) ? $widgets : [];
    $dashboardWidgetsDir = defined('ROOT_PATH')
        ? ROOT_PATH . '/views/partials/widgets/dashboard'
        : dirname(__DIR__) . '/partials/widgets/dashboard';
    $dashboardWidgetFiles = is_dir($dashboardWidgetsDir) ? glob($dashboardWidgetsDir . '/*.php') : false;
    if (is_array($dashboardWidgetFiles) && $dashboardWidgetFiles !== []) {
        sort($dashboardWidgetFiles);
        foreach ($dashboardWidgetFiles as $widgetFile) {
            ob_start();
            try {
                require $widgetFile;
                echo ob_get_clean();
            } catch (\Throwable $e) {
                ob_end_clean();
                error_log('[Fluent Pace][WidgetView:' . basename($widgetFile) . '] ' . $e->getMessage());
            }
        }
    }
    ?>

    <?php if ($totalLessons === 0): ?>
        <section class="fp-card">
            <h2 class="fp-section-title">Aún no hay lecciones publicadas</h2>
            <p class="fp-card-text">
                Importa el archivo semilla <code>database/seeds/initial_lessons.sql</code> en tu base de datos MySQL para cargar las primeras 8 lecciones (A1–B2).
            </p>
        </section>
    <?php else: ?>
        <section class="fp-level-explorer" aria-label="Mapa de niveles CEFR">
            <nav class="fp-tab-bar fp-tab-bar-levels" aria-label="Ir al bloque de clases por nivel CEFR">
                <?php foreach ($levels as $levelGroup): ?>
                    <?php $isActive = $levelGroup['code'] === $currentLevel; ?>
                    <a
                        class="fp-tab-btn fp-tab-btn-progress <?= $isActive ? 'is-active' : '' ?>"
                        href="<?= View::e(View::url('/levels/' . $levelGroup['code'])) ?>"
                        aria-label="Ver clases del nivel <?= View::e($levelGroup['code']) ?> <?= View::e($levelGroup['name']) ?>"
                    >
                        <div class="fp-tab-top">
                            <span class="fp-tab-code"><?= View::e($levelGroup['code']) ?></span>
                            <span class="fp-tab-count"><?= View::e($levelGroup['completed']) ?>/<?= View::e($levelGroup['total']) ?></span>
                        </div>
                        <span class="fp-tab-name"><?= View::e($levelGroup['name']) ?></span>
                        <span class="fp-tab-mini-bar" aria-hidden="true">
                            <span style="width: <?= View::e($levelGroup['percent']) ?>%;"></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if (isset($levels[$currentLevel])): ?>
                <?php $activeGroup = $levels[$currentLevel]; ?>
                <div class="fp-dashboard-panel">
                    <div class="fp-panel-header">
                        <div>
                            <h2 class="fp-panel-title">
                                <?= View::e($activeGroup['code']) ?> &middot; <?= View::e($activeGroup['name']) ?>
                            </h2>
                            <p class="fp-card-text"><?= View::e($activeGroup['description']) ?></p>
                        </div>
                        <?php if ($activeGroup['total'] > 0): ?>
                            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/levels/' . $activeGroup['code'])) ?>">
                                Ver todas (<?= View::e($activeGroup['total']) ?>) &rarr;
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($activeGroup['lessons'] === []): ?>
                        <p class="fp-card-text">No hay lecciones disponibles en este nivel todavía.</p>
                    <?php else: ?>
                        <div class="fp-path-list">
                            <?php
                            $foundNextInLevel = false;
                            foreach ($activeGroup['lessons'] as $item):
                                $isDone = !empty($item['is_completed']);
                                $attempts = (int) ($item['attempts_count'] ?? 0);
                                $bestScore = (int) ($item['best_score'] ?? 0);
                                $isNextUp = !$isDone && !$foundNextInLevel;
                                if ($isNextUp) {
                                    $foundNextInLevel = true;
                                }
                                $stateClass = $isDone ? 'is-done' : ($isNextUp ? 'is-next' : 'is-pending');
                            ?>
                                <a class="fp-path-item <?= $stateClass ?>" href="<?= View::e(View::url('/lessons/' . $item['slug'])) ?>">
                                    <span class="fp-path-node" aria-hidden="true">
                                        <?php if ($isDone): ?>
                                            &#10003;
                                        <?php elseif ($isNextUp): ?>
                                            &#9654;
                                        <?php else: ?>
                                            <?= View::e($item['sort_order']) ?>
                                        <?php endif; ?>
                                    </span>

                                    <div class="fp-path-body">
                                        <span class="fp-path-title"><?= View::e($item['title']) ?></span>
                                        <span class="fp-path-summary"><?= View::e($item['summary']) ?></span>
                                    </div>

                                    <div class="fp-path-meta">
                                        <?php if ($isDone): ?>
                                            <span class="fp-badge fp-badge-accent"><?= View::e($bestScore) ?>%</span>
                                        <?php elseif ($attempts > 0): ?>
                                            <span class="fp-badge fp-badge-streak">Mejor: <?= View::e($bestScore) ?>%</span>
                                        <?php elseif ($isNextUp): ?>
                                            <span class="fp-badge">Siguiente</span>
                                        <?php else: ?>
                                            <span class="fp-path-tag">Nueva</span>
                                        <?php endif; ?>
                                        <span class="fp-path-arrow" aria-hidden="true">&rarr;</span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!empty($activeGroup['has_more'])): ?>
                            <div class="fp-level-more">
                                <span class="fp-pagination-info">
                                    Mostrando 3 de <?= View::e($activeGroup['total']) ?> clases de <?= View::e($activeGroup['code']) ?>.
                                </span>
                                <a class="fp-btn fp-btn-primary fp-btn-sm" href="<?= View::e(View::url('/levels/' . $activeGroup['code'])) ?>">
                                    Explorar todas las clases de <?= View::e($activeGroup['code']) ?> &rarr;
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
