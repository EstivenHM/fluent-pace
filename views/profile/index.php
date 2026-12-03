<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

$availableLevels = is_array($levels ?? null) ? $levels : ['A1', 'A2', 'B1', 'B2'];
$createdAtRaw = (string) ($user['created_at'] ?? '');
$createdDate = $createdAtRaw !== '' ? date('d/m/Y', strtotime($createdAtRaw)) : '';
?>
<div class="fp-stack">
    <section class="fp-card fp-profile-header">
        <div>
            <div class="fp-actions" style="align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                <span class="fp-badge">Nivel <?= View::e($user['current_level']) ?></span>
                <?php if (($user['role'] ?? 'student') === 'admin'): ?>
                    <span class="fp-badge fp-badge-accent">Administrador</span>
                <?php endif; ?>
            </div>
            <h1 class="fp-section-title" style="margin-bottom: 0.2rem;">
                <?= View::e($user['display_name']) ?>
            </h1>
            <p class="fp-card-text">
                <?= View::e($user['email']) ?>
                <?php if ($createdDate !== ''): ?>
                    &bull; Miembro desde <?= View::e($createdDate) ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="fp-actions">
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/')) ?>">Inicio</a>
        </div>
    </section>

    <section aria-labelledby="stats-heading">
        <h2 class="fp-section-title" id="stats-heading">Tus estadísticas personales</h2>
        <div class="fp-grid fp-grid-2 fp-grid-4">
            <article class="fp-card fp-stat-card">
                <span class="fp-stat-value"><?= View::e((int) ($stats['current_streak'] ?? 0)) ?> días</span>
                <span class="fp-stat-label">Racha actual</span>
            </article>
            <article class="fp-card fp-stat-card">
                <span class="fp-stat-value"><?= View::e((int) ($stats['longest_streak'] ?? 0)) ?> días</span>
                <span class="fp-stat-label">Mejor racha</span>
            </article>
            <article class="fp-card fp-stat-card">
                <span class="fp-stat-value"><?= View::e((int) ($stats['completed_lessons'] ?? 0)) ?></span>
                <span class="fp-stat-label">Temas completados</span>
            </article>
            <article class="fp-card fp-stat-card">
                <span class="fp-stat-value"><?= View::e((int) ($stats['mastered_flashcards'] ?? 0)) ?></span>
                <span class="fp-stat-label">Flashcards dominadas</span>
            </article>
        </div>
    </section>

    <?php
    $widgets = is_array($widgets ?? null) ? $widgets : [];
    $profileWidgetsDir = defined('ROOT_PATH')
        ? ROOT_PATH . '/views/partials/widgets/profile'
        : dirname(__DIR__) . '/partials/widgets/profile';
    $profileWidgetFiles = is_dir($profileWidgetsDir) ? glob($profileWidgetsDir . '/*.php') : false;
    if (is_array($profileWidgetFiles) && $profileWidgetFiles !== []) {
        sort($profileWidgetFiles);
        foreach ($profileWidgetFiles as $widgetFile) {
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

    <div class="fp-grid fp-grid-2">
        <section class="fp-card" aria-labelledby="prefs-heading">
            <h2 class="fp-section-title" id="prefs-heading">Preferencias de aprendizaje</h2>
            <p class="fp-section-subtitle">Actualiza tu nombre visible y nivel CEFR objetivo.</p>

            <form method="post" action="<?= View::e(View::url('/profile/update')) ?>">
                <?= Csrf::field() ?>

                <div class="fp-form-group">
                    <label class="fp-label" for="profile-name">Nombre para mostrar</label>
                    <input
                        class="fp-input"
                        type="text"
                        id="profile-name"
                        name="display_name"
                        value="<?= View::e($user['display_name']) ?>"
                        minlength="2"
                        maxlength="80"
                        required
                    >
                </div>

                <div class="fp-form-group">
                    <label class="fp-label" for="profile-level">Nivel objetivo</label>
                    <select class="fp-select" id="profile-level" name="current_level">
                        <?php foreach ($availableLevels as $levelCode): ?>
                            <option value="<?= View::e($levelCode) ?>" <?= $user['current_level'] === $levelCode ? 'selected' : '' ?>>
                                <?= View::e($levelCode) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="fp-btn fp-btn-primary">Guardar preferencias</button>
            </form>
        </section>

        <section class="fp-card" aria-labelledby="password-heading">
            <h2 class="fp-section-title" id="password-heading">Seguridad de la cuenta</h2>
            <p class="fp-section-subtitle">Cambia tu contraseña periódicamente para proteger tu acceso.</p>

            <form method="post" action="<?= View::e(View::url('/profile/password')) ?>">
                <?= Csrf::field() ?>

                <div class="fp-form-group">
                    <label class="fp-label" for="current-password">Contraseña actual</label>
                    <input
                        class="fp-input"
                        type="password"
                        id="current-password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="fp-form-group">
                    <label class="fp-label" for="new-password">Nueva contraseña</label>
                    <input
                        class="fp-input"
                        type="password"
                        id="new-password"
                        name="new_password"
                        minlength="8"
                        maxlength="128"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="fp-form-group">
                    <label class="fp-label" for="confirm-password">Confirmar nueva contraseña</label>
                    <input
                        class="fp-input"
                        type="password"
                        id="confirm-password"
                        name="confirm_password"
                        minlength="8"
                        maxlength="128"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button type="submit" class="fp-btn fp-btn-secondary">Actualizar contraseña</button>
            </form>
        </section>
    </div>

    <section class="fp-card fp-danger-zone" aria-labelledby="delete-heading">
        <h2 class="fp-section-title" id="delete-heading">Eliminar cuenta permanentemente</h2>
        <p class="fp-card-text" style="margin-bottom: 1rem;">
            Esta acción es irreversible. Al confirmar, se eliminará tu cuenta junto con todo tu historial de lecciones,
            rachas diarias, flashcards y mensajes de feedback enviados.
        </p>

        <form method="post" action="<?= View::e(View::url('/profile/delete')) ?>">
            <?= Csrf::field() ?>

            <div class="fp-grid fp-grid-2">
                <div class="fp-form-group">
                    <label class="fp-label" for="delete-confirm-word">Escribe ELIMINAR para confirmar</label>
                    <input
                        class="fp-input"
                        type="text"
                        id="delete-confirm-word"
                        name="confirm_word"
                        placeholder="ELIMINAR"
                        autocomplete="off"
                        required
                    >
                </div>

                <div class="fp-form-group">
                    <label class="fp-label" for="delete-current-password">Tu contraseña actual</label>
                    <input
                        class="fp-input"
                        type="password"
                        id="delete-current-password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    >
                </div>
            </div>

            <button type="submit" class="fp-btn fp-btn-danger">Eliminar mi cuenta definitivamente</button>
        </form>
    </section>
</div>
