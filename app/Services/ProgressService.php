<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\LessonRepository;
use App\Repositories\ProgressRepository;
use App\Services\Completion\CompletionHandlerRegistry;

final class ProgressService
{
    public const COMPLETION_THRESHOLD = 60;

    private LessonRepository $lessons;
    private ProgressRepository $progress;
    private StreakService $streaks;
    private FlashcardService $flashcards;

    public function __construct(
        ?LessonRepository $lessons = null,
        ?ProgressRepository $progress = null,
        ?StreakService $streaks = null,
        ?FlashcardService $flashcards = null
    ) {
        $this->lessons = $lessons ?? new LessonRepository();
        $this->progress = $progress ?? new ProgressRepository();
        $this->streaks = $streaks ?? new StreakService();
        $this->flashcards = $flashcards ?? new FlashcardService();
    }

    /**
     * @return array{current_streak: int, longest_streak: int, last_activity_date: ?string, practiced_today: bool}
     */
    public function getDashboardSummary(int $userId): array
    {
        return $this->streaks->getStreak($userId);
    }

    public function getUserLessonProgress(int $userId, int $lessonId): ?array
    {
        return $this->progress->findUserLessonProgress($userId, $lessonId);
    }

    /**
     * @param array<int, mixed> $flashcards
     * @param array<string, mixed> $extras
     * @return array{ok: bool, status?: int, error?: string, score?: int, is_completed?: bool, progress?: array<string, mixed>, streak?: array<string, mixed>, flashcards_synced?: int, next_lesson_slug?: ?string, extras?: array<string, array<string, mixed>>}
     */
    public function completeLesson(
        int $userId,
        int $lessonId,
        int $correctCount,
        int $totalCount,
        array $flashcards = [],
        array $extras = []
    ): array {
        $lesson = $this->lessons->findPublishedById($lessonId);
        if ($lesson === null) {
            return [
                'ok' => false,
                'status' => 404,
                'error' => 'Lección no encontrada.',
            ];
        }

        $safeTotal = max(1, min(100, $totalCount));
        $safeCorrect = max(0, min($safeTotal, $correctCount));
        $score = (int) round(($safeCorrect / $safeTotal) * 100);
        $isCompleted = $score >= self::COMPLETION_THRESHOLD;

        $savedProgress = $this->progress->recordLessonCompletion(
            $userId,
            $lessonId,
            $score,
            $safeTotal,
            $isCompleted,
            gmdate('Y-m-d')
        );

        $streak = $this->streaks->recordDailyPractice($userId);

        $flashcardsSynced = 0;
        if ($flashcards !== []) {
            $flashResult = $this->flashcards->syncBatch(
                $userId,
                $flashcards,
                (string) $lesson['cefr_level']
            );
            $flashcardsSynced = (int) ($flashResult['synced'] ?? 0);
        }

        $nextSlug = $this->lessons->findNextLessonSlug(
            (string) $lesson['cefr_level'],
            (int) $lesson['sort_order'],
            $lessonId
        );

        $handlerContext = [
            'correct_count' => $safeCorrect,
            'total_count' => $safeTotal,
            'score' => $score,
            'is_completed' => $isCompleted,
            'streak' => $streak,
            'flashcards_synced' => $flashcardsSynced,
            'mode' => 'lesson',
        ];

        $handlerResults = CompletionHandlerRegistry::runAll(
            $userId,
            $lessonId,
            $extras,
            $lesson,
            $handlerContext
        );

        return [
            'ok' => true,
            'score' => $score,
            'is_completed' => $isCompleted,
            'progress' => [
                'best_score' => (int) ($savedProgress['best_score'] ?? $score),
                'attempts_count' => (int) ($savedProgress['attempts_count'] ?? 1),
                'is_completed' => (int) ($savedProgress['is_completed'] ?? ($isCompleted ? 1 : 0)) === 1,
            ],
            'streak' => $streak,
            'flashcards_synced' => $flashcardsSynced,
            'next_lesson_slug' => $nextSlug,
            'extras' => $handlerResults,
        ];
    }
}
