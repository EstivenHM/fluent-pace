<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;
use App\Services\GoalService;

$goalData = is_array($widgets['daily_goal'] ?? null) ? $widgets['daily_goal'] : null;
if ($goalData === null) {
    return;
}

$lessonsGoal = (int) ($goalData['lessons_goal'] ?? GoalService::DEFAULT_LESSONS_GOAL);
$exercisesGoal = (int) ($goalData['exercises_goal'] ?? GoalService::DEFAULT_EXERCISES_GOAL);
$lessonsCompleted = (int) ($goalData['lessons_completed'] ?? 0);
$exercisesSolved = (int) ($goalData['exercises_solved'] ?? 0);
$lessonsPercent = (int) ($goalData['lessons_percent'] ?? 0);
$exercisesPercent = (int) ($goalData['exercises_percent'] ?? 0);
$overallPercent = (int) ($goalData['overall_percent'] ?? 0);
$goalMet = !empty($goalData['goal_met']);
?>
<section class="fp-card fp-goal-card <?= $goalMet ? 'is-goal-met' : '' ?>" aria-labelledby="fp-daily-goal-heading">
    <div class="fp-goal-header">
        <div>
            <h2 class="fp-goal-title" id="fp-daily-goal-heading">Meta diaria</h2>
            <p class="fp-goal-subtitle">
                Hoy: <?= View::e($lessonsCompleted) ?>/<?= View::e($lessonsGoal) ?>
                <?= $lessonsGoal === 1 ? 'lección' : 'lecciones' ?>
                &middot;
                <?= View::e($exercisesSolved) ?>/<?= View::e($exercisesGoal) ?> ejercicios
            </p>
        </div>

        <span class="fp-badge <?= $goalMet ? 'fp-badge-accent' : '' ?>">
            <?= $goalMet ? '¡Meta cumplida!' : View::e($overallPercent) . '%' ?>
        </span>
    </div>

    <div class="fp-goal-bars">
        <div class="fp-goal-metric">
            <div class="fp-goal-metric-row">
                <span class="fp-goal-metric-label">Lecciones</span>
                <span class="fp-goal-metric-value">
                    <?= View::e($lessonsCompleted) ?> / <?= View::e($lessonsGoal) ?> (<?= View::e($lessonsPercent) ?>%)
                </span>
            </div>
            <div
                class="fp-progress-track fp-goal-track"
                role="progressbar"
                aria-label="Progreso diario de lecciones"
                aria-valuenow="<?= View::e($lessonsPercent) ?>"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div class="fp-progress-fill fp-goal-fill" style="width: <?= View::e($lessonsPercent) ?>%;"></div>
            </div>
        </div>

        <div class="fp-goal-metric">
            <div class="fp-goal-metric-row">
                <span class="fp-goal-metric-label">Ejercicios</span>
                <span class="fp-goal-metric-value">
                    <?= View::e($exercisesSolved) ?> / <?= View::e($exercisesGoal) ?> (<?= View::e($exercisesPercent) ?>%)
                </span>
            </div>
            <div
                class="fp-progress-track fp-goal-track"
                role="progressbar"
                aria-label="Progreso diario de ejercicios"
                aria-valuenow="<?= View::e($exercisesPercent) ?>"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div class="fp-progress-fill fp-goal-fill fp-goal-fill-accent" style="width: <?= View::e($exercisesPercent) ?>%;"></div>
            </div>
        </div>
    </div>

    <details class="fp-goal-details">
        <summary class="fp-goal-summary">Ajustar meta diaria</summary>
        <form class="fp-goal-form" method="post" action="<?= View::e(View::url('/goals')) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="redirect_to" value="/dashboard">

            <div class="fp-goal-form-fields">
                <div class="fp-form-group fp-goal-field">
                    <label class="fp-label" for="fp-goal-lessons">Lecciones por día (1–5)</label>
                    <input
                        class="fp-input"
                        type="number"
                        id="fp-goal-lessons"
                        name="daily_lessons_goal"
                        min="<?= View::e(GoalService::MIN_LESSONS_GOAL) ?>"
                        max="<?= View::e(GoalService::MAX_LESSONS_GOAL) ?>"
                        step="1"
                        value="<?= View::e($lessonsGoal) ?>"
                        required
                    >
                </div>

                <div class="fp-form-group fp-goal-field">
                    <label class="fp-label" for="fp-goal-exercises">Ejercicios por día (10–100)</label>
                    <input
                        class="fp-input"
                        type="number"
                        id="fp-goal-exercises"
                        name="daily_exercises_goal"
                        min="<?= View::e(GoalService::MIN_EXERCISES_GOAL) ?>"
                        max="<?= View::e(GoalService::MAX_EXERCISES_GOAL) ?>"
                        step="5"
                        value="<?= View::e($exercisesGoal) ?>"
                        required
                    >
                </div>
            </div>

            <div class="fp-goal-form-actions">
                <button type="submit" class="fp-btn fp-btn-primary fp-btn-sm">Guardar meta</button>
            </div>
        </form>
    </details>
</section>
