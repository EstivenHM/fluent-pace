<?php

declare(strict_types=1);

namespace App\Services\Completion\Handlers;

use App\Repositories\ExerciseStatsRepository;
use App\Services\Completion\CompletionHandlerInterface;

final class ExerciseStatsHandler implements CompletionHandlerInterface
{
    private const MAX_ITEMS_PER_COMPLETION = 100;

    private ExerciseStatsRepository $statsRepository;

    public function __construct(?ExerciseStatsRepository $statsRepository = null)
    {
        $this->statsRepository = $statsRepository ?? new ExerciseStatsRepository();
    }

    public function key(): string
    {
        return 'exercise_results';
    }

    public function flag(): ?string
    {
        return 'exercise_stats';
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
        if ($lessonId <= 0 || $extraPayload === []) {
            return [];
        }

        $items = [];
        foreach ($extraPayload as $item) {
            if (!is_array($item)) {
                continue;
            }

            $key = substr(trim((string) ($item['key'] ?? '')), 0, 16);
            if ($key === '') {
                continue;
            }

            $items[] = [
                'key' => $key,
                'type' => substr(trim((string) ($item['type'] ?? '')), 0, 40),
                'correct' => (bool) ($item['correct'] ?? false),
            ];

            if (count($items) >= self::MAX_ITEMS_PER_COMPLETION) {
                break;
            }
        }

        if ($items === []) {
            return [];
        }

        $recorded = $this->statsRepository->recordBatch($lessonId, $items);

        return $recorded > 0 ? ['recorded' => $recorded] : [];
    }
}
