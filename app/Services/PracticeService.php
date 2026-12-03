<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PracticeRepository;
use App\Services\Exercises\ExerciseTypeRegistry;

final class PracticeService
{
    public const DEFAULT_LIMIT = 10;

    private PracticeRepository $practice;
    private StreakService $streaks;
    private FlashcardService $flashcards;
    private ExerciseTypeRegistry $exerciseTypes;

    public function __construct(
        ?PracticeRepository $practice = null,
        ?StreakService $streaks = null,
        ?FlashcardService $flashcards = null,
        ?ExerciseTypeRegistry $exerciseTypes = null
    ) {
        $this->practice = $practice ?? new PracticeRepository();
        $this->streaks = $streaks ?? new StreakService();
        $this->flashcards = $flashcards ?? new FlashcardService();
        $this->exerciseTypes = $exerciseTypes ?? ExerciseTypeRegistry::default();
    }

    public function normalizeLevel(string $cefrLevel): ?string
    {
        $clean = strtoupper(trim($cefrLevel));

        return in_array($clean, LessonService::ALLOWED_LEVELS, true) ? $clean : null;
    }

    /**
     * @return array<string, int>
     */
    public function getCompletedCountsByLevel(int $userId): array
    {
        return $this->practice->countCompletedLessonsByAllLevels($userId);
    }

    /**
     * Builds a mixed practice session by sampling up to $limit exercises from completed lessons of $cefrLevel.
     *
     * @return array{
     *     valid: bool,
     *     level: string,
     *     level_meta: ?array{name: string, description: string},
     *     completed_lessons_count: int,
     *     available_exercises_count: int,
     *     exercises: array<int, array<string, mixed>>
     * }
     */
    public function buildMixedSession(int $userId, string $cefrLevel, int $limit = self::DEFAULT_LIMIT): array
    {
        $level = $this->normalizeLevel($cefrLevel);
        if ($level === null) {
            return [
                'valid' => false,
                'level' => $cefrLevel,
                'level_meta' => null,
                'completed_lessons_count' => 0,
                'available_exercises_count' => 0,
                'exercises' => [],
            ];
        }

        $rows = $this->practice->findCompletedLessonsByLevel($userId, $level);
        $pool = [];

        foreach ($rows as $row) {
            $decoded = json_decode((string) ($row['content_json'] ?? ''), true);
            if (!is_array($decoded)) {
                continue;
            }

            $rawExercises = $decoded['exercises'] ?? null;
            if (!is_array($rawExercises)) {
                continue;
            }

            foreach ($rawExercises as $exercise) {
                if (!is_array($exercise)) {
                    continue;
                }

                $type = (string) ($exercise['type'] ?? '');
                $exerciseType = $this->exerciseTypes->get($type);
                if ($exerciseType === null || !$exerciseType->isEnabled()) {
                    continue;
                }

                $exercise['_key'] = LessonService::computeExerciseKey($exercise);
                $pool[] = $exercise;
            }
        }

        $safeLimit = max(1, min(50, $limit));
        $availableCount = count($pool);
        if ($availableCount > 1) {
            shuffle($pool);
        }

        $selected = array_slice($pool, 0, $safeLimit);

        return [
            'valid' => true,
            'level' => $level,
            'level_meta' => LessonService::LEVEL_META[$level],
            'completed_lessons_count' => count($rows),
            'available_exercises_count' => $availableCount,
            'exercises' => $selected,
        ];
    }

    /**
     * Records a completed mixed practice session without altering user_lesson_progress.best_score.
     *
     * @param array<int, mixed> $flashcards
     * @return array{
     *     ok: bool,
     *     status?: int,
     *     error?: string,
     *     mode?: string,
     *     cefr_level?: string,
     *     score?: int,
     *     correct_count?: int,
     *     total_count?: int,
     *     is_completed?: bool,
     *     streak?: array<string, mixed>,
     *     flashcards_synced?: int
     * }
     */
    public function completeMixedSession(
        int $userId,
        string $cefrLevel,
        int $correctCount,
        int $totalCount,
        array $flashcards = []
    ): array {
        $level = $this->normalizeLevel($cefrLevel);
        if ($level === null) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'Nivel CEFR inválido.',
            ];
        }

        if ($totalCount <= 0) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'El total de ejercicios debe ser mayor a cero.',
            ];
        }

        $safeTotal = max(1, min(100, $totalCount));
        $safeCorrect = max(0, min($safeTotal, $correctCount));
        $score = (int) round(($safeCorrect / $safeTotal) * 100);

        $this->practice->recordDailyPracticeActivity($userId, $safeTotal, gmdate('Y-m-d'));
        $streak = $this->streaks->recordDailyPractice($userId);

        $flashcardsSynced = 0;
        if ($flashcards !== []) {
            $flashResult = $this->flashcards->syncBatch($userId, $flashcards, $level);
            $flashcardsSynced = (int) ($flashResult['synced'] ?? 0);
        }

        return [
            'ok' => true,
            'mode' => 'practice',
            'cefr_level' => $level,
            'score' => $score,
            'correct_count' => $safeCorrect,
            'total_count' => $safeTotal,
            'is_completed' => true,
            'streak' => $streak,
            'flashcards_synced' => $flashcardsSynced,
        ];
    }
}
