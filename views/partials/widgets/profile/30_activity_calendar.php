<?php

declare(strict_types=1);

use App\Core\View;

$calendarData = is_array($widgets['activity_calendar'] ?? null) ? $widgets['activity_calendar'] : null;
if ($calendarData === null) {
    return;
}

$weeks = is_array($calendarData['weeks'] ?? null) ? $calendarData['weeks'] : [];
$weeksCount = (int) ($calendarData['weeks_count'] ?? count($weeks));
$activeDays = (int) ($calendarData['active_days'] ?? 0);
$totalLessons = (int) ($calendarData['total_lessons'] ?? 0);
$totalExercises = (int) ($calendarData['total_exercises'] ?? 0);
?>
<section class="fp-card fp-calendar-card" aria-labelledby="fp-activity-calendar-heading">
    <div class="fp-calendar-header">
        <div>
            <h2 class="fp-section-title fp-calendar-title" id="fp-activity-calendar-heading">
                Actividad de las últimas <?= View::e($weeksCount) ?> semanas
            </h2>
            <p class="fp-calendar-subtitle">
                <?= View::e($activeDays) ?> <?= $activeDays === 1 ? 'día activo' : 'días activos' ?>
                &middot;
                <?= View::e($totalLessons) ?> <?= $totalLessons === 1 ? 'lección' : 'lecciones' ?>
                &middot;
                <?= View::e($totalExercises) ?> ejercicios
            </p>
        </div>
    </div>

    <div class="fp-calendar-scroll">
        <div class="fp-calendar-grid" role="grid" aria-label="Calendario de actividad diaria">
            <?php foreach ($weeks as $weekIndex => $weekDays): ?>
                <div class="fp-cal-week" role="row">
                    <?php foreach ($weekDays as $day): ?>
                        <?php
                        $level = max(0, min(4, (int) ($day['level'] ?? 0)));
                        $label = (string) ($day['label'] ?? $day['date'] ?? '');
                        $lessons = (int) ($day['lessons'] ?? 0);
                        $exercises = (int) ($day['exercises'] ?? 0);
                        if ($lessons === 0 && $exercises === 0) {
                            $tooltip = $label . ': Sin actividad';
                        } else {
                            $lessonsText = $lessons . ' ' . ($lessons === 1 ? 'lección' : 'lecciones');
                            $exercisesText = $exercises . ' ' . ($exercises === 1 ? 'ejercicio' : 'ejercicios');
                            $tooltip = $label . ': ' . $lessonsText . ', ' . $exercisesText;
                        }
                        ?>
                        <span
                            class="fp-cal-cell fp-cal-level-<?= View::e($level) ?>"
                            role="gridcell"
                            title="<?= View::e($tooltip) ?>"
                            aria-label="<?= View::e($tooltip) ?>"
                        ></span>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="fp-calendar-legend" aria-hidden="true">
        <span class="fp-calendar-legend-label">Menos</span>
        <span class="fp-cal-cell fp-cal-level-0"></span>
        <span class="fp-cal-cell fp-cal-level-1"></span>
        <span class="fp-cal-cell fp-cal-level-2"></span>
        <span class="fp-cal-cell fp-cal-level-3"></span>
        <span class="fp-cal-cell fp-cal-level-4"></span>
        <span class="fp-calendar-legend-label">Más</span>
    </div>
</section>
