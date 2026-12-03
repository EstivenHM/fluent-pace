<?php

declare(strict_types=1);

namespace App\Services\Widgets;

use App\Services\AchievementService;

final class AchievementsProvider implements WidgetProviderInterface
{
    private AchievementService $achievements;

    public function __construct(?AchievementService $achievements = null)
    {
        $this->achievements = $achievements ?? new AchievementService();
    }

    public function key(): string
    {
        return 'achievements';
    }

    public function slot(): string
    {
        return 'profile';
    }

    public function flag(): ?string
    {
        return 'achievements';
    }

    /**
     * @return array{
     *     items: array<int, array{key: string, title: string, description: string, icon: string, unlocked: bool, unlocked_at: ?string}>,
     *     unlocked_count: int,
     *     total_count: int
     * }
     */
    public function data(int $userId): array
    {
        $items = $this->achievements->getProfileShowcase($userId);
        $unlockedCount = 0;

        foreach ($items as $item) {
            if (!empty($item['unlocked'])) {
                $unlockedCount++;
            }
        }

        return [
            'items' => $items,
            'unlocked_count' => $unlockedCount,
            'total_count' => count($items),
        ];
    }

    public function cssAsset(): ?string
    {
        return null;
    }
}
