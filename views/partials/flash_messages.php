<?php

declare(strict_types=1);

use App\Core\Session;
use App\Core\View;

$flashes = Session::consumeFlashes();
if ($flashes === []) {
    return;
}
?>
<div class="fp-alerts" role="status" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
        <?php
        $type = in_array($flash['type'], ['success', 'error', 'info'], true)
            ? $flash['type']
            : 'info';
        ?>
        <div class="fp-alert fp-alert-<?= View::e($type) ?>">
            <?= View::e($flash['message']) ?>
        </div>
    <?php endforeach; ?>
</div>
