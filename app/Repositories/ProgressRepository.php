<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class ProgressRepository
{
    public function findUserLessonProgress(int $userId, int $lessonId): ?array
    {
        $sql = 'SELECT best_score, attempts_count, is_completed, first_completed_at, last_practiced_at
                FROM user_lesson_progress
                WHERE user_id = :user_id AND lesson_id = :lesson_id
                LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'lesson_id' => $lessonId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function hasCompletedLevel(int $userId, string $cefrLevel): bool
    {
        $sql = 'SELECT
                    COUNT(l.id) AS total_lessons,
                    SUM(CASE WHEN p.is_completed = 1 THEN 1 ELSE 0 END) AS completed_lessons
                FROM lessons l
                LEFT JOIN user_lesson_progress p
                    ON p.lesson_id = l.id AND p.user_id = :user_id
                WHERE l.is_published = 1
                  AND l.cefr_level = :cefr_level';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'cefr_level' => strtoupper(trim($cefrLevel)),
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return false;
        }

        $total = (int) ($row['total_lessons'] ?? 0);
        $completed = (int) ($row['completed_lessons'] ?? 0);

        return $total > 0 && $completed >= $total;
    }

    /**
     * @return array{current_streak: int, longest_streak: int, last_activity_date: ?string}
     */
    public function getUserStreakSummary(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT current_streak, longest_streak, last_activity_date
             FROM user_streaks
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return [
                'current_streak' => 0,
                'longest_streak' => 0,
                'last_activity_date' => null,
            ];
        }

        return [
            'current_streak' => (int) $row['current_streak'],
            'longest_streak' => (int) $row['longest_streak'],
            'last_activity_date' => $row['last_activity_date'] !== null ? (string) $row['last_activity_date'] : null,
        ];
    }

    public function recordLessonCompletion(
        int $userId,
        int $lessonId,
        int $score,
        int $exercisesSolved,
        bool $isCompleted,
        string $activityDate
    ): array {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $firstCompletedAt = $isCompleted ? gmdate('Y-m-d H:i:s') : null;

            $progressStmt = $pdo->prepare(
                'INSERT INTO user_lesson_progress
                    (user_id, lesson_id, best_score, attempts_count, is_completed, first_completed_at, last_practiced_at)
                 VALUES
                    (:user_id, :lesson_id, :best_score, 1, :is_completed, :first_completed_at, NOW())
                 ON DUPLICATE KEY UPDATE
                    best_score = GREATEST(best_score, VALUES(best_score)),
                    attempts_count = attempts_count + 1,
                    is_completed = GREATEST(is_completed, VALUES(is_completed)),
                    first_completed_at = COALESCE(first_completed_at, VALUES(first_completed_at)),
                    last_practiced_at = NOW()'
            );
            $progressStmt->execute([
                'user_id' => $userId,
                'lesson_id' => $lessonId,
                'best_score' => $score,
                'is_completed' => $isCompleted ? 1 : 0,
                'first_completed_at' => $firstCompletedAt,
            ]);

            $dailyStmt = $pdo->prepare(
                'INSERT INTO user_daily_activity
                    (user_id, activity_date, lessons_completed, exercises_solved)
                 VALUES
                    (:user_id, :activity_date, :lessons_inc, :exercises_solved)
                 ON DUPLICATE KEY UPDATE
                    lessons_completed = lessons_completed + VALUES(lessons_completed),
                    exercises_solved = exercises_solved + VALUES(exercises_solved)'
            );
            $dailyStmt->execute([
                'user_id' => $userId,
                'activity_date' => $activityDate,
                'lessons_inc' => $isCompleted ? 1 : 0,
                'exercises_solved' => $exercisesSolved,
            ]);

            $pdo->commit();

            return $this->findUserLessonProgress($userId, $lessonId) ?? [
                'best_score' => $score,
                'attempts_count' => 1,
                'is_completed' => $isCompleted ? 1 : 0,
                'first_completed_at' => $firstCompletedAt,
                'last_practiced_at' => gmdate('Y-m-d H:i:s'),
            ];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
