<?php

declare(strict_types=1);

use App\Core\View;
?>
<section class="fp-hero">
    <span class="fp-badge fp-badge-accent">Plataforma gratuita &bull; A1 a B2</span>
    <h1 class="fp-hero-title">Aprende inglés con explicaciones claras y práctica sin prisas</h1>
    <p class="fp-hero-subtitle">
        Domina gramática, vocabulario, comprensión auditiva y pronunciación a tu propio ritmo.
        Sin cronómetros estresantes ni muros de pago.
    </p>
    <div class="fp-actions">
        <?php if (!empty($isAuthenticated)): ?>
            <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/dashboard')) ?>">Ir a mis lecciones</a>
            <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/profile')) ?>">Ver mi progreso</a>
        <?php else: ?>
            <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/register')) ?>">Comenzar gratis</a>
            <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/login')) ?>">Ya tengo cuenta</a>
        <?php endif; ?>
    </div>
</section>

<section class="fp-section" aria-labelledby="features-heading">
    <h2 class="fp-section-title" id="features-heading">Diseñado para avanzar de verdad</h2>
    <p class="fp-section-subtitle">
        Cada lección combina teoría directa en español con ejercicios interactivos instantáneos.
    </p>
    <div class="fp-grid fp-grid-3">
        <?php foreach ($features as $feature): ?>
            <article class="fp-card">
                <span class="fp-badge"><?= View::e($feature['badge']) ?></span>
                <h3 class="fp-card-title"><?= View::e($feature['title']) ?></h3>
                <p class="fp-card-text"><?= View::e($feature['description']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="fp-section" aria-labelledby="levels-heading">
    <h2 class="fp-section-title" id="levels-heading">Ruta por niveles CEFR</h2>
    <p class="fp-section-subtitle">
        Avanza paso a paso desde tus primeras frases hasta conversaciones fluidas.
    </p>
    <div class="fp-grid fp-grid-2 fp-grid-4">
        <?php foreach ($levels as $level): ?>
            <article class="fp-card">
                <span class="fp-level-code"><?= View::e($level['code']) ?></span>
                <h3 class="fp-card-title"><?= View::e($level['name']) ?></h3>
                <p class="fp-card-text"><?= View::e($level['description']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
