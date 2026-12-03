<?php

declare(strict_types=1);

use App\Core\View;

$reviewDue = is_array($widgets['review_due'] ?? null) ? $widgets['review_due'] : null;
$dueCount = (int) ($reviewDue['due_count'] ?? 0);

if ($dueCount <= 0) {
    return;
}

$cardWord = $dueCount === 1 ? 'tarjeta' : 'tarjetas';
?>
<section class="fp-card fp-topbar-row" aria-label="Repaso de flashcards pendiente">
    <div>
        <span class="fp-badge fp-badge-streak" style="margin-bottom: 0.35rem;">Repaso espaciado</span>
        <p class="fp-card-text" style="margin: 0; font-weight: 600; color: var(--fp-text);">
            Tienes <?= View::e($dueCount) ?> <?= View::e($cardWord) ?> para repasar hoy
        </p>
    </div>
    <a class="fp-btn fp-btn-primary fp-btn-sm" href="<?= View::e(View::url('/flashcards')) ?>">
        Repasar ahora &rarr;
    </a>
</section>
