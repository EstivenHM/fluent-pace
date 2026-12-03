<?php

declare(strict_types=1);

namespace App\Services\Completion;

interface CompletionHandlerInterface
{
    public function key(): string;

    public function flag(): ?string;

    /**
     * @param array<string, mixed> $extraPayload
     * @param array<string, mixed> $lesson
     * @param array<string, mixed> $context Includes correct_count, total_count, score, is_completed, streak, flashcards_synced, mode
     * @return array<string, mixed>
     */
    public function handle(
        int $userId,
        int $lessonId,
        array $extraPayload,
        array $lesson,
        array $context
    ): array;
}
