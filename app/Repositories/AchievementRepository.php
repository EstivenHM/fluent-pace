<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AchievementRepository
{
    /**
     * @return array<int, string>
     */
    public function findUnlockedKeys(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT achievement_key
             FROM user_achievements
             WHERE user_id = :user_id
             ORDER BY unlocked_at ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!is_array($rows)) {
            return [];
        }

        return array_values(array_map(static fn ($v): string => (string) $v, $rows));
    }

    /**
     * Returns unlocked achievements keyed by achievement_key => unlocked_at datetime string.
     *
     * @return array<string, string>
     */
    public function findUnlockedWithDates(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT achievement_key, unlocked_at
             FROM user_achievements
             WHERE user_id = :user_id
             ORDER BY unlocked_at ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!is_array($rows)) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            $key = (string) ($row['achievement_key'] ?? '');
            if ($key !== '') {
                $result[$key] = (string) ($row['unlocked_at'] ?? '');
            }
        }

        return $result;
    }

    /**
     * Unlocks an achievement for a user if not already unlocked.
     * Returns true only when newly inserted.
     */
    public function unlock(int $userId, string $key): bool
    {
        $stmt = Database::connection()->prepare(
            'INSERT IGNORE INTO user_achievements (user_id, achievement_key, unlocked_at)
             VALUES (:user_id, :achievement_key, NOW())'
        );
        $stmt->execute([
            'user_id' => $userId,
            'achievement_key' => $key,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Returns milestone statistics needed to evaluate all achievements.
     *
     * @return array{
     *     completed_lessons: int,
     *     mastered_flashcards: int,
     *     current_streak: int,
     *     longest_streak: int,
     *     levels: array<string, array{total: int, completed: int}>
     * }
     */
    public function getUserMilestoneStats(int $userId): array
    {
        $pdo = Database::connection();

        $completedStmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM user_lesson_progress
             WHERE user_id = :user_id AND is_completed = 1'
        );
        $completedStmt->execute(['user_id' => $userId]);
        $completedLessons = (int) $completedStmt->fetchColumn();

        $flashcardStmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM user_flashcards
             WHERE user_id = :user_id AND status = :status'
        );
        $flashcardStmt->execute([
            'user_id' => $userId,
            'status' => 'mastered',
        ]);
        $masteredFlashcards = (int) $flashcardStmt->fetchColumn();

        $streakStmt = $pdo->prepare(
            'SELECT current_streak, longest_streak
             FROM user_streaks
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $streakStmt->execute(['user_id' => $userId]);
        $streakRow = $streakStmt->fetch(PDO::FETCH_ASSOC);

        $currentStreak = is_array($streakRow) ? (int) ($streakRow['current_streak'] ?? 0) : 0;
        $longestStreak = is_array($streakRow) ? (int) ($streakRow['longest_streak'] ?? 0) : 0;

        $levels = [
            'A1' => ['total' => 0, 'completed' => 0],
            'A2' => ['total' => 0, 'completed' => 0],
            'B1' => ['total' => 0, 'completed' => 0],
            'B2' => ['total' => 0, 'completed' => 0],
        ];

        $levelStmt = $pdo->prepare(
            'SELECT
                l.cefr_level,
                COUNT(l.id) AS total_lessons,
                COALESCE(SUM(CASE WHEN p.is_completed = 1 THEN 1 ELSE 0 END), 0) AS completed_lessons
             FROM lessons l
             LEFT JOIN user_lesson_progress p
                ON p.lesson_id = l.id AND p.user_id = :user_id
             WHERE l.is_published = 1
               AND l.lesson_kind = :lesson_kind
             GROUP BY l.cefr_level'
        );
        $levelStmt->execute([
            'user_id' => $userId,
            'lesson_kind' => 'lesson',
        ]);
        $levelRows = $levelStmt->fetchAll(PDO::FETCH_ASSOC);

        if (is_array($levelRows)) {
            foreach ($levelRows as $row) {
                $code = strtoupper((string) ($row['cefr_level'] ?? ''));
                if (isset($levels[$code])) {
                    $levels[$code] = [
                        'total' => (int) ($row['total_lessons'] ?? 0),
                        'completed' => (int) ($row['completed_lessons'] ?? 0),
                    ];
                }
            }
        }

        return [
            'completed_lessons' => $completedLessons,
            'mastered_flashcards' => $masteredFlashcards,
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'levels' => $levels,
        ];
    }
}
