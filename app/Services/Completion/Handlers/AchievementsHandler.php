<?php

declare(strict_types=1);

namespace App\Services\Completion\Handlers;

use App\Services\AchievementService;
use App\Services\Completion\CompletionHandlerInterface;

final class AchievementsHandler implements CompletionHandlerInterface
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

    public function flag(): ?string
    {
        return 'achievements';
    }

    /**
     * @param array<string, mixed> $extraPayload
     * @param array<string, mixed> $lesson
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public function handle(
        int $userId,
        int $lessonId,
        array $extraPayload,
        array $lesson,
        array $context
    ): array {
        $newlyUnlocked = $this->achievements->evaluateAndUnlock($userId, $context);

        return [
            'unlocked' => $newlyUnlocked,
        ];
    }
}
