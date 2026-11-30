<?php

declare(strict_types=1);

use App\Core\View;
?>
<section class="fp-card fp-error-box">
    <p class="fp-error-code">403</p>
    <h1>Acceso denegado</h1>
    <p class="fp-card-text">
        <?= View::e($errorMessage ?? 'No tienes permisos para acceder a este recurso.') ?>
    </p>
    <div class="fp-actions" style="justify-content: center; margin-top: 1.25rem;">
        <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/')) ?>">Volver al inicio</a>
    </div>
</section>
