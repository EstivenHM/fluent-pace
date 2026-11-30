<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\StreakRepository;

final class StreakService
{
    private StreakRepository $streaks;

    public function __construct(?StreakRepository $streaks = null)
    {
        $this->streaks = $streaks ?? new StreakRepository();
    }

    /**
     * @return array{current_streak: int, longest_streak: int, last_activity_date: ?string, practiced_today: bool}
     */
    public function getStreak(int $userId, ?string $todayUtc = null): array
    {
        $today = $todayUtc ?? gmdate('Y-m-d');
        $yesterday = gmdate('Y-m-d', strtotime($today . ' -1 day'));

        $row = $this->streaks->findByUserId($userId);
        if ($row === null) {
            Session::set('_user_streak', 0);
            return [
                'current_streak' => 0,
                'longest_streak' => 0,
                'last_activity_date' => null,
                'practiced_today' => false,
            ];
        }

        $storedCurrent = (int) $row['current_streak'];
        $longest = (int) $row['longest_streak'];
        $lastDate = $row['last_activity_date'] !== null ? (string) $row['last_activity_date'] : null;

        $isAlive = ($lastDate === $today || $lastDate === $yesterday);
        $effectiveStreak = $isAlive ? $storedCurrent : 0;

        Session::set('_user_streak', $effectiveStreak);

        return [
            'current_streak' => $effectiveStreak,
            'longest_streak' => $longest,
            'last_activity_date' => $lastDate,
            'practiced_today' => $lastDate === $today,
        ];
    }

    /**
     * @return array{current_streak: int, longest_streak: int, last_activity_date: string, status: string}
     */
    public function recordDailyPractice(int $userId, ?string $todayUtc = null): array
    {
        $today = $todayUtc ?? gmdate('Y-m-d');
        $yesterday = gmdate('Y-m-d', strtotime($today . ' -1 day'));

        $row = $this->streaks->findByUserId($userId);
        $current = $row !== null ? (int) $row['current_streak'] : 0;
        $longest = $row !== null ? (int) $row['longest_streak'] : 0;
        $lastDate = ($row !== null && $row['last_activity_date'] !== null)
            ? (string) $row['last_activity_date']
            : null;

        if ($lastDate === $today) {
            $newCurrent = max(1, $current);
            $newLongest = max($longest, $newCurrent);
            if ($newCurrent !== $current || $newLongest !== $longest) {
                $this->streaks->saveStreak($userId, $newCurrent, $newLongest, $today);
            }
            $status = 'maintained_today';
        } elseif ($lastDate === $yesterday) {
            $newCurrent = $current + 1;
            $newLongest = max($longest, $newCurrent);
            $this->streaks->saveStreak($userId, $newCurrent, $newLongest, $today);
            $status = 'incremented';
        } else {
            $newCurrent = 1;
            $newLongest = max($longest, 1);
            $this->streaks->saveStreak($userId, $newCurrent, $newLongest, $today);
            $status = 'started';
        }

        Session::set('_user_streak', $newCurrent);

        return [
            'current_streak' => $newCurrent,
            'longest_streak' => $newLongest,
            'last_activity_date' => $today,
            'status' => $status,
        ];
    }
}
