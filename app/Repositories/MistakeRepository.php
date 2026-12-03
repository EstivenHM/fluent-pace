<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class MistakeRepository
{
    /**
     * Records or increments wrong attempts for a user's exercises in a lesson.
     *
     * @param array<int, array<string, mixed>> $mistakes Each item: ['key' => string, 'type' => string]
     */
    public function recordMistakes(int $userId, int $lessonId, array $mistakes): int
    {
        if ($userId <= 0 || $lessonId <= 0 || $mistakes === []) {
            return 0;
        }

        $sql = 'INSERT INTO user_exercise_mistakes
                    (user_id, lesson_id, exercise_key, exercise_type, wrong_count, last_wrong_at, resolved_at)
                VALUES
                    (:user_id, :lesson_id, :exercise_key, :exercise_type, 1, NOW(), NULL)
                ON DUPLICATE KEY UPDATE
                    wrong_count = LEAST(65535, wrong_count + 1),
                    exercise_type = VALUES(exercise_type),
                    last_wrong_at = NOW(),
                    resolved_at = NULL';

        $stmt = Database::connection()->prepare($sql);
        $seenKeys = [];
        $recorded = 0;

        foreach ($mistakes as $item) {
            if (!is_array($item)) {
                continue;
            }

            $rawKey = trim((string) ($item['key'] ?? ($item['exercise_key'] ?? '')));
            if ($rawKey === '') {
                continue;
            }

            $exerciseKey = substr($rawKey, 0, 16);
            if (isset($seenKeys[$exerciseKey])) {
                continue;
            }
            $seenKeys[$exerciseKey] = true;

            $rawType = trim((string) ($item['type'] ?? ($item['exercise_type'] ?? 'unknown')));
            $exerciseType = substr($rawType !== '' ? $rawType : 'unknown', 0, 40);

            $stmt->execute([
                'user_id' => $userId,
                'lesson_id' => $lessonId,
                'exercise_key' => $exerciseKey,
                'exercise_type' => $exerciseType,
            ]);
            $recorded++;
        }

        return $recorded;
    }

    /**
     * Marks active mistakes as resolved for a user.
     *
     * @param array<int, string|array<string, mixed>> $resolvedKeys Strings (exercise_key) or arrays with 'key' and optional 'lesson_id'
     */
    public function markResolved(int $userId, array $resolvedKeys): int
    {
        if ($userId <= 0 || $resolvedKeys === []) {
            return 0;
        }

        $pdo = Database::connection();
        $stmtWithLesson = $pdo->prepare(
            'UPDATE user_exercise_mistakes
             SET resolved_at = NOW()
             WHERE user_id = :user_id
               AND lesson_id = :lesson_id
               AND exercise_key = :exercise_key
               AND resolved_at IS NULL'
        );
        $stmtByKeyOnly = $pdo->prepare(
            'UPDATE user_exercise_mistakes
             SET resolved_at = NOW()
             WHERE user_id = :user_id
               AND exercise_key = :exercise_key
               AND resolved_at IS NULL'
        );

        $resolvedCount = 0;

        foreach ($resolvedKeys as $entry) {
            $exerciseKey = '';
            $lessonId = 0;

            if (is_string($entry)) {
                $exerciseKey = substr(trim($entry), 0, 16);
            } elseif (is_array($entry)) {
                $exerciseKey = substr(trim((string) ($entry['key'] ?? ($entry['exercise_key'] ?? ''))), 0, 16);
                $lessonId = (int) ($entry['lesson_id'] ?? 0);
            }

            if ($exerciseKey === '') {
                continue;
            }

            if ($lessonId > 0) {
                $stmtWithLesson->execute([
                    'user_id' => $userId,
                    'lesson_id' => $lessonId,
                    'exercise_key' => $exerciseKey,
                ]);
                $resolvedCount += $stmtWithLesson->rowCount();
            } else {
                $stmtByKeyOnly->execute([
                    'user_id' => $userId,
                    'exercise_key' => $exerciseKey,
                ]);
                $resolvedCount += $stmtByKeyOnly->rowCount();
            }
        }

        return $resolvedCount;
    }

    /**
     * Finds active (unresolved) mistakes joined with their published lessons.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findActiveWithLessons(int $userId, int $limit = 10): array
    {
        if ($userId <= 0) {
            return [];
        }

        $safeLimit = max(1, min(100, $limit));

        $sql = 'SELECT
                    m.id,
                    m.user_id,
                    m.lesson_id,
                    m.exercise_key,
                    m.exercise_type,
                    m.wrong_count,
                    m.last_wrong_at,
                    l.slug AS lesson_slug,
                    l.title AS lesson_title,
                    l.cefr_level AS lesson_cefr_level,
                    l.content_json AS lesson_content_json
                FROM user_exercise_mistakes m
                INNER JOIN lessons l ON l.id = m.lesson_id
                WHERE m.user_id = :user_id
                  AND m.resolved_at IS NULL
                  AND l.is_published = 1
                ORDER BY m.last_wrong_at DESC, m.wrong_count DESC, m.id DESC
                LIMIT :limit';

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countActive(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $sql = 'SELECT COUNT(*)
                FROM user_exercise_mistakes m
                INNER JOIN lessons l ON l.id = m.lesson_id
                WHERE m.user_id = :user_id
                  AND m.resolved_at IS NULL
                  AND l.is_published = 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return (int) $stmt->fetchColumn();
    }

    public function recordDailyExercises(int $userId, int $exercisesSolved, string $activityDate): void
    {
        if ($userId <= 0 || $exercisesSolved <= 0) {
            return;
        }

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
            'exercises_solved' => $exercisesSolved,
        ]);
    }
}
