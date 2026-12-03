<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PracticeRepository
{
    /**
     * Fetches published standard lessons completed by the user for a given CEFR level.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findCompletedLessonsByLevel(int $userId, string $cefrLevel): array
    {
        $sql = 'SELECT
                    l.id,
                    l.slug,
                    l.cefr_level,
                    l.title,
                    l.content_json
                FROM lessons l
                INNER JOIN user_lesson_progress p
                    ON p.lesson_id = l.id AND p.user_id = :user_id
                WHERE l.is_published = 1
                  AND l.lesson_kind = \'lesson\'
                  AND l.cefr_level = :cefr_level
                  AND p.is_completed = 1
                ORDER BY l.sort_order ASC, l.id ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'cefr_level' => $cefrLevel,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Counts completed published standard lessons per CEFR level for the user.
     *
     * @return array<string, int>
     */
    public function countCompletedLessonsByAllLevels(int $userId): array
    {
        $counts = [
            'A1' => 0,
            'A2' => 0,
            'B1' => 0,
            'B2' => 0,
        ];

        $sql = 'SELECT
                    l.cefr_level,
                    COUNT(l.id) AS completed_count
                FROM lessons l
                INNER JOIN user_lesson_progress p
                    ON p.lesson_id = l.id AND p.user_id = :user_id
                WHERE l.is_published = 1
                  AND l.lesson_kind = \'lesson\'
                  AND p.is_completed = 1
                GROUP BY l.cefr_level';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $level = (string) ($row['cefr_level'] ?? '');
            if (array_key_exists($level, $counts)) {
                $counts[$level] = (int) ($row['completed_count'] ?? 0);
            }
        }

        return $counts;
    }

    /**
     * Records daily practice activity (exercises solved only; does not alter user_lesson_progress).
     */
    public function recordDailyPracticeActivity(int $userId, int $exercisesSolved, string $activityDate): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO user_daily_activity
                (user_id, activity_date, lessons_completed, exercises_solved)
             VALUES
                (:user_id, :activity_date, 0, :exercises_solved)
             ON DUPLICATE KEY UPDATE
                exercises_solved = exercises_solved + VALUES(exercises_solved)'
        );

        $stmt->execute([
            'user_id' => $userId,
            'activity_date' => $activityDate,
            'exercises_solved' => max(0, $exercisesSolved),
        ]);
    }
}
