<?php

declare(strict_types=1);

namespace App\Services\Widgets;

use App\Repositories\FlashcardRepository;

final class ReviewDueProvider implements WidgetProviderInterface
{
    private FlashcardRepository $flashcards;

    public function __construct(?FlashcardRepository $flashcards = null)
    {
        $this->flashcards = $flashcards ?? new FlashcardRepository();
    }

    public function key(): string
    {
        return 'review_due';
    }

    public function slot(): string
    {
        return 'dashboard';
    }

    public function flag(): ?string
    {
        return 'srs_flashcards';
    }

    /**
     * @return array{due_count: int, total_count: int}
     */
    public function data(int $userId): array
    {
        $counts = $this->flashcards->countByStatus($userId);
        $dueCount = $this->flashcards->countDueByUser($userId);

        return [
            'due_count' => $dueCount,
            'total_count' => (int) ($counts['total'] ?? 0),
        ];
    }

    public function cssAsset(): ?string
    {
        return null;
    }
}
