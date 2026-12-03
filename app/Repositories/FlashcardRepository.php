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
     * Finds user flashcards with SRS columns, sorted with due cards first.
     * When $onlyDue is true, only cards with next_review_at IS NULL OR next_review_at <= CURDATE() are returned.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findDueByUser(int $userId, ?string $statusFilter = null, bool $onlyDue = false): array
    {
        $sql = 'SELECT id, word, translation_hint, cefr_level, status, review_count, last_reviewed_at,
                       ease_factor, interval_days, next_review_at,
                       CASE WHEN next_review_at IS NULL OR next_review_at <= CURDATE() THEN 1 ELSE 0 END AS is_due
                FROM user_flashcards
                WHERE user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($statusFilter === 'review_later' || $statusFilter === 'mastered') {
            $sql .= ' AND status = :status';
            $params['status'] = $statusFilter;
        }

        if ($onlyDue) {
            $sql .= ' AND (next_review_at IS NULL OR next_review_at <= CURDATE())';
        }

        $sql .= " ORDER BY
                    CASE WHEN next_review_at IS NULL OR next_review_at <= CURDATE() THEN 0 ELSE 1 END ASC,
                    CASE WHEN next_review_at IS NULL THEN 0 ELSE 1 END ASC,
                    next_review_at ASC,
                    FIELD(status, 'review_later', 'mastered'),
                    last_reviewed_at ASC,
                    id DESC";

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countDueByUser(int $userId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) AS due_count
             FROM user_flashcards
             WHERE user_id = :user_id
               AND (next_review_at IS NULL OR next_review_at <= CURDATE())'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? (int) ($row['due_count'] ?? 0) : 0;
    }

    /**
     * Fetches existing SRS metadata for a list of words belonging to a user, keyed by lowercase word.
     *
     * @param array<int, string> $words
     * @return array<string, array<string, mixed>>
     */
    public function findByUserAndWords(int $userId, array $words): array
    {
        $cleanWords = [];
        foreach ($words as $word) {
            $trimmed = trim((string) $word);
            if ($trimmed !== '') {
                $cleanWords[] = $trimmed;
            }
        }

        if ($cleanWords === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($cleanWords), '?'));
        $sql = "SELECT id, word, status, review_count, ease_factor, interval_days, next_review_at
                FROM user_flashcards
                WHERE user_id = ? AND word IN ({$placeholders})";

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(array_merge([$userId], $cleanWords));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $indexed = [];
        foreach ($rows as $row) {
            $key = strtolower((string) ($row['word'] ?? ''));
            if ($key !== '') {
                $indexed[$key] = $row;
            }
        }

        return $indexed;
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

    /**
     * @param array<int, array{
     *   word: string,
     *   translation_hint: string,
     *   cefr_level: string,
     *   status: string,
     *   ease_factor: float,
     *   interval_days: int,
     *   next_review_at: ?string
     * }> $items
     */
    public function upsertBatchWithSrs(int $userId, array $items): int
    {
        if ($items === []) {
            return 0;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO user_flashcards
                    (user_id, word, translation_hint, cefr_level, status, review_count, last_reviewed_at, ease_factor, interval_days, next_review_at)
                 VALUES
                    (:user_id, :word, :translation_hint, :cefr_level, :status, 1, NOW(), :ease_factor, :interval_days, :next_review_at)
                 ON DUPLICATE KEY UPDATE
                    translation_hint = IF(VALUES(translation_hint) <> '', VALUES(translation_hint), translation_hint),
                    cefr_level = VALUES(cefr_level),
                    status = VALUES(status),
                    review_count = review_count + 1,
                    last_reviewed_at = NOW(),
                    ease_factor = VALUES(ease_factor),
                    interval_days = VALUES(interval_days),
                    next_review_at = VALUES(next_review_at)"
            );

            $synced = 0;
            foreach ($items as $item) {
                $stmt->execute([
                    'user_id' => $userId,
                    'word' => $item['word'],
                    'translation_hint' => $item['translation_hint'],
                    'cefr_level' => $item['cefr_level'],
                    'status' => $item['status'],
                    'ease_factor' => $item['ease_factor'],
                    'interval_days' => $item['interval_days'],
                    'next_review_at' => $item['next_review_at'],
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
