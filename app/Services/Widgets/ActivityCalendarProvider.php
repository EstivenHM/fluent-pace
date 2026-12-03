<?php

declare(strict_types=1);

namespace App\Services\Widgets;

use App\Services\GoalService;

final class ActivityCalendarProvider implements WidgetProviderInterface
{
    private GoalService $goalService;

    public function __construct(?GoalService $goalService = null)
    {
        $this->goalService = $goalService ?? new GoalService();
    }

    public function key(): string
    {
        return 'activity_calendar';
    }

    public function slot(): string
    {
        return 'profile';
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
        return $this->goalService->getCalendarGrid($userId, 12);
    }

    public function cssAsset(): ?string
    {
        return 'css/widgets/goals.css';
    }
}
