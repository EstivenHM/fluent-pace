<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\GoalRepository;
use DateInterval;
use DateTimeImmutable;

final class GoalService
{
    public const DEFAULT_LESSONS_GOAL = 1;
    public const DEFAULT_EXERCISES_GOAL = 10;
    public const MIN_LESSONS_GOAL = 1;
    public const MAX_LESSONS_GOAL = 5;
    public const MIN_EXERCISES_GOAL = 10;
    public const MAX_EXERCISES_GOAL = 100;

    private GoalRepository $goalRepository;

    public function __construct(?GoalRepository $goalRepository = null)
    {
        $this->goalRepository = $goalRepository ?? new GoalRepository();
    }

    /**
     * @return array<string, mixed>
     */
    public function getDailyProgress(int $userId): array
    {
        $goalRow = $this->goalRepository->findByUserId($userId);
        $lessonsGoal = $goalRow !== null
            ? $this->clamp((int) ($goalRow['daily_lessons_goal'] ?? self::DEFAULT_LESSONS_GOAL), self::MIN_LESSONS_GOAL, self::MAX_LESSONS_GOAL)
            : self::DEFAULT_LESSONS_GOAL;
        $exercisesGoal = $goalRow !== null
            ? $this->clamp((int) ($goalRow['daily_exercises_goal'] ?? self::DEFAULT_EXERCISES_GOAL), self::MIN_EXERCISES_GOAL, self::MAX_EXERCISES_GOAL)
            : self::DEFAULT_EXERCISES_GOAL;

        $today = $this->goalRepository->getTodayActivity($userId);
        $lessonsCompleted = max(0, (int) ($today['lessons_completed'] ?? 0));
        $exercisesSolved = max(0, (int) ($today['exercises_solved'] ?? 0));

        $lessonsPercent = (int) min(100, round(($lessonsCompleted / max(1, $lessonsGoal)) * 100));
        $exercisesPercent = (int) min(100, round(($exercisesSolved / max(1, $exercisesGoal)) * 100));
        $overallPercent = max($lessonsPercent, $exercisesPercent);
        $goalMet = ($lessonsCompleted >= $lessonsGoal) || ($exercisesSolved >= $exercisesGoal);

        return [
            'lessons_goal' => $lessonsGoal,
            'exercises_goal' => $exercisesGoal,
            'lessons_completed' => $lessonsCompleted,
            'exercises_solved' => $exercisesSolved,
            'lessons_percent' => $lessonsPercent,
            'exercises_percent' => $exercisesPercent,
            'overall_percent' => $overallPercent,
            'goal_met' => $goalMet,
        ];
    }

    /**
     * @return array{lessons_goal: int, exercises_goal: int}
     */
    public function updateGoal(int $userId, int $lessonsGoal, int $exercisesGoal): array
    {
        $clampedLessons = $this->clamp($lessonsGoal, self::MIN_LESSONS_GOAL, self::MAX_LESSONS_GOAL);
        $clampedExercises = $this->clamp($exercisesGoal, self::MIN_EXERCISES_GOAL, self::MAX_EXERCISES_GOAL);

        $this->goalRepository->upsert($userId, $clampedLessons, $clampedExercises);

        return [
            'lessons_goal' => $clampedLessons,
            'exercises_goal' => $clampedExercises,
        ];
    }

    /**
     * Builds a multi-week activity calendar grid (default 12 weeks = 84 days)
     * with intensity levels 0..4.
     *
     * @return array<string, mixed>
     */
    public function getCalendarGrid(int $userId, int $weeks = 12): array
    {
        $safeWeeks = $this->clamp($weeks, 1, 52);
        $totalDays = $safeWeeks * 7;
        $activityMap = $this->goalRepository->getActivityHeatmap($userId, $totalDays);

        $today = new DateTimeImmutable('today');
        $start = $today->sub(new DateInterval('P' . ($totalDays - 1) . 'D'));

        $days = [];
        $activeDays = 0;
        $totalLessons = 0;
        $totalExercises = 0;

        for ($i = 0; $i < $totalDays; $i++) {
            $current = $start->add(new DateInterval('P' . $i . 'D'));
            $dateKey = $current->format('Y-m-d');
            $entry = $activityMap[$dateKey] ?? null;

            $lessons = $entry !== null ? (int) $entry['lessons_completed'] : 0;
            $exercises = $entry !== null ? (int) $entry['exercises_solved'] : 0;
            $level = $this->computeIntensityLevel($lessons, $exercises);

            if ($level > 0) {
                $activeDays++;
            }
            $totalLessons += $lessons;
            $totalExercises += $exercises;

            $days[] = [
                'date' => $dateKey,
                'label' => $current->format('d/m/Y'),
                'lessons' => $lessons,
                'exercises' => $exercises,
                'level' => $level,
            ];
        }

        return [
            'weeks_count' => $safeWeeks,
            'total_days' => $totalDays,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $today->format('Y-m-d'),
            'active_days' => $activeDays,
            'total_lessons' => $totalLessons,
            'total_exercises' => $totalExercises,
            'days' => $days,
            'weeks' => array_chunk($days, 7),
        ];
    }

    private function computeIntensityLevel(int $lessons, int $exercises): int
    {
        if ($lessons <= 0 && $exercises <= 0) {
            return 0;
        }

        if ($lessons < 1 && $exercises < 10) {
            return 1;
        }

        if ($lessons <= 1 && $exercises < 20) {
            return 2;
        }

        if ($lessons <= 2 && $exercises < 40) {
            return 3;
        }

        return 4;
    }

    private function clamp(int $value, int $min, int $max): int
    {
        return max($min, min($max, $value));
    }
}
