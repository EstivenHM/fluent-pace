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
                ORDER BY FIELD(l.cefr_level, \'A1\', \'A2\', \'B1\', \'B2\'), l.sort_order ASC, l.id ASC';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        $sql = 'SELECT id, slug, cefr_level, title, summary, sort_order, content_json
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
        $sql = 'SELECT id, slug, cefr_level, title, summary, sort_order, content_json
                FROM lessons
                WHERE id = :id AND is_published = 1
                LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $lesson = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($lesson) ? $lesson : null;
    }

    public function findNextLessonSlug(string $cefrLevel, int $sortOrder, int $currentId): ?string
    {
        $sql = 'SELECT slug
                FROM lessons
                WHERE is_published = 1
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
}
