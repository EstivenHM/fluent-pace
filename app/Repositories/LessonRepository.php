<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class LessonRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllPublishedWithUserProgress(int $userId): array
    {
        $sql = 'SELECT
                    l.id,
                    l.slug,
                    l.cefr_level,
                    l.title,
                    l.summary,
                    l.sort_order,
                    COALESCE(p.best_score, 0) AS best_score,
                    COALESCE(p.attempts_count, 0) AS attempts_count,
                    COALESCE(p.is_completed, 0) AS is_completed,
                    p.last_practiced_at
                FROM lessons l
                LEFT JOIN user_lesson_progress p
                    ON p.lesson_id = l.id AND p.user_id = :user_id
                WHERE l.is_published = 1
                  AND l.lesson_kind = \'lesson\'
                ORDER BY FIELD(l.cefr_level, \'A1\', \'A2\', \'B1\', \'B2\'), l.sort_order ASC, l.id ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array{total: int, completed: int}
     */
    public function getLevelProgressStats(int $userId, string $cefrLevel): array
    {
        $sql = 'SELECT
                    COUNT(l.id) AS total_lessons,
                    COALESCE(SUM(CASE WHEN p.is_completed = 1 THEN 1 ELSE 0 END), 0) AS completed_lessons
                FROM lessons l
                LEFT JOIN user_lesson_progress p
                    ON p.lesson_id = l.id AND p.user_id = :user_id
                WHERE l.is_published = 1
                  AND l.lesson_kind = \'lesson\'
                  AND l.cefr_level = :cefr_level';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'cefr_level' => $cefrLevel,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int) ($row['total_lessons'] ?? 0),
            'completed' => (int) ($row['completed_lessons'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findPublishedByLevelPaginated(int $userId, string $cefrLevel, int $limit, int $offset): array
    {
        $sql = 'SELECT
                    l.id,
                    l.slug,
                    l.cefr_level,
                    l.title,
                    l.summary,
                    l.sort_order,
                    COALESCE(p.best_score, 0) AS best_score,
                    COALESCE(p.attempts_count, 0) AS attempts_count,
                    COALESCE(p.is_completed, 0) AS is_completed,
                    p.last_practiced_at
                FROM lessons l
                LEFT JOIN user_lesson_progress p
                    ON p.lesson_id = l.id AND p.user_id = :user_id
                WHERE l.is_published = 1
                  AND l.lesson_kind = \'lesson\'
                  AND l.cefr_level = :cefr_level
                ORDER BY l.sort_order ASC, l.id ASC
                LIMIT :limit OFFSET :offset';

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('cefr_level', $cefrLevel, PDO::PARAM_STR);
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        $sql = 'SELECT id, slug, lesson_kind, cefr_level, title, summary, sort_order, content_json
                FROM lessons
                WHERE slug = :slug AND is_published = 1
                LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        $lesson = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($lesson) ? $lesson : null;
    }

    public function findPublishedById(int $id): ?array
    {
        $sql = 'SELECT id, slug, lesson_kind, cefr_level, title, summary, sort_order, content_json
                FROM lessons
                WHERE id = :id AND is_published = 1
                LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $lesson = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($lesson) ? $lesson : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findPublishedByKind(string $kind, ?string $cefrLevel = null): array
    {
        $sql = 'SELECT id, slug, lesson_kind, cefr_level, title, summary, sort_order, content_json
                FROM lessons
                WHERE is_published = 1
                  AND lesson_kind = :lesson_kind';

        $params = ['lesson_kind' => $kind];
        if ($cefrLevel !== null) {
            $sql .= ' AND cefr_level = :cefr_level';
            $params['cefr_level'] = $cefrLevel;
        }

        $sql .= " ORDER BY FIELD(cefr_level, 'A1', 'A2', 'B1', 'B2'), sort_order ASC, id ASC";

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findNextLessonSlug(string $cefrLevel, int $sortOrder, int $currentId): ?string
    {
        $sql = 'SELECT slug
                FROM lessons
                WHERE is_published = 1
                  AND lesson_kind = \'lesson\'
                  AND cefr_level = :cefr_level
                  AND (sort_order > :sort_order_gt OR (sort_order = :sort_order_eq AND id > :current_id))
                ORDER BY sort_order ASC, id ASC
                LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'cefr_level' => $cefrLevel,
            'sort_order_gt' => $sortOrder,
            'sort_order_eq' => $sortOrder,
            'current_id' => $currentId,
        ]);

        $slug = $stmt->fetchColumn();

        return is_string($slug) && $slug !== '' ? $slug : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllForAdmin(?string $levelFilter = null, ?string $kindFilter = null): array
    {
        $sql = 'SELECT
                    l.id,
                    l.slug,
                    l.lesson_kind,
                    l.cefr_level,
                    l.title,
                    l.summary,
                    l.sort_order,
                    l.is_published,
                    l.updated_at,
                    COUNT(p.id) AS learners_count
                FROM lessons l
                LEFT JOIN user_lesson_progress p ON p.lesson_id = l.id
                WHERE 1 = 1';

        $params = [];
        if ($levelFilter !== null) {
            $sql .= ' AND l.cefr_level = :cefr_level';
            $params['cefr_level'] = $levelFilter;
        }
        if ($kindFilter !== null) {
            $sql .= ' AND l.lesson_kind = :lesson_kind';
            $params['lesson_kind'] = $kindFilter;
        }

        $sql .= " GROUP BY l.id, l.slug, l.lesson_kind, l.cefr_level, l.title, l.summary, l.sort_order, l.is_published, l.updated_at
                  ORDER BY FIELD(l.cefr_level, 'A1', 'A2', 'B1', 'B2'), l.sort_order ASC, l.id DESC";

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function upsertFromImport(
        string $slug,
        string $cefrLevel,
        string $title,
        string $summary,
        int $sortOrder,
        string $contentJson,
        bool $isPublished,
        ?int $createdBy,
        string $lessonKind = 'lesson'
    ): int {
        $stmt = Database::connection()->prepare(
            'INSERT INTO lessons
                (slug, lesson_kind, cefr_level, title, summary, sort_order, content_json, is_published, created_by)
             VALUES
                (:slug, :lesson_kind, :cefr_level, :title, :summary, :sort_order, :content_json, :is_published, :created_by)
             ON DUPLICATE KEY UPDATE
                lesson_kind = VALUES(lesson_kind),
                cefr_level = VALUES(cefr_level),
                title = VALUES(title),
                summary = VALUES(summary),
                sort_order = VALUES(sort_order),
                content_json = VALUES(content_json),
                is_published = VALUES(is_published)'
        );

        $stmt->execute([
            'slug' => $slug,
            'lesson_kind' => $lessonKind,
            'cefr_level' => $cefrLevel,
            'title' => $title,
            'summary' => $summary,
            'sort_order' => $sortOrder,
            'content_json' => $contentJson,
            'is_published' => $isPublished ? 1 : 0,
            'created_by' => $createdBy,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public function togglePublished(int $lessonId): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE lessons SET is_published = IF(is_published = 1, 0, 1) WHERE id = :id'
        );
        $stmt->execute(['id' => $lessonId]);

        return $stmt->rowCount() > 0;
    }

    public function deleteById(int $lessonId): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM lessons WHERE id = :id');
        $stmt->execute(['id' => $lessonId]);

        return $stmt->rowCount() > 0;
    }

    public function findAiCacheByHash(string $promptHash): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT cefr_level, topic, generated_json, created_at
             FROM ai_generation_cache
             WHERE prompt_hash = :prompt_hash
             LIMIT 1'
        );
        $stmt->execute(['prompt_hash' => $promptHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function saveAiCache(string $promptHash, string $cefrLevel, string $topic, string $generatedJson): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO ai_generation_cache (prompt_hash, cefr_level, topic, generated_json)
             VALUES (:prompt_hash, :cefr_level, :topic, :generated_json)
             ON DUPLICATE KEY UPDATE
                generated_json = VALUES(generated_json)'
        );
        $stmt->execute([
            'prompt_hash' => $promptHash,
            'cefr_level' => $cefrLevel,
            'topic' => $topic,
            'generated_json' => $generatedJson,
        ]);
    }
}
