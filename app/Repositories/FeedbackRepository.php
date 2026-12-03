<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class FeedbackRepository
{
    public function create(
        int $userId,
        string $category,
        string $subject,
        string $message,
        ?string $lessonReference,
        ?string $exerciseKey = null
    ): int {
        $stmt = Database::connection()->prepare(
            'INSERT INTO feedback_messages (user_id, category, subject, message, lesson_reference, exercise_key, status)
             VALUES (:user_id, :category, :subject, :message, :lesson_reference, :exercise_key, :status)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'category' => $category,
            'subject' => $subject,
            'message' => $message,
            'lesson_reference' => $lessonReference,
            'exercise_key' => $exerciseKey,
            'status' => 'pending',
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByUser(int $userId, int $limit = 10): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, category, subject, message, lesson_reference, exercise_key, status, created_at, resolved_at
             FROM feedback_messages
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT :limit_rows'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit_rows', max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllFiltered(?string $status, ?string $category, int $limit = 100): array
    {
        $sql = 'SELECT
                    f.id,
                    f.user_id,
                    f.category,
                    f.subject,
                    f.message,
                    f.lesson_reference,
                    f.exercise_key,
                    f.status,
                    f.created_at,
                    f.resolved_at,
                    u.display_name,
                    u.email
                FROM feedback_messages f
                INNER JOIN users u ON u.id = f.user_id
                WHERE 1 = 1';

        $params = [];
        if ($status !== null) {
            $sql .= ' AND f.status = :status';
            $params['status'] = $status;
        }
        if ($category !== null) {
            $sql .= ' AND f.category = :category';
            $params['category'] = $category;
        }

        $sql .= " ORDER BY FIELD(f.status, 'pending', 'reviewed', 'resolved'), f.created_at DESC, f.id DESC LIMIT :limit_rows";

        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit_rows', max(1, min(200, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{total: int, pending: int, reviewed: int, resolved: int}
     */
    public function countByStatus(): array
    {
        $stmt = Database::connection()->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END), 0) AS reviewed,
                COALESCE(SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END), 0) AS resolved
             FROM feedback_messages"
        );
        $row = $stmt !== false ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

        if (!is_array($row)) {
            return ['total' => 0, 'pending' => 0, 'reviewed' => 0, 'resolved' => 0];
        }

        return [
            'total' => (int) $row['total'],
            'pending' => (int) $row['pending'],
            'reviewed' => (int) $row['reviewed'],
            'resolved' => (int) $row['resolved'],
        ];
    }

    public function updateStatus(int $feedbackId, string $status): bool
    {
        $resolvedSql = $status === 'resolved' ? 'NOW()' : 'NULL';
        $stmt = Database::connection()->prepare(
            "UPDATE feedback_messages
             SET status = :status, resolved_at = {$resolvedSql}
             WHERE id = :id"
        );
        $stmt->execute([
            'status' => $status,
            'id' => $feedbackId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
