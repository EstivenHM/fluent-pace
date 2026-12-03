<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

$items = is_array($inbox['items'] ?? null) ? $inbox['items'] : [];
$counts = is_array($inbox['counts'] ?? null) ? $inbox['counts'] : ['total' => 0, 'pending' => 0, 'reviewed' => 0, 'resolved' => 0];
$filters = is_array($inbox['filters'] ?? null) ? $inbox['filters'] : ['status' => null, 'category' => null];
$catLabels = is_array($categoryLabels ?? null) ? $categoryLabels : [];
$statLabels = is_array($statusLabels ?? null) ? $statusLabels : [];
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <h1 class="fp-section-title" style="margin-bottom: 0.2rem;">Buzón de Feedback</h1>
            <p class="fp-card-text">Revisa reportes de estudiantes, filtra por categoría y marca como resueltos.</p>
        </div>
    </section>

    <section class="fp-grid fp-grid-2 fp-grid-4">
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((int) $counts['pending']) ?></span>
            <span class="fp-stat-label">Pendientes</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((int) $counts['reviewed']) ?></span>
            <span class="fp-stat-label">Revisados</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((int) $counts['resolved']) ?></span>
            <span class="fp-stat-label">Resueltos</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((int) $counts['total']) ?></span>
            <span class="fp-stat-label">Total recibidos</span>
        </article>
    </section>

    <section class="fp-card">
        <form method="get" action="<?= View::e(View::url('/admin/feedback')) ?>" class="fp-actions" style="align-items: end;">
            <div>
                <label class="fp-label" for="filter-status">Estado</label>
                <select class="fp-select" id="filter-status" name="status">
                    <option value="">Todos</option>
                    <?php foreach ($statLabels as $key => $label): ?>
                        <option value="<?= View::e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>>
                            <?= View::e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="fp-label" for="filter-category">Categoría</label>
                <select class="fp-select" id="filter-category" name="category">
                    <option value="">Todas</option>
                    <?php foreach ($catLabels as $key => $label): ?>
                        <option value="<?= View::e($key) ?>" <?= $filters['category'] === $key ? 'selected' : '' ?>>
                            <?= View::e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="fp-btn fp-btn-primary fp-btn-sm">Filtrar</button>
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/admin/feedback')) ?>">Limpiar</a>
        </form>
    </section>

    <section class="fp-card">
        <?php if ($items === []): ?>
            <p class="fp-card-text">No hay mensajes que coincidan con el filtro seleccionado.</p>
        <?php else: ?>
            <div class="fp-table-wrap">
                <table class="fp-table">
                    <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Categoría / Asunto</th>
                            <th>Mensaje</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $row): ?>
                            <?php $st = (string) $row['status']; ?>
                            <tr>
                                <td>
                                    <strong><?= View::e($row['display_name']) ?></strong><br>
                                    <span class="fp-help-text" style="margin: 0;"><?= View::e($row['email']) ?></span><br>
                                    <span class="fp-help-text" style="margin: 0;"><?= View::e(date('d/m/Y H:i', strtotime((string) $row['created_at']))) ?></span>
                                </td>
                                <td>
                                    <span class="fp-badge"><?= View::e($catLabels[$row['category']] ?? $row['category']) ?></span>
                                    <div style="margin-top: 0.35rem; font-weight: 600;"><?= View::e($row['subject']) ?></div>
                                    <?php if (!empty($row['lesson_reference']) || !empty($row['exercise_key'])): ?>
                                        <div style="margin-top: 0.25rem; display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem;">
                                            <?php if (!empty($row['lesson_reference'])): ?>
                                                <span class="fp-help-text" style="margin: 0;">Ref: <?= View::e($row['lesson_reference']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($row['exercise_key'])): ?>
                                                <span class="fp-badge" title="Clave de ejercicio">Ej: <?= View::e($row['exercise_key']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 340px; white-space: pre-wrap;"><?= View::e($row['message']) ?></td>
                                <td>
                                    <span class="fp-status-pill fp-status-<?= View::e($st) ?>">
                                        <?= View::e($statLabels[$st] ?? $st) ?>
                                    </span>
                                </td>
                                <td>
                                    <form class="fp-inline-form" method="post" action="<?= View::e(View::url('/admin/feedback/' . (int) $row['id'] . '/status')) ?>">
                                        <?= Csrf::field() ?>
                                        <select class="fp-select" name="status" aria-label="Cambiar estado" style="width: auto; padding: 0.35rem 0.5rem;">
                                            <?php foreach ($statLabels as $key => $label): ?>
                                                <option value="<?= View::e($key) ?>" <?= $st === $key ? 'selected' : '' ?>>
                                                    <?= View::e($label) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="fp-btn fp-btn-secondary fp-btn-sm">Guardar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
