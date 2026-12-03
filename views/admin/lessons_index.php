<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

$lessonRows = is_array($lessons ?? null) ? $lessons : [];
$availableLevels = is_array($levels ?? null) ? $levels : ['A1', 'A2', 'B1', 'B2'];
$availableKinds = is_array($kinds ?? null) ? $kinds : [];
$currentLevel = is_string($activeLevel ?? null) ? $activeLevel : null;
$currentKind = is_string($activeKind ?? null) ? $activeKind : null;

$buildFilterUrl = static function (?string $level, ?string $kind): string {
    $params = [];
    if ($level !== null && $level !== '') {
        $params['level'] = $level;
    }
    if ($kind !== null && $kind !== '') {
        $params['kind'] = $kind;
    }

    return View::url('/admin/lessons' . ($params !== [] ? '?' . http_build_query($params) : ''));
};
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <h1 class="fp-section-title" style="margin-bottom: 0.2rem;">Catálogo de Lecciones</h1>
            <p class="fp-card-text">Publica, oculta o elimina lecciones y añade nuevas mediante JSON o IA.</p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-primary fp-btn-sm" href="<?= View::e(View::url('/admin/lessons/import')) ?>">
                + Importar / Generar con IA
            </a>
        </div>
    </section>

    <div class="fp-actions" style="justify-content: space-between; align-items: center;">
        <div class="fp-actions" style="gap: 0.4rem;">
            <a class="fp-btn fp-btn-sm <?= $currentLevel === null ? 'fp-btn-primary' : 'fp-btn-secondary' ?>" href="<?= View::e($buildFilterUrl(null, $currentKind)) ?>">
                Todos los niveles
            </a>
            <?php foreach ($availableLevels as $lvl): ?>
                <a class="fp-btn fp-btn-sm <?= $currentLevel === $lvl ? 'fp-btn-primary' : 'fp-btn-secondary' ?>" href="<?= View::e($buildFilterUrl($lvl, $currentKind)) ?>">
                    <?= View::e($lvl) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($availableKinds !== []): ?>
            <div class="fp-actions" style="gap: 0.4rem;">
                <a class="fp-btn fp-btn-sm <?= $currentKind === null ? 'fp-btn-primary' : 'fp-btn-secondary' ?>" href="<?= View::e($buildFilterUrl($currentLevel, null)) ?>">
                    Todos los tipos
                </a>
                <?php foreach ($availableKinds as $kindKey => $kindMeta): ?>
                    <a class="fp-btn fp-btn-sm <?= $currentKind === $kindKey ? 'fp-btn-primary' : 'fp-btn-secondary' ?>" href="<?= View::e($buildFilterUrl($currentLevel, (string) $kindKey)) ?>">
                        <?= View::e((string) ($kindMeta['label'] ?? $kindKey)) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <section class="fp-card">
        <?php if ($lessonRows === []): ?>
            <p class="fp-card-text">No hay lecciones registradas en esta vista.</p>
        <?php else: ?>
            <div class="fp-table-wrap">
                <table class="fp-table">
                    <thead>
                        <tr>
                            <th>Nivel / Orden</th>
                            <th>Tipo</th>
                            <th>Título y Slug</th>
                            <th>Estado</th>
                            <th>Estudiantes</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lessonRows as $row): ?>
                            <?php
                            $isPublished = (int) $row['is_published'] === 1;
                            $rowKind = (string) ($row['lesson_kind'] ?? 'lesson');
                            $rowKindLabel = (string) ($availableKinds[$rowKind]['label'] ?? $rowKind);
                            ?>
                            <tr>
                                <td>
                                    <span class="fp-badge"><?= View::e($row['cefr_level']) ?></span>
                                    <span class="fp-help-text" style="margin: 0.25rem 0 0;">#<?= View::e((int) $row['sort_order']) ?></span>
                                </td>
                                <td>
                                    <span class="fp-badge <?= $rowKind === 'lesson' ? '' : 'fp-badge-accent' ?>">
                                        <?= View::e($rowKindLabel) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= View::e($row['title']) ?></strong><br>
                                    <code style="font-size: 0.8rem;"><?= View::e($row['slug']) ?></code>
                                </td>
                                <td>
                                    <span class="fp-status-pill <?= $isPublished ? 'fp-status-resolved' : 'fp-status-pending' ?>">
                                        <?= $isPublished ? 'Publicada' : 'Borrador' ?>
                                    </span>
                                </td>
                                <td><?= View::e((int) $row['learners_count']) ?></td>
                                <td>
                                    <div class="fp-actions" style="gap: 0.4rem;">
                                        <?php if ($isPublished): ?>
                                            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/lessons/' . $row['slug'])) ?>">Ver</a>
                                        <?php endif; ?>

                                        <form class="fp-inline-form" method="post" action="<?= View::e(View::url('/admin/lessons/' . (int) $row['id'] . '/toggle')) ?>">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="fp-btn fp-btn-secondary fp-btn-sm">
                                                <?= $isPublished ? 'Ocultar' : 'Publicar' ?>
                                            </button>
                                        </form>

                                        <form class="fp-inline-form" method="post" action="<?= View::e(View::url('/admin/lessons/' . (int) $row['id'] . '/delete')) ?>">
                                            <?= Csrf::field() ?>
                                            <button type="submit" class="fp-btn fp-btn-danger fp-btn-sm" data-confirm-delete>
                                                Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
