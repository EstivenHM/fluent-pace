<?php

declare(strict_types=1);

use App\Core\View;

$ctaUrl = !empty($isAuthenticated) ? View::url('/dashboard') : View::url('/register');
$ctaLabel = !empty($isAuthenticated) ? 'Ir a mis lecciones' : 'Comenzar gratis';
?>
<section class="fp-hero fp-hero-split">
    <div class="fp-hero-copy">
        <span class="fp-badge fp-badge-accent">100% gratis &bull; Sin cronómetros &bull; A1 a B2</span>
        <h1 class="fp-hero-title">Aprende inglés a tu ritmo, sin estrés ni pantallas saturadas</h1>
        <p class="fp-hero-subtitle">
            Explicaciones cortas en español, audio natural y práctica interactiva en un solo lugar.
        </p>

        <div class="fp-actions">
            <?php if (!empty($isAuthenticated)): ?>
                <a class="fp-btn fp-btn-primary fp-btn-lg" href="<?= View::e(View::url('/dashboard')) ?>">
                    Ir a mis lecciones &rarr;
                </a>
                <a class="fp-btn fp-btn-secondary fp-btn-lg" href="<?= View::e(View::url('/flashcards')) ?>">
                    Repasar flashcards
                </a>
            <?php else: ?>
                <a class="fp-btn fp-btn-primary fp-btn-lg" href="<?= View::e(View::url('/register')) ?>">
                    Comenzar gratis &rarr;
                </a>
                <a class="fp-btn fp-btn-secondary fp-btn-lg" href="<?= View::e(View::url('/login')) ?>">
                    Ya tengo cuenta
                </a>
            <?php endif; ?>
        </div>

        <div class="fp-hero-pills" aria-label="Ventajas principales">
            <span class="fp-mini-pill">Sin relojes</span>
            <span class="fp-mini-pill">Audio y voz</span>
            <span class="fp-mini-pill">Diccionario IPA</span>
            <span class="fp-mini-pill">Flashcards</span>
        </div>
    </div>

    <div class="fp-demo-widget" data-landing-demo aria-label="Prueba rápida interactiva">
        <div class="fp-demo-header">
            <span class="fp-badge">Pruébalo en 10 seg</span>
            <span class="fp-demo-counter" data-demo-counter>1 / 3</span>
        </div>

        <p class="fp-demo-question" data-demo-question>
            Completa la frase: "She ___ coffee every morning."
        </p>

        <div class="fp-demo-options" data-demo-options>
            <button type="button" class="fp-demo-opt" data-demo-option="0">drink</button>
            <button type="button" class="fp-demo-opt" data-demo-option="1">drinks</button>
            <button type="button" class="fp-demo-opt" data-demo-option="2">drinking</button>
        </div>

        <div class="fp-demo-feedback" data-demo-feedback hidden></div>

        <div class="fp-demo-footer">
            <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-demo-speak>
                <span aria-hidden="true">&#128266;</span> Escuchar frase
            </button>
            <button type="button" class="fp-btn fp-btn-ghost fp-btn-sm" data-demo-next>
                Otro ejemplo &rarr;
            </button>
        </div>
    </div>
</section>

<section class="fp-section" aria-labelledby="how-heading">
    <div class="fp-section-head">
        <h2 class="fp-section-title" id="how-heading">Así de simple es avanzar</h2>
    </div>

    <ol class="fp-stepper-strip">
        <?php foreach ($steps as $step): ?>
            <li class="fp-step-item">
                <span class="fp-step-num" aria-hidden="true"><?= View::e($step['number']) ?></span>
                <div>
                    <h3 class="fp-step-title"><?= View::e($step['title']) ?></h3>
                    <p class="fp-step-hint"><?= View::e($step['hint']) ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</section>

<section class="fp-section" aria-labelledby="levels-heading">
    <div class="fp-section-head">
        <h2 class="fp-section-title" id="levels-heading">Explora los niveles CEFR</h2>
        <p class="fp-section-subtitle">Toca un nivel para ver qué aprenderás y escuchar un ejemplo real.</p>
    </div>

    <div class="fp-level-explorer" data-tabs-group="landing-levels">
        <div class="fp-tab-bar" role="tablist" aria-label="Niveles de inglés CEFR">
            <?php foreach ($levels as $index => $level): ?>
                <button
                    type="button"
                    class="fp-tab-btn <?= $index === 0 ? 'is-active' : '' ?>"
                    role="tab"
                    id="tab-landing-<?= View::e($level['code']) ?>"
                    aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"
                    aria-controls="panel-landing-<?= View::e($level['code']) ?>"
                    data-tab-trigger="<?= View::e($level['code']) ?>"
                >
                    <span class="fp-tab-code"><?= View::e($level['code']) ?></span>
                    <span class="fp-tab-name"><?= View::e($level['name']) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <?php foreach ($levels as $index => $level): ?>
            <div
                class="fp-level-panel"
                role="tabpanel"
                id="panel-landing-<?= View::e($level['code']) ?>"
                aria-labelledby="tab-landing-<?= View::e($level['code']) ?>"
                data-tab-panel="<?= View::e($level['code']) ?>"
                <?= $index === 0 ? '' : 'hidden' ?>
            >
                <div class="fp-level-panel-main">
                    <div class="fp-level-panel-head">
                        <span class="fp-level-code fp-level-code-lg"><?= View::e($level['code']) ?></span>
                        <div>
                            <h3 class="fp-level-panel-title"><?= View::e($level['name']) ?></h3>
                            <p class="fp-card-text"><?= View::e($level['tagline']) ?></p>
                        </div>
                    </div>

                    <div class="fp-skill-chips" aria-label="Temas principales">
                        <?php foreach ($level['skills'] as $skill): ?>
                            <span class="fp-skill-chip"><?= View::e($skill) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="fp-sample-box">
                        <div class="fp-sample-text">
                            <strong>"<?= View::e($level['sample_en']) ?>"</strong>
                            <span><?= View::e($level['sample_es']) ?></span>
                        </div>
                        <button
                            type="button"
                            class="fp-btn fp-btn-secondary fp-btn-sm fp-speak-btn"
                            data-speak-text="<?= View::e($level['sample_en']) ?>"
                            aria-label="Escuchar ejemplo en inglés"
                        >
                            <span aria-hidden="true">&#128266;</span> Escuchar
                        </button>
                    </div>
                </div>

                <div class="fp-level-panel-cta">
                    <div class="fp-difficulty-meter" aria-label="Nivel <?= View::e($level['difficulty']) ?> de 4">
                        <?php for ($bar = 1; $bar <= 4; $bar++): ?>
                            <span class="fp-difficulty-dot <?= $bar <= (int) $level['difficulty'] ? 'is-filled' : '' ?>"></span>
                        <?php endfor; ?>
                    </div>
                    <a
                        class="fp-btn fp-btn-primary"
                        href="<?= View::e(!empty($isAuthenticated) ? View::url('/levels/' . $level['code']) : $ctaUrl) ?>"
                    >
                        <?= !empty($isAuthenticated) ? 'Ver clases ' . View::e($level['code']) : 'Empezar en ' . View::e($level['code']) ?> &rarr;
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
