<?php

declare(strict_types=1);

use App\Core\View;

$currentLevel = (string) ($level ?? 'A1');
$meta = is_array($levelMeta ?? null) ? $levelMeta : ['name' => '', 'description' => ''];
$unlocked = !empty($isUnlocked);
$requiredUnlock = (int) ($unlockThreshold ?? 80);
$requiredPass = (int) ($passThreshold ?? 70);
$percent = (int) ($progressPercent ?? 0);
$completedCount = (int) ($completedLessons ?? 0);
$totalCount = (int) ($totalLessons ?? 0);
$examData = is_array($exam ?? null) ? $exam : null;
$progress = is_array($examProgress ?? null) ? $examProgress : null;
$exercises = $examData !== null && is_array($examData['exercises'] ?? null) ? $examData['exercises'] : [];

$payloadJson = null;
if ($unlocked && $examData !== null && $exercises !== []) {
    $payloadJson = json_encode(
        [
            'lessonId' => (int) $examData['id'],
            'slug' => (string) $examData['slug'],
            'cefr_level' => $currentLevel,
            'lesson_kind' => 'checkpoint',
            'mode' => 'exam',
            'title' => (string) $examData['title'],
            'passThreshold' => $requiredPass,
            'completeUrl' => View::url('/api/exams/' . (int) $examData['id'] . '/complete'),
            'dashboardUrl' => View::url('/dashboard'),
            'exercises' => $exercises,
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
}
?>
<div class="fp-lesson-shell fp-stack">
    <div class="fp-topbar-row">
        <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/levels/' . $currentLevel)) ?>">
            &larr; Nivel <?= View::e($currentLevel) ?>
        </a>

        <div class="fp-actions" style="align-items: center; gap: 0.5rem;">
            <span class="fp-badge"><?= View::e($currentLevel) ?></span>
            <?php if ($progress !== null): ?>
                <span class="fp-badge fp-badge-accent">
                    Mejor: <?= View::e((int) ($progress['best_score'] ?? 0)) ?>%
                </span>
            <?php endif; ?>
        </div>
    </div>

    <header class="fp-lesson-header">
        <div class="fp-actions" style="align-items: center; gap: 0.6rem; margin-bottom: 0.35rem;">
            <span class="fp-level-code"><?= View::e($currentLevel) ?></span>
            <h1 class="fp-lesson-title" style="margin: 0;">
                <?= View::e($examData !== null ? $examData['title'] : ('Examen de bloque · ' . $meta['name'])) ?>
            </h1>
        </div>
        <p class="fp-card-text">
            <?php if ($examData !== null && !empty($examData['summary'])): ?>
                <?= View::e($examData['summary']) ?>
            <?php else: ?>
                Evaluación de cierre del nivel <?= View::e($currentLevel) ?> (<?= View::e($meta['name']) ?>).
                Aprueba con al menos <?= View::e($requiredPass) ?>% para acreditar el bloque.
            <?php endif; ?>
        </p>
    </header>

    <?php if (!$unlocked): ?>
        <section class="fp-card fp-summary-card">
            <span class="fp-badge">Examen bloqueado</span>
            <h2 class="fp-section-title" style="margin-top: 0.75rem;">
                Completa al menos el <?= View::e($requiredUnlock) ?>% del nivel <?= View::e($currentLevel) ?>
            </h2>
            <p class="fp-card-text">
                Tu progreso actual en <?= View::e($currentLevel) ?> es de
                <strong><?= View::e($percent) ?>%</strong>
                (<?= View::e($completedCount) ?> de <?= View::e($totalCount) ?> lecciones completadas).
                Necesitas alcanzar el <?= View::e($requiredUnlock) ?>% para desbloquear este examen de bloque.
            </p>

            <div class="fp-progress-track" style="max-width: 360px; margin: 1rem auto 0;" aria-label="Progreso del nivel <?= View::e($currentLevel) ?>">
                <div class="fp-progress-fill" style="width: <?= View::e($percent) ?>%;"></div>
            </div>

            <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem;">
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/levels/' . $currentLevel)) ?>">
                    Continuar lecciones de <?= View::e($currentLevel) ?> &rarr;
                </a>
                <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/dashboard')) ?>">
                    Volver al mapa
                </a>
            </div>
        </section>
    <?php elseif ($examData === null || $exercises === []): ?>
        <section class="fp-card fp-summary-card">
            <span class="fp-badge">Nivel <?= View::e($currentLevel) ?></span>
            <h2 class="fp-section-title" style="margin-top: 0.75rem;">
                No hay examen publicado para este nivel
            </h2>
            <p class="fp-card-text">
                Ya alcanzaste el <?= View::e($percent) ?>% del nivel <?= View::e($currentLevel) ?>, pero todavía no se ha publicado un examen de bloque para este nivel.
            </p>
            <div class="fp-actions" style="justify-content: center; margin-top: 1.25rem;">
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/levels/' . $currentLevel)) ?>">
                    Ver lecciones de <?= View::e($currentLevel) ?> &rarr;
                </a>
                <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/dashboard')) ?>">
                    Volver al mapa
                </a>
            </div>
        </section>
    <?php else: ?>
        <section class="fp-card fp-stack" data-lesson-practice>
            <div class="fp-practice-topbar">
                <span class="fp-help-text" style="margin: 0; font-weight: 600;" data-progress-label>
                    Ejercicio 1 de <?= View::e(count($exercises)) ?>
                </span>
                <span class="fp-badge">Nota mínima: <?= View::e($requiredPass) ?>%</span>
            </div>

            <div class="fp-progress-track">
                <div class="fp-progress-fill" data-progress-bar style="width: 0%;"></div>
            </div>

            <div data-exercise-stage></div>
        </section>

        <section class="fp-card fp-summary-card" data-lesson-summary hidden>
            <span class="fp-badge fp-badge-accent" data-summary-badge>Examen finalizado</span>
            <h2 class="fp-section-title" style="margin-top: 0.75rem;">Resultado del examen <?= View::e($currentLevel) ?></h2>
            <p class="fp-summary-score" data-summary-score>0%</p>
            <p class="fp-card-text" data-summary-status>Guardando tu resultado...</p>
            <p class="fp-help-text" style="margin: 0.35rem 0 0;">
                Puntaje mínimo para aprobar: <?= View::e($requiredPass) ?>%.
            </p>

            <div class="fp-actions" style="justify-content: center; margin-top: 1.5rem;">
                <button type="button" class="fp-btn fp-btn-secondary" data-retry-lesson>
                    Reintentar examen
                </button>
                <button type="button" class="fp-btn fp-btn-primary" data-retry-save hidden>
                    Reintentar guardado
                </button>
                <a class="fp-btn fp-btn-secondary" href="<?= View::e(View::url('/levels/' . $currentLevel)) ?>">
                    Ver nivel <?= View::e($currentLevel) ?>
                </a>
                <a class="fp-btn fp-btn-primary" href="<?= View::e(View::url('/dashboard')) ?>">
                    Volver al mapa
                </a>
            </div>
        </section>

        <script type="application/json" id="fp-lesson-payload"><?= $payloadJson ?: '{}' ?></script>
    <?php endif; ?>
</div>
