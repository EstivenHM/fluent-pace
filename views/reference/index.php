<?php

declare(strict_types=1);

use App\Core\View;

/** @var array<string, array<string, string>> $topics */
$topics = $topics ?? [];
?>

<section class="fp-section fp-ref-hero">
    <span class="fp-badge fp-badge-accent">Referencia rápida</span>
    <h1 class="fp-ref-title">Guía de Gramática y Referencia</h1>
    <p class="fp-section-subtitle">
        Consulta fórmulas, tablas claras y practica verbos irregulares en segundos. Diseñada para resolver dudas frecuentes mientras avanzas en tus lecciones.
    </p>
</section>

<section class="fp-section">
    <div class="fp-grid fp-grid-2 fp-ref-cards">
        <?php foreach ($topics as $slug => $topic): ?>
            <article class="fp-card fp-ref-card">
                <div class="fp-ref-card-head">
                    <span class="fp-badge"><?= View::e($topic['badge'] ?? '') ?></span>
                </div>
                <h2 class="fp-card-title"><?= View::e($topic['title'] ?? '') ?></h2>
                <p class="fp-card-text"><?= View::e($topic['summary'] ?? '') ?></p>
                <div class="fp-ref-card-footer">
                    <a class="fp-btn fp-btn-primary fp-btn-sm" href="<?= View::e(View::url('/reference/' . $slug)) ?>">
                        Abrir guía
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
