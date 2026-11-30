<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;
?>
<section class="fp-auth-wrap">
    <div class="fp-card fp-auth-card">
        <span class="fp-badge fp-badge-accent">Acceso de estudiante</span>
        <h1 class="fp-section-title" style="margin-top: 0.75rem;">Iniciar sesión</h1>
        <p class="fp-section-subtitle">
            Continúa practicando inglés a tu propio ritmo y mantén tu racha diaria.
        </p>

        <form method="post" action="<?= View::e(View::url('/login')) ?>">
            <?= Csrf::field() ?>

            <div class="fp-form-group">
                <label class="fp-label" for="login-email">Correo electrónico</label>
                <input
                    class="fp-input"
                    type="email"
                    id="login-email"
                    name="email"
                    value="<?= View::e($oldEmail ?? '') ?>"
                    autocomplete="email"
                    required
                    autofocus
                >
            </div>

            <div class="fp-form-group">
                <label class="fp-label" for="login-password">Contraseña</label>
                <input
                    class="fp-input"
                    type="password"
                    id="login-password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="fp-btn fp-btn-primary fp-btn-full">Entrar</button>
        </form>

        <p class="fp-help-text" style="margin-top: 1.25rem; text-align: center;">
            ¿Aún no tienes cuenta?
            <a href="<?= View::e(View::url('/register')) ?>">Crea una gratis</a>
        </p>
    </div>
</section>
