<?php

declare(strict_types=1);

use App\Core\View;
?>
<section class="fp-card fp-error-box">
    <p class="fp-error-code">404</p>
    <h1>Página no encontrada</h1>
    <p class="fp-card-text">
        La ruta que intentaste abrir no existe o fue movida.
    </p>
    <div class="fp-actions" style="justify-content: center; margin-top: 1.25rem;">
        <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/')) ?>">Ir al inicio</a>
    </div>
</section>
