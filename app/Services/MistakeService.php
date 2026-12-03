<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\MistakeRepository;
use App\Services\Exercises\ExerciseTypeRegistry;

final class MistakeService
{
    public const DEFAULT_REVIEW_LIMIT = 10;
    public const MAX_REVIEW_LIMIT = 20;

    private MistakeRepository $mistakes;
    private StreakService $streaks;
    private ExerciseTypeRegistry $exerciseTypes;

    public function __construct(
        ?MistakeRepository $mistakes = null,
        ?StreakService $streaks = null,
        ?ExerciseTypeRegistry $exerciseTypes = null
    ) {
        $this->mistakes = $mistakes ?? new MistakeRepository();
        $this->streaks = $streaks ?? new StreakService();
        $this->exerciseTypes = $exerciseTypes ?? ExerciseTypeRegistry::default();
    }

    public function countActive(int $userId): int
    {
        return $this->mistakes->countActive($userId);
    }

    /**
     * Records failed exercises from a lesson completion.
     *
     * @param array<int, array<string, mixed>> $mistakes
     */
    public function recordLessonMistakes(int $userId, int $lessonId, array $mistakes): int
    {
        return $this->mistakes->recordMistakes($userId, $lessonId, $mistakes);
    }

    /**
     * Builds up to $limit active mistake exercises by matching exercise_key against
     * LessonService::computeExerciseKey($ex) inside each lesson's content_json.
     * Orphaned keys (where lesson content changed) are skipped cleanly.
     *
     * @return array{exercises: array<int, array<string, mixed>>, total_active: int}
     */
    public function buildReviewSession(int $userId, int $limit = self::DEFAULT_REVIEW_LIMIT): array
    {
        $safeLimit = max(1, min(self::MAX_REVIEW_LIMIT, $limit));
        $fetchLimit = min(50, $safeLimit * 2);

        $rows = $this->mistakes->findActiveWithLessons($userId, $fetchLimit);
        $totalActive = $this->mistakes->countActive($userId);

        if ($rows === []) {
            return [
                'exercises' => [],
                'total_active' => $totalActive,
            ];
        }

        /** @var array<int, array<string, array<string, mixed>>> $lessonExerciseMaps */
        $lessonExerciseMaps = [];
        $exercises = [];

        foreach ($rows as $row) {
            if (count($exercises) >= $safeLimit) {
                break;
            }

            $lessonId = (int) ($row['lesson_id'] ?? 0);
            $exerciseKey = (string) ($row['exercise_key'] ?? '');
            if ($lessonId <= 0 || $exerciseKey === '') {
                continue;
            }

            if (!isset($lessonExerciseMaps[$lessonId])) {
                $lessonExerciseMaps[$lessonId] = $this->indexLessonExercises((string) ($row['lesson_content_json'] ?? ''));
            }

            if (!isset($lessonExerciseMaps[$lessonId][$exerciseKey])) {
                // Orphaned key (lesson content changed): skip without breaking review
                continue;
            }

            $exercise = $lessonExerciseMaps[$lessonId][$exerciseKey];
            $typeKey = (string) ($exercise['type'] ?? '');
            $typeDef = $this->exerciseTypes->get($typeKey);
            if ($typeDef === null || !$typeDef->isEnabled()) {
                continue;
            }

            $exercise['_key'] = $exerciseKey;
            $exercise['_lesson_id'] = $lessonId;
            $exercise['_lesson_title'] = (string) ($row['lesson_title'] ?? '');
            $exercise['_lesson_level'] = (string) ($row['lesson_cefr_level'] ?? '');
            $exercise['_wrong_count'] = (int) ($row['wrong_count'] ?? 1);

            $exercises[] = $exercise;
        }

        return [
            'exercises' => $exercises,
            'total_active' => $totalActive,
        ];
    }

    /**
     * Processes results from a /review session:
     * - Correctly answered keys are marked resolved (resolved_at = NOW()).
     * - Wrongly answered keys increment wrong_count and refresh last_wrong_at.
     * - Daily activity and streak are updated.
     *
     * @param array<int, array<string, mixed>> $results
     * @return array<string, mixed>
     */
    public function completeReview(int $userId, array $results): array
    {
        $resolvedEntries = [];
        /** @var array<int, array<int, array{key: string, type: string}>> $wrongByLesson */
        $wrongByLesson = [];
        $wrongCount = 0;

        foreach ($results as $item) {
            if (!is_array($item)) {
                continue;
            }

            $key = substr(trim((string) ($item['key'] ?? ($item['exercise_key'] ?? ''))), 0, 16);
            if ($key === '') {
                continue;
            }

            $lessonId = (int) ($item['lesson_id'] ?? 0);
            $isCorrect = !empty($item['is_correct']) || !empty($item['isCorrect']) || !empty($item['correct']);

            if ($isCorrect) {
                $resolvedEntries[] = [
                    'key' => $key,
                    'lesson_id' => $lessonId,
                ];
            } else {
                $wrongCount++;
                if ($lessonId > 0) {
                    $type = trim((string) ($item['type'] ?? ($item['exercise_type'] ?? 'unknown')));
                    $wrongByLesson[$lessonId][] = [
                        'key' => $key,
                        'type' => $type !== '' ? $type : 'unknown',
                    ];
                }
            }
        }

        $resolvedAffected = $resolvedEntries !== []
            ? $this->mistakes->markResolved($userId, $resolvedEntries)
            : 0;

        foreach ($wrongByLesson as $lessonId => $wrongItems) {
            $this->mistakes->recordMistakes($userId, $lessonId, $wrongItems);
        }

        $correctCount = count($resolvedEntries);
        $answeredCount = $correctCount + $wrongCount;
        $score = $answeredCount > 0 ? (int) round(($correctCount / $answeredCount) * 100) : 0;

        $streak = null;
        if ($answeredCount > 0) {
            if (method_exists($this->streaks, 'recordActivity')) {
                $streak = $this->streaks->recordActivity($userId, 0, $answeredCount);
            } else {
                $this->mistakes->recordDailyExercises($userId, $answeredCount, gmdate('Y-m-d'));
                $streak = $this->streaks->recordDailyPractice($userId);
            }
        }

        $remainingMistakes = $this->mistakes->countActive($userId);

        return [
            'ok' => true,
            'score' => $score,
            'is_completed' => true,
            'correct_count' => $correctCount,
            'wrong_count' => $wrongCount,
            'total_count' => $answeredCount,
            'resolved_count' => $resolvedAffected,
            'remaining_mistakes' => $remainingMistakes,
            'streak' => $streak,
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function indexLessonExercises(string $rawContentJson): array
    {
        if (trim($rawContentJson) === '') {
            return [];
        }

        $decoded = json_decode($rawContentJson, true);
        if (!is_array($decoded)) {
            return [];
        }

        $rawExercises = is_array($decoded['exercises'] ?? null) ? $decoded['exercises'] : [];
        $indexed = [];

        foreach ($rawExercises as $ex) {
            if (!is_array($ex)) {
                continue;
            }
            $key = LessonService::computeExerciseKey($ex);
            $indexed[$key] = $ex;
        }

        return $indexed;
    }
}
