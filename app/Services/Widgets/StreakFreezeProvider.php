<?php

declare(strict_types=1);

namespace App\Services\Widgets;

use App\Services\StreakService;

final class StreakFreezeProvider implements WidgetProviderInterface
{
    private StreakService $streakService;

    public function __construct(?StreakService $streakService = null)
    {
        $this->streakService = $streakService ?? new StreakService();
    }

    public function key(): string
    {
        return 'streak_freeze';
    }

    public function slot(): string
    {
        return 'dashboard';
    }

    public function flag(): ?string
    {
        return 'streak_freeze';
    }

    /**
     * @return array{freezes_available: int, last_freeze_used_at: ?string, current_streak: int}
     */
    public function data(int $userId): array
    {
        $streak = $this->streakService->getStreak($userId);

        return [
            'freezes_available' => (int) ($streak['freezes_available'] ?? 1),
            'last_freeze_used_at' => isset($streak['last_freeze_used_at']) && $streak['last_freeze_used_at'] !== null
                ? (string) $streak['last_freeze_used_at']
                : null,
            'current_streak' => (int) ($streak['current_streak'] ?? 0),
        ];
    }

    public function cssAsset(): ?string
    {
        return null;
    }
}
