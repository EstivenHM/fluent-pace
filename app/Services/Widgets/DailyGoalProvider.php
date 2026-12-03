<?php

declare(strict_types=1);

namespace App\Services\Widgets;

use App\Services\GoalService;

final class DailyGoalProvider implements WidgetProviderInterface
{
    private GoalService $goalService;

    public function __construct(?GoalService $goalService = null)
    {
        $this->goalService = $goalService ?? new GoalService();
    }

    public function key(): string
    {
        return 'daily_goal';
    }

    public function slot(): string
    {
        return 'dashboard';
    }

    public function flag(): ?string
    {
        return 'daily_goal';
    }

    /**
     * @return array<string, mixed>
     */
    public function data(int $userId): array
    {
        return $this->goalService->getDailyProgress($userId);
    }

    public function cssAsset(): ?string
    {
        return 'css/widgets/goals.css';
    }
}
