<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class StreakRepository
{
    public function findByUserId(int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT user_id, current_streak, longest_streak, last_activity_date, freezes_available, last_freeze_used_at, updated_at
             FROM user_streaks
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function saveStreak(
        int $userId,
        int $currentStreak,
        int $longestStreak,
        string $activityDate,
        int $freezesAvailable = 1,
        ?string $lastFreezeUsedAt = null
    ): void {
        $stmt = Database::connection()->prepare(
            'INSERT INTO user_streaks (user_id, current_streak, longest_streak, last_activity_date, freezes_available, last_freeze_used_at)
             VALUES (:user_id, :current_streak, :longest_streak, :activity_date, :freezes_available, :last_freeze_used_at)
             ON DUPLICATE KEY UPDATE
                current_streak = VALUES(current_streak),
                longest_streak = VALUES(longest_streak),
                last_activity_date = VALUES(last_activity_date),
                freezes_available = VALUES(freezes_available),
                last_freeze_used_at = VALUES(last_freeze_used_at)'
        );

        $stmt->execute([
            'user_id' => $userId,
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'activity_date' => $activityDate,
            'freezes_available' => max(0, $freezesAvailable),
            'last_freeze_used_at' => $lastFreezeUsedAt,
        ]);
    }
}
