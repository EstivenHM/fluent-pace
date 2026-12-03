<?php

declare(strict_types=1);

namespace App\Services\Widgets;

use App\Repositories\LessonRepository;
use App\Repositories\UserRepository;
use App\Services\LessonService;

final class WordOfDayProvider implements WidgetProviderInterface
{
    private LessonRepository $lessons;
    private UserRepository $users;

    public function __construct(
        ?LessonRepository $lessons = null,
        ?UserRepository $users = null
    ) {
        $this->lessons = $lessons ?? new LessonRepository();
        $this->users = $users ?? new UserRepository();
    }

    public function key(): string
    {
        return 'word_of_day';
    }

    public function slot(): string
    {
        return 'dashboard';
    }

    public function flag(): ?string
    {
        return 'word_of_day';
    }

    /**
     * @return array{word: string, meaning: string, example: string, level: string}
     */
    public function data(int $userId): array
    {
        $user = $this->users->findById($userId);
        $rawLevel = strtoupper(trim((string) ($user['current_level'] ?? 'A1')));
        $level = in_array($rawLevel, LessonService::ALLOWED_LEVELS, true) ? $rawLevel : 'A1';

        $lessonRows = $this->lessons->findPublishedByKind('lesson', $level);
        $pool = $this->extractVocabularyPool($lessonRows, $level);

        if ($pool === []) {
            $allRows = $this->lessons->findPublishedByKind('lesson');
            $pool = $this->extractVocabularyPool($allRows, $level);
        }

        if ($pool === []) {
            return [
                'word' => '',
                'meaning' => '',
                'example' => '',
                'level' => $level,
            ];
        }

        $index = abs((int) crc32(date('Y-m-d') . '|' . $level)) % count($pool);

        return $pool[$index];
    }

    public function cssAsset(): ?string
    {
        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $lessonRows
     * @return array<int, array{word: string, meaning: string, example: string, level: string}>
     */
    private function extractVocabularyPool(array $lessonRows, string $fallbackLevel): array
    {
        /** @var array<string, array{word: string, meaning: string, example: string, level: string}> $byKey */
        $byKey = [];

        foreach ($lessonRows as $row) {
            $rawJson = (string) ($row['content_json'] ?? '');
            if ($rawJson === '') {
                continue;
            }

            $decoded = json_decode($rawJson, true);
            if (!is_array($decoded)) {
                continue;
            }

            $lessonLevel = strtoupper(trim((string) ($row['cefr_level'] ?? $fallbackLevel)));
            if (!in_array($lessonLevel, LessonService::ALLOWED_LEVELS, true)) {
                $lessonLevel = $fallbackLevel;
            }

            $exercises = is_array($decoded['exercises'] ?? null) ? $decoded['exercises'] : [];
            foreach ($exercises as $exercise) {
                if (!is_array($exercise) || (string) ($exercise['type'] ?? '') !== 'flashcard') {
                    continue;
                }

                $word = trim((string) ($exercise['word'] ?? ''));
                if ($word === '') {
                    continue;
                }

                $this->mergeEntry(
                    $byKey,
                    $word,
                    trim((string) ($exercise['meaning'] ?? '')),
                    trim((string) ($exercise['example'] ?? '')),
                    $lessonLevel
                );
            }

            $theory = is_array($decoded['theory'] ?? null) ? $decoded['theory'] : [];
            $vocabulary = is_array($theory['vocabulary'] ?? null) ? $theory['vocabulary'] : [];
            foreach ($vocabulary as $item) {
                if (is_string($item)) {
                    $word = trim($item);
                    if ($word !== '') {
                        $this->mergeEntry($byKey, $word, '', '', $lessonLevel);
                    }
                    continue;
                }

                if (is_array($item)) {
                    $word = trim((string) ($item['word'] ?? $item['term'] ?? ''));
                    if ($word === '') {
                        continue;
                    }

                    $meaning = trim((string) ($item['meaning'] ?? $item['translation'] ?? ''));
                    $example = trim((string) ($item['example'] ?? ''));
                    $this->mergeEntry($byKey, $word, $meaning, $example, $lessonLevel);
                }
            }
        }

        return array_values($byKey);
    }

    /**
     * @param array<string, array{word: string, meaning: string, example: string, level: string}> $byKey
     */
    private function mergeEntry(
        array &$byKey,
        string $word,
        string $meaning,
        string $example,
        string $level
    ): void {
        $key = function_exists('mb_strtolower') ? mb_strtolower($word, 'UTF-8') : strtolower($word);

        if (!isset($byKey[$key])) {
            $byKey[$key] = [
                'word' => $word,
                'meaning' => $meaning,
                'example' => $example,
                'level' => $level,
            ];
            return;
        }

        if ($byKey[$key]['meaning'] === '' && $meaning !== '') {
            $byKey[$key]['meaning'] = $meaning;
        }

        if ($byKey[$key]['example'] === '' && $example !== '') {
            $byKey[$key]['example'] = $example;
        }
    }
}
