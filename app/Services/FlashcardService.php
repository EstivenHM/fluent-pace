<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\FlashcardRepository;

final class FlashcardService
{
    public const ALLOWED_STATUSES = ['review_later', 'mastered'];
    public const ALLOWED_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    private FlashcardRepository $flashcards;

    public function __construct(?FlashcardRepository $flashcards = null)
    {
        $this->flashcards = $flashcards ?? new FlashcardRepository();
    }

    /**
     * @return array{cards: array<int, array<string, mixed>>, counts: array{total: int, review_later: int, mastered: int}, active_filter: ?string}
     */
    public function getUserDeck(int $userId, ?string $statusFilter = null): array
    {
        $cleanFilter = is_string($statusFilter) ? trim($statusFilter) : null;
        $validFilter = in_array($cleanFilter, self::ALLOWED_STATUSES, true) ? $cleanFilter : null;

        return [
            'cards' => $this->flashcards->findAllByUser($userId, $validFilter),
            'counts' => $this->flashcards->countByStatus($userId),
            'active_filter' => $validFilter,
        ];
    }

    /**
     * @param array<int, mixed> $rawItems
     * @return array{ok: bool, synced?: int, counts?: array{total: int, review_later: int, mastered: int}, error?: string}
     */
    public function syncBatch(int $userId, array $rawItems, string $defaultLevel = 'A1'): array
    {
        $fallbackLevel = in_array(strtoupper(trim($defaultLevel)), self::ALLOWED_LEVELS, true)
            ? strtoupper(trim($defaultLevel))
            : 'A1';

        $sanitized = [];
        foreach (array_slice($rawItems, 0, 50) as $item) {
            if (!is_array($item)) {
                continue;
            }

            $word = trim((string) ($item['word'] ?? ''));
            if ($word === '') {
                continue;
            }
            $word = mb_substr($word, 0, 100);

            $hint = trim((string) ($item['translation_hint'] ?? $item['meaning'] ?? ''));
            $hint = mb_substr($hint, 0, 255);

            $status = (string) ($item['status'] ?? 'review_later');
            if (!in_array($status, self::ALLOWED_STATUSES, true)) {
                $status = 'review_later';
            }

            $level = strtoupper(trim((string) ($item['cefr_level'] ?? $fallbackLevel)));
            if (!in_array($level, self::ALLOWED_LEVELS, true)) {
                $level = $fallbackLevel;
            }

            $sanitized[strtolower($word)] = [
                'word' => $word,
                'translation_hint' => $hint,
                'cefr_level' => $level,
                'status' => $status,
            ];
        }

        if ($sanitized === []) {
            return ['ok' => false, 'error' => 'No hay tarjetas válidas para guardar.'];
        }

        $synced = $this->flashcards->upsertBatch($userId, array_values($sanitized));

        return [
            'ok' => true,
            'synced' => $synced,
            'counts' => $this->flashcards->countByStatus($userId),
        ];
    }
}
