<?php

declare(strict_types=1);

use App\Core\View;

$code = (string) ($levelCatalog['code'] ?? 'A1');
$name = (string) ($levelCatalog['name'] ?? '');
$description = (string) ($levelCatalog['description'] ?? '');
$lessons = is_array($levelCatalog['lessons'] ?? null) ? $levelCatalog['lessons'] : [];
$total = (int) ($levelCatalog['total'] ?? 0);
$completed = (int) ($levelCatalog['completed'] ?? 0);
$percent = (int) ($levelCatalog['percent'] ?? 0);
$currentPage = (int) ($levelCatalog['current_page'] ?? 1);
$totalPages = (int) ($levelCatalog['total_pages'] ?? 1);
$startItem = (int) ($levelCatalog['start_item'] ?? 0);
$endItem = (int) ($levelCatalog['end_item'] ?? 0);
$allLevels = is_array($levelCatalog['all_levels'] ?? null) ? $levelCatalog['all_levels'] : [];

$buildPageUrl = static function (int $targetPage) use ($code): string {
    $base = View::url('/levels/' . $code);
    return $targetPage > 1 ? ($base . '?page=' . $targetPage) : $base;
};

// Keep pagination compact when there are many pages (window around current page)
$pageNumbers = [];
if ($totalPages <= 7) {
    $pageNumbers = range(1, $totalPages);
} else {
    $pageNumbers[] = 1;
    $windowStart = max(2, $currentPage - 1);
    $windowEnd = min($totalPages - 1, $currentPage + 1);
    if ($windowStart > 2) {
        $pageNumbers[] = null;
    }
    for ($p = $windowStart; $p <= $windowEnd; $p++) {
        $pageNumbers[] = $p;
    }
    if ($windowEnd < $totalPages - 1) {
        $pageNumbers[] = null;
    }
    $pageNumbers[] = $totalPages;
}
?>
<div class="fp-stack">
    <div class="fp-topbar-row">
        <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
            &larr; Volver a Mis lecciones
        </a>

        <nav class="fp-level-switcher" aria-label="Cambiar de bloque CEFR">
            <?php foreach ($allLevels as $lvlCode => $lvlMeta): ?>
                <a
                    class="fp-pill-link <?= $lvlCode === $code ? 'is-active' : '' ?>"
                    href="<?= View::e(View::url('/levels/' . $lvlCode)) ?>"
                    <?= $lvlCode === $code ? 'aria-current="page"' : '' ?>
                >
                    <?= View::e($lvlCode) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <section class="fp-card fp-profile-header">
        <div>
            <div class="fp-actions" style="align-items: center; gap: 0.6rem; margin-bottom: 0.35rem;">
                <span class="fp-level-code"><?= View::e($code) ?></span>
                <h1 class="fp-section-title" style="margin: 0;">
                    <?= View::e($name) ?>
                </h1>
            </div>
            <p class="fp-card-text"><?= View::e($description) ?></p>
        </div>

        <div style="min-width: 220px;">
            <div style="display: flex; justify-content: space-between; font-size: 0.88rem; margin-bottom: 0.35rem;">
                <span>Progreso del nivel</span>
                <strong><?= View::e($completed) ?> / <?= View::e($total) ?> (<?= View::e($percent) ?>%)</strong>
            </div>
            <div class="fp-progress-track" aria-label="Progreso del bloque <?= View::e($code) ?>">
                <div class="fp-progress-fill" style="width: <?= View::e($percent) ?>%;"></div>
            </div>
        </div>
    </section>

    <section class="fp-card fp-stack" data-lesson-filter-root aria-labelledby="level-list-heading">
        <div class="fp-filter-header">
            <div>
                <h2 class="fp-section-title" id="level-list-heading" style="margin: 0; font-size: 1.15rem;">
                    Clases del bloque <?= View::e($code) ?> (<?= View::e($total) ?>)
                </h2>
                <?php if ($total > 0): ?>
                    <span class="fp-pagination-info">
                        Mostrando <?= View::e($startItem) ?>–<?= View::e($endItem) ?> de <?= View::e($total) ?>
                        <?php if ($totalPages > 1): ?>
                            &middot; Página <?= View::e($currentPage) ?> de <?= View::e($totalPages) ?>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($lessons !== []): ?>
                <div class="fp-filter-controls">
                    <div class="fp-filter-pills" role="group" aria-label="Filtrar por estado">
                        <button type="button" class="fp-pill-btn is-active" data-filter-status="all">Todas</button>
                        <button type="button" class="fp-pill-btn" data-filter-status="pending">Pendientes</button>
                        <button type="button" class="fp-pill-btn" data-filter-status="done">Completadas</button>
                    </div>
                    <input
                        type="search"
                        class="fp-input fp-search-input"
                        placeholder="Buscar tema..."
                        aria-label="Buscar clase en esta página"
                        data-filter-search
                    >
                </div>
            <?php endif; ?>
        </div>

        <?php if ($lessons === []): ?>
            <p class="fp-card-text">No hay clases publicadas en el bloque <?= View::e($code) ?> todavía.</p>
        <?php else: ?>
            <div class="fp-path-list" data-filter-list>
                <?php foreach ($lessons as $item): ?>
                    <?php
                    $isDone = !empty($item['is_completed']);
                    $attempts = (int) ($item['attempts_count'] ?? 0);
                    $bestScore = (int) ($item['best_score'] ?? 0);
                    $statusKey = $isDone ? 'done' : 'pending';
                    $stateClass = $isDone ? 'is-done' : ($attempts > 0 ? 'is-next' : 'is-pending');
                    $searchHaystack = mb_strtolower($item['title'] . ' ' . $item['summary']);
                    ?>
                    <a
                        class="fp-path-item <?= $stateClass ?>"
                        href="<?= View::e(View::url('/lessons/' . $item['slug'])) ?>"
                        data-filter-item
                        data-item-status="<?= View::e($statusKey) ?>"
                        data-item-text="<?= View::e($searchHaystack) ?>"
                    >
                        <span class="fp-path-node" aria-hidden="true">
                            <?= $isDone ? '&#10003;' : View::e($item['sort_order']) ?>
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
                            <?php else: ?>
                                <span class="fp-path-tag">Nueva</span>
                            <?php endif; ?>
                            <span class="fp-path-arrow" aria-hidden="true">&rarr;</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <p class="fp-card-text" data-filter-empty hidden>
                No se encontraron clases con ese filtro en esta página.
            </p>

            <?php if ($totalPages > 1): ?>
                <nav class="fp-pagination" aria-label="Paginación de clases del bloque <?= View::e($code) ?>">
                    <span class="fp-pagination-info">
                        Página <?= View::e($currentPage) ?> de <?= View::e($totalPages) ?> (20 clases por página)
                    </span>

                    <div class="fp-pagination-controls">
                        <?php if ($currentPage > 1): ?>
                            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e($buildPageUrl($currentPage - 1)) ?>">
                                &larr; Anterior
                            </a>
                        <?php else: ?>
                            <span class="fp-btn fp-btn-secondary fp-btn-sm is-disabled" aria-disabled="true">
                                &larr; Anterior
                            </span>
                        <?php endif; ?>

                        <?php foreach ($pageNumbers as $pageNum): ?>
                            <?php if ($pageNum === null): ?>
                                <span class="fp-pagination-ellipsis" aria-hidden="true">&hellip;</span>
                            <?php elseif ($pageNum === $currentPage): ?>
                                <span class="fp-btn fp-btn-primary fp-btn-sm" aria-current="page">
                                    <?= View::e($pageNum) ?>
                                </span>
                            <?php else: ?>
                                <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e($buildPageUrl($pageNum)) ?>">
                                    <?= View::e($pageNum) ?>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e($buildPageUrl($currentPage + 1)) ?>">
                                Siguiente &rarr;
                            </a>
                        <?php else: ?>
                            <span class="fp-btn fp-btn-secondary fp-btn-sm is-disabled" aria-disabled="true">
                                Siguiente &rarr;
                            </span>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
