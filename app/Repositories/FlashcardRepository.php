<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class FlashcardRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllByUser(int $userId, ?string $statusFilter = null): array
    {
        $sql = 'SELECT id, word, translation_hint, cefr_level, status, review_count, last_reviewed_at
                FROM user_flashcards
                WHERE user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($statusFilter === 'review_later' || $statusFilter === 'mastered') {
            $sql .= ' AND status = :status';
            $params['status'] = $statusFilter;
        }

        $sql .= " ORDER BY FIELD(status, 'review_later', 'mastered'), last_reviewed_at ASC, id DESC";

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{total: int, review_later: int, mastered: int}
     */
    public function countByStatus(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = 'review_later' THEN 1 ELSE 0 END), 0) AS review_later,
                COALESCE(SUM(CASE WHEN status = 'mastered' THEN 1 ELSE 0 END), 0) AS mastered
             FROM user_flashcards
             WHERE user_id = :user_id"
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return ['total' => 0, 'review_later' => 0, 'mastered' => 0];
        }

        return [
            'total' => (int) $row['total'],
            'review_later' => (int) $row['review_later'],
            'mastered' => (int) $row['mastered'],
        ];
    }

    /**
     * @param array<int, array{word: string, translation_hint: string, cefr_level: string, status: string}> $items
     */
    public function upsertBatch(int $userId, array $items): int
    {
        if ($items === []) {
            return 0;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO user_flashcards
                    (user_id, word, translation_hint, cefr_level, status, review_count, last_reviewed_at)
                 VALUES
                    (:user_id, :word, :translation_hint, :cefr_level, :status, 1, NOW())
                 ON DUPLICATE KEY UPDATE
                    translation_hint = IF(VALUES(translation_hint) <> '', VALUES(translation_hint), translation_hint),
                    cefr_level = VALUES(cefr_level),
                    status = VALUES(status),
                    review_count = review_count + 1,
                    last_reviewed_at = NOW()"
            );

            $synced = 0;
            foreach ($items as $item) {
                $stmt->execute([
                    'user_id' => $userId,
                    'word' => $item['word'],
                    'translation_hint' => $item['translation_hint'],
                    'cefr_level' => $item['cefr_level'],
                    'status' => $item['status'],
                ]);
                $synced++;
            }

            $pdo->commit();

            return $synced;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
