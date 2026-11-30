<?php

declare(strict_types=1);

use App\Core\Session;
use App\Core\View;
?>
<footer class="fp-footer">
    <div class="fp-container fp-footer-inner">
        <span>Fluent Pace &mdash; Autoaprendizaje de inglés gratuito y sin límite de tiempo.</span>
        <div>
            <?php if (Session::isAuthenticated()): ?>
                <a href="<?= View::e(View::url('/feedback')) ?>">Enviar feedback</a>
            <?php else: ?>
                <span>Niveles CEFR A1 &ndash; B2</span>
            <?php endif; ?>
        </div>
    </div>
</footer>
