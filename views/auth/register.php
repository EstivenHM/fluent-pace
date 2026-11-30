<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

$oldValues = is_array($old ?? null) ? $old : [];
$selectedLevel = (string) ($oldValues['current_level'] ?? 'A1');
$availableLevels = is_array($levels ?? null) ? $levels : ['A1', 'A2', 'B1', 'B2'];
?>
<section class="fp-auth-wrap">
    <div class="fp-card fp-auth-card">
        <span class="fp-badge">100% gratuito</span>
        <h1 class="fp-section-title" style="margin-top: 0.75rem;">Crear cuenta</h1>
        <p class="fp-section-subtitle">
            Guarda tu progreso, tus flashcards y tu racha diaria sin costo alguno.
        </p>

        <form method="post" action="<?= View::e(View::url('/register')) ?>">
            <?= Csrf::field() ?>

            <div class="fp-form-group">
                <label class="fp-label" for="register-name">Nombre para mostrar</label>
                <input
                    class="fp-input"
                    type="text"
                    id="register-name"
                    name="display_name"
                    value="<?= View::e($oldValues['display_name'] ?? '') ?>"
                    minlength="2"
                    maxlength="80"
                    autocomplete="name"
                    required
                    autofocus
                >
            </div>

            <div class="fp-form-group">
                <label class="fp-label" for="register-email">Correo electrónico</label>
                <input
                    class="fp-input"
                    type="email"
                    id="register-email"
                    name="email"
                    value="<?= View::e($oldValues['email'] ?? '') ?>"
                    maxlength="191"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="fp-form-group">
                <label class="fp-label" for="register-level">Nivel actual aproximado</label>
                <select class="fp-select" id="register-level" name="current_level">
                    <?php foreach ($availableLevels as $levelCode): ?>
                        <option value="<?= View::e($levelCode) ?>" <?= $selectedLevel === $levelCode ? 'selected' : '' ?>>
                            <?= View::e($levelCode) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="fp-form-group">
                <label class="fp-label" for="register-password">Contraseña</label>
                <input
                    class="fp-input"
                    type="password"
                    id="register-password"
                    name="password"
                    minlength="8"
                    maxlength="128"
                    autocomplete="new-password"
                    required
                >
                <span class="fp-help-text">Mínimo 8 caracteres.</span>
            </div>

            <div class="fp-form-group">
                <label class="fp-label" for="register-password-confirm">Confirmar contraseña</label>
                <input
                    class="fp-input"
                    type="password"
                    id="register-password-confirm"
                    name="password_confirm"
                    minlength="8"
                    maxlength="128"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button type="submit" class="fp-btn fp-btn-primary fp-btn-full">Crear cuenta gratis</button>
        </form>

        <p class="fp-help-text" style="margin-top: 1.25rem; text-align: center;">
            ¿Ya tienes cuenta?
            <a href="<?= View::e(View::url('/login')) ?>">Inicia sesión aquí</a>
        </p>
    </div>
</section>
