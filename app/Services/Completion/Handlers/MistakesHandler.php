<?php

declare(strict_types=1);

namespace App\Services\Completion\Handlers;

use App\Services\Completion\CompletionHandlerInterface;
use App\Services\MistakeService;

final class MistakesHandler implements CompletionHandlerInterface
{
    private MistakeService $mistakeService;

    public function __construct(?MistakeService $mistakeService = null)
    {
        $this->mistakeService = $mistakeService ?? new MistakeService();
    }

    public function key(): string
    {
        return 'mistakes';
    }

    public function flag(): ?string
    {
        return 'mistakes_review';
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
        if ($extraPayload === []) {
            return [];
        }

        $mode = (string) ($context['mode'] ?? 'lesson');
        if ($mode === 'review') {
            return $this->mistakeService->completeReview($userId, $extraPayload);
        }

        $mistakes = [];
        foreach ($extraPayload as $item) {
            if (!is_array($item)) {
                continue;
            }
            $key = trim((string) ($item['key'] ?? ''));
            if ($key === '') {
                continue;
            }
            $mistakes[] = [
                'key' => $key,
                'type' => trim((string) ($item['type'] ?? 'unknown')),
            ];
        }

        if ($mistakes === []) {
            return [];
        }

        $recorded = $this->mistakeService->recordLessonMistakes($userId, $lessonId, $mistakes);

        return $recorded > 0 ? ['recorded' => $recorded] : [];
    }
}
