<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

final class UserRepository
{
    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT id, display_name, email, password_hash, role, current_level, last_login_at, created_at
                FROM users
                WHERE email = :email
                LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($user) ? $user : null;
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT id, display_name, email, password_hash, role, current_level, last_login_at, created_at
                FROM users
                WHERE id = :id
                LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($user) ? $user : null;
    }

    public function createWithInitialStreak(
        string $displayName,
        string $email,
        string $passwordHash,
        string $currentLevel = 'A1'
    ): int {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $insertUser = $pdo->prepare(
                'INSERT INTO users (display_name, email, password_hash, role, current_level, last_login_at)
                 VALUES (:display_name, :email, :password_hash, :role, :current_level, NOW())'
            );
            $insertUser->execute([
                'display_name' => $displayName,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role' => 'student',
                'current_level' => $currentLevel,
            ]);

            $userId = (int) $pdo->lastInsertId();

            $insertStreak = $pdo->prepare(
                'INSERT INTO user_streaks (user_id, current_streak, longest_streak, last_activity_date)
                 VALUES (:user_id, 0, 0, NULL)'
            );
            $insertStreak->execute(['user_id' => $userId]);

            $pdo->commit();

            return $userId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function updateLastLogin(int $userId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['id' => $userId]);
    }

    public function updateProfilePreferences(int $userId, string $displayName, string $currentLevel): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users
             SET display_name = :display_name, current_level = :current_level
             WHERE id = :id'
        );
        $stmt->execute([
            'display_name' => $displayName,
            'current_level' => $currentLevel,
            'id' => $userId,
        ]);
    }

    public function updateCurrentLevel(int $userId, string $level): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users
             SET current_level = :current_level
             WHERE id = :id'
        );

        return $stmt->execute([
            'current_level' => $level,
            'id' => $userId,
        ]);
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id'
        );
        $stmt->execute([
            'password_hash' => $passwordHash,
            'id' => $userId,
        ]);
    }

    /**
     * @return array{current_streak: int, longest_streak: int, last_activity_date: ?string, completed_lessons: int, practiced_lessons: int, mastered_flashcards: int}
     */
    public function getProfileStats(int $userId): array
    {
        $pdo = Database::connection();

        $streakStmt = $pdo->prepare(
            'SELECT current_streak, longest_streak, last_activity_date
             FROM user_streaks
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $streakStmt->execute(['user_id' => $userId]);
        $streak = $streakStmt->fetch(PDO::FETCH_ASSOC);

        $lessonStmt = $pdo->prepare(
            'SELECT
                COUNT(*) AS practiced_lessons,
                COALESCE(SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END), 0) AS completed_lessons
             FROM user_lesson_progress
             WHERE user_id = :user_id'
        );
        $lessonStmt->execute(['user_id' => $userId]);
        $lessonStats = $lessonStmt->fetch(PDO::FETCH_ASSOC);

        $flashcardStmt = $pdo->prepare(
            'SELECT COUNT(*) AS mastered_flashcards
             FROM user_flashcards
             WHERE user_id = :user_id AND status = :status'
        );
        $flashcardStmt->execute([
            'user_id' => $userId,
            'status' => 'mastered',
        ]);
        $flashcardCount = (int) $flashcardStmt->fetchColumn();

        return [
            'current_streak' => is_array($streak) ? (int) $streak['current_streak'] : 0,
            'longest_streak' => is_array($streak) ? (int) $streak['longest_streak'] : 0,
            'last_activity_date' => is_array($streak) ? ($streak['last_activity_date'] !== null ? (string) $streak['last_activity_date'] : null) : null,
            'completed_lessons' => is_array($lessonStats) ? (int) $lessonStats['completed_lessons'] : 0,
            'practiced_lessons' => is_array($lessonStats) ? (int) $lessonStats['practiced_lessons'] : 0,
            'mastered_flashcards' => $flashcardCount,
        ];
    }

    public function hasAiAccess(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        try {
            $stmt = Database::connection()->prepare(
                'SELECT ai_access_enabled FROM users WHERE id = :id LIMIT 1'
            );
            $stmt->execute(['id' => $userId]);
            $value = $stmt->fetchColumn();

            return (int) $value === 1;
        } catch (Throwable $exception) {
            return false;
        }
    }

    public function setAiAccess(int $userId, bool $enabled): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET ai_access_enabled = :enabled WHERE id = :id'
        );

        return $stmt->execute([
            'enabled' => $enabled ? 1 : 0,
            'id' => $userId,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllForAdmin(?string $search = null): array
    {
        $cleanSearch = $search !== null ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%' . $cleanSearch . '%';
            $stmt = Database::connection()->prepare(
                'SELECT id, display_name, email, role, current_level, ai_access_enabled, last_login_at, created_at
                 FROM users
                 WHERE display_name LIKE :q1 OR email LIKE :q2
                 ORDER BY ai_access_enabled DESC, created_at DESC, id DESC'
            );
            $stmt->execute(['q1' => $like, 'q2' => $like]);
        } else {
            $stmt = Database::connection()->prepare(
                'SELECT id, display_name, email, role, current_level, ai_access_enabled, last_login_at, created_at
                 FROM users
                 ORDER BY ai_access_enabled DESC, created_at DESC, id DESC'
            );
            $stmt->execute();
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteById(int $userId): bool
    {
        $stmt = Database::connection()->prepare(
            'DELETE FROM users WHERE id = :id'
        );
        $stmt->execute(['id' => $userId]);

        return $stmt->rowCount() > 0;
    }
}
