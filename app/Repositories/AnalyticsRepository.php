<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AnalyticsRepository
{
    /**
     * @return array{total_users: int, students: int, admins: int, new_7d: int}
     */
    public function getUserTotals(string $cutoff7dDateTime): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT
                COUNT(*) AS total_users,
                COALESCE(SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END), 0) AS students,
                COALESCE(SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END), 0) AS admins,
                COALESCE(SUM(CASE WHEN created_at >= :cutoff_7d THEN 1 ELSE 0 END), 0) AS new_7d
             FROM users"
        );
        $stmt->execute(['cutoff_7d' => $cutoff7dDateTime]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return ['total_users' => 0, 'students' => 0, 'admins' => 0, 'new_7d' => 0];
        }

        return [
            'total_users' => (int) $row['total_users'],
            'students' => (int) $row['students'],
            'admins' => (int) $row['admins'],
            'new_7d' => (int) $row['new_7d'],
        ];
    }

    public function countActiveUsersSince(string $cutoffDate): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(DISTINCT user_id)
             FROM user_daily_activity
             WHERE activity_date >= :cutoff_date'
        );
        $stmt->execute(['cutoff_date' => $cutoffDate]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{avg_current_streak: float, max_longest_streak: int, users_with_active_streak: int}
     */
    public function getStreakSummary(): array
    {
        $stmt = Database::connection()->query(
            'SELECT
                COALESCE(AVG(current_streak), 0) AS avg_current_streak,
                COALESCE(MAX(longest_streak), 0) AS max_longest_streak,
                COALESCE(SUM(CASE WHEN current_streak > 0 THEN 1 ELSE 0 END), 0) AS users_with_active_streak
             FROM user_streaks'
        );
        $row = $stmt !== false ? $stmt->fetch(PDO::FETCH_ASSOC) : false;

        if (!is_array($row)) {
            return [
                'avg_current_streak' => 0.0,
                'max_longest_streak' => 0,
                'users_with_active_streak' => 0,
            ];
        }

        return [
            'avg_current_streak' => round((float) $row['avg_current_streak'], 1),
            'max_longest_streak' => (int) $row['max_longest_streak'],
            'users_with_active_streak' => (int) $row['users_with_active_streak'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCompletionByLevel(): array
    {
        $sql = "SELECT
                    l.cefr_level,
                    COUNT(DISTINCT l.id) AS published_lessons,
                    COUNT(p.id) AS started_count,
                    COALESCE(SUM(CASE WHEN p.is_completed = 1 THEN 1 ELSE 0 END), 0) AS completed_count
                FROM lessons l
                LEFT JOIN user_lesson_progress p ON p.lesson_id = l.id
                WHERE l.is_published = 1
                GROUP BY l.cefr_level
                ORDER BY FIELD(l.cefr_level, 'A1', 'A2', 'B1', 'B2')";

        $stmt = Database::connection()->query($sql);

        return $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTopPracticedLessons(int $limit = 8): array
    {
        $sql = 'SELECT
                    l.id,
                    l.slug,
                    l.cefr_level,
                    l.title,
                    COUNT(p.id) AS learners,
                    COALESCE(SUM(p.attempts_count), 0) AS attempts,
                    COALESCE(SUM(CASE WHEN p.is_completed = 1 THEN 1 ELSE 0 END), 0) AS completions,
                    COALESCE(ROUND(AVG(p.best_score), 1), 0) AS avg_score
                FROM lessons l
                LEFT JOIN user_lesson_progress p ON p.lesson_id = l.id
                WHERE l.is_published = 1
                GROUP BY l.id, l.slug, l.cefr_level, l.title
                ORDER BY attempts DESC, learners DESC, l.id ASC
                LIMIT :limit_rows';

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue(':limit_rows', max(1, min(25, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countPendingFeedback(): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM feedback_messages WHERE status = :status'
        );
        $stmt->execute(['status' => 'pending']);

        return (int) $stmt->fetchColumn();
    }
}
