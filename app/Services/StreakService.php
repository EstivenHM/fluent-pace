<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Feature;
use App\Core\Session;
use App\Repositories\StreakRepository;
use DateTimeImmutable;
use DateTimeZone;

final class StreakService
{
    private const FREEZE_REPLENISH_DAYS = 7;

    private StreakRepository $streaks;

    public function __construct(?StreakRepository $streaks = null)
    {
        $this->streaks = $streaks ?? new StreakRepository();
    }

    /**
     * @return array{
     *     current_streak: int,
     *     longest_streak: int,
     *     last_activity_date: ?string,
     *     practiced_today: bool,
     *     freeze_used: bool,
     *     freezes_available: int,
     *     last_freeze_used_at: ?string
     * }
     */
    public function getStreak(int $userId, ?string $todayUtc = null): array
    {
        $today = $todayUtc ?? gmdate('Y-m-d');
        $yesterday = gmdate('Y-m-d', strtotime($today . ' -1 day'));
        $twoDaysAgo = gmdate('Y-m-d', strtotime($today . ' -2 days'));
        $freezeEnabled = Feature::enabled('streak_freeze');

        $row = $this->streaks->findByUserId($userId);
        if ($row === null) {
            Session::set('_user_streak', 0);
            return [
                'current_streak' => 0,
                'longest_streak' => 0,
                'last_activity_date' => null,
                'practiced_today' => false,
                'freeze_used' => false,
                'freezes_available' => 1,
                'last_freeze_used_at' => null,
            ];
        }

        $storedCurrent = (int) $row['current_streak'];
        $longest = (int) $row['longest_streak'];
        $lastDate = $row['last_activity_date'] !== null ? (string) $row['last_activity_date'] : null;
        $storedFreezes = array_key_exists('freezes_available', $row) ? (int) $row['freezes_available'] : 1;
        $lastFreezeUsedAt = !empty($row['last_freeze_used_at']) ? (string) $row['last_freeze_used_at'] : null;

        $effectiveFreezes = $freezeEnabled
            ? $this->resolveEffectiveFreezes($storedFreezes, $lastFreezeUsedAt, $today)
            : $storedFreezes;

        $isAlive = ($lastDate === $today || $lastDate === $yesterday)
            || ($freezeEnabled && $lastDate === $twoDaysAgo && $storedCurrent > 0 && $effectiveFreezes >= 1);
        $effectiveStreak = $isAlive ? $storedCurrent : 0;

        Session::set('_user_streak', $effectiveStreak);

        return [
            'current_streak' => $effectiveStreak,
            'longest_streak' => $longest,
            'last_activity_date' => $lastDate,
            'practiced_today' => $lastDate === $today,
            'freeze_used' => false,
            'freezes_available' => $effectiveFreezes,
            'last_freeze_used_at' => $lastFreezeUsedAt,
        ];
    }

    /**
     * @return array{
     *     current_streak: int,
     *     longest_streak: int,
     *     last_activity_date: string,
     *     status: string,
     *     freeze_used: bool,
     *     freezes_available: int,
     *     last_freeze_used_at: ?string
     * }
     */
    public function recordDailyPractice(int $userId, ?string $todayUtc = null): array
    {
        $today = $todayUtc ?? gmdate('Y-m-d');
        $yesterday = gmdate('Y-m-d', strtotime($today . ' -1 day'));
        $twoDaysAgo = gmdate('Y-m-d', strtotime($today . ' -2 days'));
        $freezeEnabled = Feature::enabled('streak_freeze');

        $row = $this->streaks->findByUserId($userId);
        $current = $row !== null ? (int) $row['current_streak'] : 0;
        $longest = $row !== null ? (int) $row['longest_streak'] : 0;
        $lastDate = ($row !== null && $row['last_activity_date'] !== null)
            ? (string) $row['last_activity_date']
            : null;
        $storedFreezes = ($row !== null && array_key_exists('freezes_available', $row))
            ? (int) $row['freezes_available']
            : 1;
        $lastFreezeUsedAt = ($row !== null && !empty($row['last_freeze_used_at']))
            ? (string) $row['last_freeze_used_at']
            : null;

        $freezesAvailable = $freezeEnabled
            ? $this->resolveEffectiveFreezes($storedFreezes, $lastFreezeUsedAt, $today)
            : $storedFreezes;

        $freezeUsed = false;
        $newFreezesAvailable = $freezesAvailable;
        $newLastFreezeUsedAt = $lastFreezeUsedAt;

        if ($lastDate === $today) {
            $newCurrent = max(1, $current);
            $newLongest = max($longest, $newCurrent);
            if ($newCurrent !== $current || $newLongest !== $longest || $newFreezesAvailable !== $storedFreezes) {
                $this->streaks->saveStreak(
                    $userId,
                    $newCurrent,
                    $newLongest,
                    $today,
                    $newFreezesAvailable,
                    $newLastFreezeUsedAt
                );
            }
            $status = 'maintained_today';
        } elseif ($lastDate === $yesterday) {
            $newCurrent = $current + 1;
            $newLongest = max($longest, $newCurrent);
            $this->streaks->saveStreak(
                $userId,
                $newCurrent,
                $newLongest,
                $today,
                $newFreezesAvailable,
                $newLastFreezeUsedAt
            );
            $status = 'incremented';
        } elseif ($freezeEnabled && $lastDate === $twoDaysAgo && $current > 0 && $freezesAvailable >= 1) {
            $freezeUsed = true;
            $newFreezesAvailable = max(0, $freezesAvailable - 1);
            $newLastFreezeUsedAt = $yesterday;
            $newCurrent = $current + 1;
            $newLongest = max($longest, $newCurrent);
            $this->streaks->saveStreak(
                $userId,
                $newCurrent,
                $newLongest,
                $today,
                $newFreezesAvailable,
                $newLastFreezeUsedAt
            );
            $status = 'freeze_used';
        } else {
            $newCurrent = 1;
            $newLongest = max($longest, 1);
            $this->streaks->saveStreak(
                $userId,
                $newCurrent,
                $newLongest,
                $today,
                $newFreezesAvailable,
                $newLastFreezeUsedAt
            );
            $status = 'started';
        }

        Session::set('_user_streak', $newCurrent);

        return [
            'current_streak' => $newCurrent,
            'longest_streak' => $newLongest,
            'last_activity_date' => $today,
            'status' => $status,
            'freeze_used' => $freezeUsed,
            'freezes_available' => $newFreezesAvailable,
            'last_freeze_used_at' => $newLastFreezeUsedAt,
        ];
    }

    private function resolveEffectiveFreezes(int $storedFreezes, ?string $lastFreezeUsedAt, string $today): int
    {
        if ($storedFreezes >= 1) {
            return $storedFreezes;
        }

        if ($lastFreezeUsedAt === null) {
            return 1;
        }

        if ($this->daysBetween($lastFreezeUsedAt, $today) >= self::FREEZE_REPLENISH_DAYS) {
            return 1;
        }

        return 0;
    }

    private function daysBetween(string $fromDate, string $toDate): int
    {
        $utc = new DateTimeZone('UTC');
        $from = DateTimeImmutable::createFromFormat('!Y-m-d', $fromDate, $utc);
        $to = DateTimeImmutable::createFromFormat('!Y-m-d', $toDate, $utc);

        if ($from === false || $to === false) {
            return 0;
        }

        return (int) $from->diff($to)->format('%r%a');
    }
}
