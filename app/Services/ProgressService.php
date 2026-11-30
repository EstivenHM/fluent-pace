<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\LessonRepository;
use App\Repositories\ProgressRepository;

final class ProgressService
{
    public const COMPLETION_THRESHOLD = 60;

    private LessonRepository $lessons;
    private ProgressRepository $progress;

    public function __construct(
        ?LessonRepository $lessons = null,
        ?ProgressRepository $progress = null
    ) {
        $this->lessons = $lessons ?? new LessonRepository();
        $this->progress = $progress ?? new ProgressRepository();
    }

    /**
     * @return array{current_streak: int, longest_streak: int, last_activity_date: ?string}
     */
    public function getDashboardSummary(int $userId): array
    {
        return $this->progress->getUserStreakSummary($userId);
    }

    public function getUserLessonProgress(int $userId, int $lessonId): ?array
    {
        return $this->progress->findUserLessonProgress($userId, $lessonId);
    }

    /**
     * @return array{ok: bool, status?: int, error?: string, score?: int, is_completed?: bool, progress?: array<string, mixed>, next_lesson_slug?: ?string}
     */
    public function completeLesson(int $userId, int $lessonId, int $correctCount, int $totalCount): array
    {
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

        $nextSlug = $this->lessons->findNextLessonSlug(
            (string) $lesson['cefr_level'],
            (int) $lesson['sort_order'],
            $lessonId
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
            'next_lesson_slug' => $nextSlug,
        ];
    }
}
