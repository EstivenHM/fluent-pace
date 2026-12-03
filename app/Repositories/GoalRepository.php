<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class GoalRepository
{
    public function findByUserId(int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT user_id, daily_lessons_goal, daily_exercises_goal, updated_at
             FROM user_goals
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function upsert(int $userId, int $lessonsGoal, int $exercisesGoal): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO user_goals (user_id, daily_lessons_goal, daily_exercises_goal)
             VALUES (:user_id, :daily_lessons_goal, :daily_exercises_goal)
             ON DUPLICATE KEY UPDATE
                daily_lessons_goal = VALUES(daily_lessons_goal),
                daily_exercises_goal = VALUES(daily_exercises_goal)'
        );

        $stmt->execute([
            'user_id' => $userId,
            'daily_lessons_goal' => $lessonsGoal,
            'daily_exercises_goal' => $exercisesGoal,
        ]);
    }

    /**
     * @return array{lessons_completed: int, exercises_solved: int}
     */
    public function getTodayActivity(int $userId): array
    {
        $today = date('Y-m-d');
        $stmt = Database::connection()->prepare(
            'SELECT lessons_completed, exercises_solved
             FROM user_daily_activity
             WHERE user_id = :user_id
               AND activity_date = :activity_date
             LIMIT 1'
        );
        $stmt->execute([
            'user_id' => $userId,
            'activity_date' => $today,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return [
                'lessons_completed' => 0,
                'exercises_solved' => 0,
            ];
        }

        return [
            'lessons_completed' => (int) ($row['lessons_completed'] ?? 0),
            'exercises_solved' => (int) ($row['exercises_solved'] ?? 0),
        ];
    }

    /**
     * Fetches daily activity rows for the last $days days in a single query.
     *
     * @return array<string, array{activity_date: string, lessons_completed: int, exercises_solved: int}>
     */
    public function getActivityHeatmap(int $userId, int $days = 84): array
    {
        $safeDays = max(1, $days);
        $startDate = date('Y-m-d', strtotime('-' . ($safeDays - 1) . ' days'));

        $stmt = Database::connection()->prepare(
            'SELECT activity_date, lessons_completed, exercises_solved
             FROM user_daily_activity
             WHERE user_id = :user_id
               AND activity_date >= :start_date
             ORDER BY activity_date ASC'
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = [];

        if (is_array($rows)) {
            foreach ($rows as $row) {
                $dateKey = (string) ($row['activity_date'] ?? '');
                if ($dateKey === '') {
                    continue;
                }
                $map[$dateKey] = [
                    'activity_date' => $dateKey,
                    'lessons_completed' => (int) ($row['lessons_completed'] ?? 0),
                    'exercises_solved' => (int) ($row['exercises_solved'] ?? 0),
                ];
            }
        }

        return $map;
    }
}
