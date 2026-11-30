<?php

declare(strict_types=1);

use App\Core\View;
?>
<section class="fp-card fp-error-box">
    <p class="fp-error-code">500</p>
    <h1>Error interno del servidor</h1>
    <p class="fp-card-text">
        Ocurrió un problema inesperado al procesar tu solicitud. Por favor, inténtalo nuevamente en unos momentos.
    </p>
    <?php if (!empty($debugDetail)): ?>
        <p class="fp-help-text" style="margin-top: 1rem; word-break: break-word;">
            Detalle técnico (modo debug): <?= View::e($debugDetail) ?>
        </p>
    <?php endif; ?>
    <div class="fp-actions" style="justify-content: center; margin-top: 1.25rem;">
        <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/')) ?>">Volver al inicio</a>
    </div>
</section>
