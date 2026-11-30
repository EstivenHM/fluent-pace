<?php

declare(strict_types=1);

use App\Core\View;

$users = is_array($metrics['users'] ?? null) ? $metrics['users'] : [];
$streaks = is_array($metrics['streaks'] ?? null) ? $metrics['streaks'] : [];
$levels = is_array($metrics['levels'] ?? null) ? $metrics['levels'] : [];
$topLessons = is_array($metrics['top_lessons'] ?? null) ? $metrics['top_lessons'] : [];
$pendingFeedback = (int) ($metrics['pending_feedback'] ?? 0);
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <span class="fp-badge fp-badge-accent">Panel de Administración</span>
            <h1 class="fp-section-title" style="margin-top: 0.45rem; margin-bottom: 0.2rem;">
                Analíticas de Fluent Pace
            </h1>
            <p class="fp-card-text">
                Actividad estudiantil, rachas, tasa de finalización y lecciones más practicadas.
            </p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-primary fp-btn-sm" href="<?= View::e(View::url('/admin/lessons/import')) ?>">
                Importar / Generar lección
            </a>
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/admin/feedback')) ?>">
                Buzón (<?= View::e($pendingFeedback) ?> pendientes)
            </a>
        </div>
    </section>

    <section class="fp-grid fp-grid-2 fp-grid-3" aria-label="Indicadores clave">
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((int) ($users['total_users'] ?? 0)) ?></span>
            <span class="fp-stat-label">Usuarios registrados (+<?= View::e((int) ($users['new_7d'] ?? 0)) ?> últimos 7d)</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((int) ($metrics['active_7d'] ?? 0)) ?> / <?= View::e((int) ($metrics['active_30d'] ?? 0)) ?></span>
            <span class="fp-stat-label">Activos (7 días / 30 días)</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((string) ($streaks['avg_current_streak'] ?? 0)) ?> días</span>
            <span class="fp-stat-label">Racha promedio (Récord: <?= View::e((int) ($streaks['max_longest_streak'] ?? 0)) ?>d)</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((string) ($metrics['global_completion_rate'] ?? 0)) ?>%</span>
            <span class="fp-stat-label">Tasa de finalización (<?= View::e((int) ($metrics['total_completed'] ?? 0)) ?>/<?= View::e((int) ($metrics['total_started'] ?? 0)) ?>)</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e((int) ($streaks['users_with_active_streak'] ?? 0)) ?></span>
            <span class="fp-stat-label">Usuarios con racha &gt; 0</span>
        </article>
        <article class="fp-card fp-stat-card">
            <span class="fp-stat-value"><?= View::e($pendingFeedback) ?></span>
            <span class="fp-stat-label">Mensajes de feedback pendientes</span>
        </article>
    </section>

    <section class="fp-card fp-stack" aria-labelledby="levels-analytics-heading">
        <h2 class="fp-section-title" id="levels-analytics-heading" style="margin: 0;">Finalización por nivel CEFR</h2>
        <?php if ($levels === []): ?>
            <p class="fp-card-text">Aún no hay lecciones publicadas para analizar.</p>
        <?php else: ?>
            <div class="fp-table-wrap">
                <table class="fp-table">
                    <thead>
                        <tr>
                            <th>Nivel</th>
                            <th>Lecciones activas</th>
                            <th>Iniciadas</th>
                            <th>Completadas</th>
                            <th>Tasa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($levels as $lvl): ?>
                            <tr>
                                <td><span class="fp-badge"><?= View::e($lvl['cefr_level']) ?></span></td>
                                <td><?= View::e($lvl['published_lessons']) ?></td>
                                <td><?= View::e($lvl['started_count']) ?></td>
                                <td><?= View::e($lvl['completed_count']) ?></td>
                                <td><strong><?= View::e($lvl['completion_rate']) ?>%</strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="fp-card fp-stack" aria-labelledby="top-lessons-heading">
        <h2 class="fp-section-title" id="top-lessons-heading" style="margin: 0;">Lecciones más practicadas</h2>
        <?php if ($topLessons === []): ?>
            <p class="fp-card-text">No hay datos de práctica registrados todavía.</p>
        <?php else: ?>
            <div class="fp-table-wrap">
                <table class="fp-table">
                    <thead>
                        <tr>
                            <th>Nivel</th>
                            <th>Lección</th>
                            <th>Estudiantes</th>
                            <th>Intentos totales</th>
                            <th>Completadas</th>
                            <th>Puntaje promedio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topLessons as $lesson): ?>
                            <tr>
                                <td><span class="fp-badge"><?= View::e($lesson['cefr_level']) ?></span></td>
                                <td>
                                    <a href="<?= View::e(View::url('/lessons/' . $lesson['slug'])) ?>">
                                        <?= View::e($lesson['title']) ?>
                                    </a>
                                </td>
                                <td><?= View::e((int) $lesson['learners']) ?></td>
                                <td><?= View::e((int) $lesson['attempts']) ?></td>
                                <td><?= View::e((int) $lesson['completions']) ?></td>
                                <td><?= View::e((string) $lesson['avg_score']) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
