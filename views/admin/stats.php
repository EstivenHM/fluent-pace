<?php

declare(strict_types=1);

use App\Core\View;

$rows = isset($exercises) && is_array($exercises) ? $exercises : [];
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <span class="fp-badge fp-badge-accent">Panel de Administración</span>
            <h1 class="fp-section-title" style="margin-top: 0.45rem; margin-bottom: 0.2rem;">
                Estadísticas por ejercicio
            </h1>
            <p class="fp-card-text">
                Ejercicios con mayor porcentaje de fallo acumulado por lección.
            </p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/admin')) ?>">
                Volver a Analíticas
            </a>
        </div>
    </section>

    <section class="fp-card fp-stack" aria-labelledby="hardest-exercises-heading">
        <h2 class="fp-section-title" id="hardest-exercises-heading" style="margin: 0;">
            Ejercicios con mayor % de error
        </h2>

        <?php if ($rows === []): ?>
            <p class="fp-card-text">
                Aún no hay estadísticas registradas de ejercicios. Los datos aparecerán conforme los estudiantes completen lecciones.
            </p>
        <?php else: ?>
            <div class="fp-table-wrap">
                <table class="fp-table">
                    <thead>
                        <tr>
                            <th>Nivel</th>
                            <th>Lección</th>
                            <th>Tipo</th>
                            <th>Clave</th>
                            <th>Intentos</th>
                            <th>Errores</th>
                            <th>% Error</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $attempts = (int) ($row['attempts'] ?? 0);
                            $wrong = (int) ($row['wrong'] ?? 0);
                            $errorRate = isset($row['error_rate'])
                                ? (string) $row['error_rate']
                                : ($attempts > 0 ? number_format(($wrong / $attempts) * 100, 1) : '0.0');
                            $slug = (string) ($row['lesson_slug'] ?? '');
                            $exerciseType = (string) ($row['exercise_type'] ?? '');
                            ?>
                            <tr>
                                <td>
                                    <span class="fp-badge"><?= View::e((string) ($row['cefr_level'] ?? '')) ?></span>
                                </td>
                                <td>
                                    <a href="<?= View::e(View::url('/lessons/' . $slug)) ?>">
                                        <?= View::e((string) ($row['lesson_title'] ?? '')) ?>
                                    </a>
                                </td>
                                <td><?= View::e($exerciseType !== '' ? $exerciseType : '—') ?></td>
                                <td><code><?= View::e((string) ($row['exercise_key'] ?? '')) ?></code></td>
                                <td><?= View::e($attempts) ?></td>
                                <td><?= View::e($wrong) ?></td>
                                <td><strong><?= View::e($errorRate) ?>%</strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
