<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ExerciseStatsRepository
{
    /**
     * Upserts aggregated attempt/wrong counters for a batch of exercises in a lesson.
     *
     * @param array<int, array{key: string, type: string, correct: bool}> $items
     */
    public function recordBatch(int $lessonId, array $items): int
    {
        if ($lessonId <= 0 || $items === []) {
            return 0;
        }

        $pdo = Database::connection();
        $sql = 'INSERT INTO exercise_stats (lesson_id, exercise_key, exercise_type, attempts, wrong)
                VALUES (:lesson_id, :exercise_key, :exercise_type, 1, :is_wrong)
                ON DUPLICATE KEY UPDATE
                    exercise_type = IF(:exercise_type_upd <> \'\', :exercise_type_val, exercise_type),
                    attempts = attempts + 1,
                    wrong = wrong + :is_wrong_upd';

        $stmt = $pdo->prepare($sql);
        $startedTransaction = !$pdo->inTransaction();
        $recorded = 0;

        try {
            if ($startedTransaction) {
                $pdo->beginTransaction();
            }

            foreach ($items as $item) {
                $key = substr(trim((string) ($item['key'] ?? '')), 0, 16);
                if ($key === '') {
                    continue;
                }

                $type = substr(trim((string) ($item['type'] ?? '')), 0, 40);
                $isWrong = !empty($item['correct']) ? 0 : 1;

                $stmt->execute([
                    'lesson_id' => $lessonId,
                    'exercise_key' => $key,
                    'exercise_type' => $type,
                    'is_wrong' => $isWrong,
                    'exercise_type_upd' => $type,
                    'exercise_type_val' => $type,
                    'is_wrong_upd' => $isWrong,
                ]);
                $recorded++;
            }

            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($startedTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $recorded;
    }

    /**
     * Returns exercises ordered by failure rate DESC (with attempts >= 1).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findHardestExercises(int $limit = 50): array
    {
        $safeLimit = max(1, min(200, $limit));

        $sql = 'SELECT
                    es.id,
                    es.lesson_id,
                    es.exercise_key,
                    es.exercise_type,
                    es.attempts,
                    es.wrong,
                    es.updated_at,
                    l.title AS lesson_title,
                    l.slug AS lesson_slug,
                    l.cefr_level,
                    ROUND((es.wrong / es.attempts) * 100, 1) AS error_rate
                FROM exercise_stats es
                INNER JOIN lessons l ON l.id = es.lesson_id
                WHERE es.attempts >= 1
                ORDER BY (es.wrong / es.attempts) DESC, es.wrong DESC, es.attempts DESC
                LIMIT :limit';

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue('limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
