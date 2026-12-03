<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Feature;
use App\Repositories\FlashcardRepository;
use App\Services\Srs\Sm2Scheduler;

final class FlashcardService
{
    public const ALLOWED_STATUSES = ['review_later', 'mastered'];
    public const ALLOWED_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    private FlashcardRepository $flashcards;
    private Sm2Scheduler $scheduler;

    public function __construct(?FlashcardRepository $flashcards = null, ?Sm2Scheduler $scheduler = null)
    {
        $this->flashcards = $flashcards ?? new FlashcardRepository();
        $this->scheduler = $scheduler ?? new Sm2Scheduler();
    }

    /**
     * @return array{
     *   cards: array<int, array<string, mixed>>,
     *   counts: array{total: int, review_later: int, mastered: int, due?: int},
     *   active_filter: ?string,
     *   srs_enabled: bool,
     *   due_count: int
     * }
     */
    public function getUserDeck(int $userId, ?string $statusFilter = null): array
    {
        $cleanFilter = is_string($statusFilter) ? trim($statusFilter) : null;
        $validFilter = in_array($cleanFilter, self::ALLOWED_STATUSES, true) ? $cleanFilter : null;
        $srsEnabled = Feature::enabled('srs_flashcards');

        if ($srsEnabled) {
            $cards = $this->flashcards->findDueByUser($userId, $validFilter);
            $counts = $this->flashcards->countByStatus($userId);
            $dueCount = $this->flashcards->countDueByUser($userId);
            $counts['due'] = $dueCount;

            return [
                'cards' => $cards,
                'counts' => $counts,
                'active_filter' => $validFilter,
                'srs_enabled' => true,
                'due_count' => $dueCount,
            ];
        }

        return [
            'cards' => $this->flashcards->findAllByUser($userId, $validFilter),
            'counts' => $this->flashcards->countByStatus($userId),
            'active_filter' => $validFilter,
            'srs_enabled' => false,
            'due_count' => 0,
        ];
    }

    /**
     * @param array<int, mixed> $rawItems
     * @return array{
     *   ok: bool,
     *   synced?: int,
     *   counts?: array{total: int, review_later: int, mastered: int, due?: int},
     *   due_count?: int,
     *   error?: string
     * }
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

            $quality = array_key_exists('quality', $item)
                ? Sm2Scheduler::resolveQuality($item['quality'])
                : null;

            $sanitized[strtolower($word)] = [
                'word' => $word,
                'translation_hint' => $hint,
                'cefr_level' => $level,
                'status' => $status,
                'quality' => $quality,
            ];
        }

        if ($sanitized === []) {
            return ['ok' => false, 'error' => 'No hay tarjetas válidas para guardar.'];
        }

        if (!Feature::enabled('srs_flashcards')) {
            $legacyItems = [];
            foreach ($sanitized as $entry) {
                $legacyItems[] = [
                    'word' => $entry['word'],
                    'translation_hint' => $entry['translation_hint'],
                    'cefr_level' => $entry['cefr_level'],
                    'status' => $entry['status'],
                ];
            }

            $synced = $this->flashcards->upsertBatch($userId, $legacyItems);

            return [
                'ok' => true,
                'synced' => $synced,
                'counts' => $this->flashcards->countByStatus($userId),
            ];
        }

        $words = array_values(array_map(static fn (array $entry): string => $entry['word'], $sanitized));
        $existingByWord = $this->flashcards->findByUserAndWords($userId, $words);

        $srsItems = [];
        foreach ($sanitized as $lowerKey => $entry) {
            $existing = $existingByWord[$lowerKey] ?? null;

            if ($entry['quality'] !== null) {
                $easeFactor = $existing !== null
                    ? (float) ($existing['ease_factor'] ?? Sm2Scheduler::DEFAULT_EASE_FACTOR)
                    : Sm2Scheduler::DEFAULT_EASE_FACTOR;
                $intervalDays = $existing !== null
                    ? (int) ($existing['interval_days'] ?? 0)
                    : 0;
                $repetitions = ($existing !== null && $intervalDays > 0)
                    ? max(1, (int) ($existing['review_count'] ?? 1))
                    : 0;

                $scheduled = $this->scheduler->schedule(
                    $entry['quality'],
                    $easeFactor,
                    $intervalDays,
                    $repetitions
                );

                $srsItems[] = [
                    'word' => $entry['word'],
                    'translation_hint' => $entry['translation_hint'],
                    'cefr_level' => $entry['cefr_level'],
                    'status' => $scheduled['status'],
                    'ease_factor' => $scheduled['ease_factor'],
                    'interval_days' => $scheduled['interval_days'],
                    'next_review_at' => $scheduled['next_review_at'],
                ];
            } else {
                $srsItems[] = [
                    'word' => $entry['word'],
                    'translation_hint' => $entry['translation_hint'],
                    'cefr_level' => $entry['cefr_level'],
                    'status' => $entry['status'],
                    'ease_factor' => $existing !== null
                        ? (float) ($existing['ease_factor'] ?? Sm2Scheduler::DEFAULT_EASE_FACTOR)
                        : Sm2Scheduler::DEFAULT_EASE_FACTOR,
                    'interval_days' => $existing !== null
                        ? (int) ($existing['interval_days'] ?? 0)
                        : 0,
                    'next_review_at' => $existing !== null
                        ? (is_string($existing['next_review_at'] ?? null) ? $existing['next_review_at'] : null)
                        : null,
                ];
            }
        }

        $synced = $this->flashcards->upsertBatchWithSrs($userId, $srsItems);
        $counts = $this->flashcards->countByStatus($userId);
        $dueCount = $this->flashcards->countDueByUser($userId);
        $counts['due'] = $dueCount;

        return [
            'ok' => true,
            'synced' => $synced,
            'counts' => $counts,
            'due_count' => $dueCount,
        ];
    }
}
