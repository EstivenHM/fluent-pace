<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AchievementRepository;

final class AchievementService
{
    private AchievementRepository $repository;

    /** @var array<int, array{key: string, title: string, description: string, icon: string}>|null */
    private static ?array $catalog = null;

    public function __construct(?AchievementRepository $repository = null)
    {
        $this->repository = $repository ?? new AchievementRepository();
    }

    /**
     * @return array<int, array{key: string, title: string, description: string, icon: string}>
     */
    public function getCatalog(): array
    {
        if (self::$catalog !== null) {
            return self::$catalog;
        }

        $catalogPath = __DIR__ . DIRECTORY_SEPARATOR . 'Achievements' . DIRECTORY_SEPARATOR . 'catalog.php';
        $loaded = is_file($catalogPath) ? require $catalogPath : [];

        self::$catalog = is_array($loaded) ? $loaded : [];

        return self::$catalog;
    }

    /**
     * Evaluates catalog criteria against user milestone stats and context,
     * unlocks any newly earned achievements, and returns their metadata.
     *
     * @param array<string, mixed> $context
     * @return array<int, array{key: string, title: string, description: string, icon: string}>
     */
    public function evaluateAndUnlock(int $userId, array $context = []): array
    {
        $alreadyUnlocked = array_flip($this->repository->findUnlockedKeys($userId));
        $stats = $this->repository->getUserMilestoneStats($userId);

        $contextStreak = isset($context['streak']) && is_array($context['streak']) ? $context['streak'] : [];
        $maxStreak = max(
            (int) ($stats['current_streak'] ?? 0),
            (int) ($stats['longest_streak'] ?? 0),
            (int) ($contextStreak['current_streak'] ?? 0),
            (int) ($contextStreak['longest_streak'] ?? 0)
        );

        $completedLessons = (int) ($stats['completed_lessons'] ?? 0);
        $masteredFlashcards = (int) ($stats['mastered_flashcards'] ?? 0);
        $levels = is_array($stats['levels'] ?? null) ? $stats['levels'] : [];
        $score = isset($context['score']) && is_numeric($context['score']) ? (int) $context['score'] : null;

        $newlyUnlocked = [];

        foreach ($this->getCatalog() as $achievement) {
            $key = (string) ($achievement['key'] ?? '');
            if ($key === '' || isset($alreadyUnlocked[$key])) {
                continue;
            }

            $earned = match ($key) {
                'first_lesson' => $completedLessons >= 1,
                'streak_7' => $maxStreak >= 7,
                'streak_30' => $maxStreak >= 30,
                'vocab_50' => $masteredFlashcards >= 50,
                'vocab_100' => $masteredFlashcards >= 100,
                'perfect_score' => $score !== null && $score >= 100,
                'level_a1_complete' => $this->isLevelComplete($levels, 'A1'),
                'level_a2_complete' => $this->isLevelComplete($levels, 'A2'),
                'level_b1_complete' => $this->isLevelComplete($levels, 'B1'),
                'level_b2_complete' => $this->isLevelComplete($levels, 'B2'),
                default => false,
            };

            if ($earned && $this->repository->unlock($userId, $key)) {
                $newlyUnlocked[] = $achievement;
            }
        }

        return $newlyUnlocked;
    }

    /**
     * Unlocks a specific achievement key (e.g., from checkpoint exam completion).
     * Returns achievement metadata if newly unlocked, or null if invalid/already unlocked.
     *
     * @return array{key: string, title: string, description: string, icon: string}|null
     */
    public function unlockKey(int $userId, string $key): ?array
    {
        $cleanKey = trim($key);
        if ($cleanKey === '') {
            return null;
        }

        $target = null;
        foreach ($this->getCatalog() as $achievement) {
            if (($achievement['key'] ?? '') === $cleanKey) {
                $target = $achievement;
                break;
            }
        }

        if ($target === null) {
            return null;
        }

        if (!$this->repository->unlock($userId, $cleanKey)) {
            return null;
        }

        return $target;
    }

    /**
     * Returns full catalog enriched with unlocked status and unlocked_at timestamp.
     *
     * @return array<int, array{key: string, title: string, description: string, icon: string, unlocked: bool, unlocked_at: ?string}>
     */
    public function getProfileShowcase(int $userId): array
    {
        $unlockedMap = $this->repository->findUnlockedWithDates($userId);
        $showcase = [];

        foreach ($this->getCatalog() as $achievement) {
            $key = (string) ($achievement['key'] ?? '');
            $isUnlocked = $key !== '' && array_key_exists($key, $unlockedMap);

            $showcase[] = [
                'key' => $key,
                'title' => (string) ($achievement['title'] ?? ''),
                'description' => (string) ($achievement['description'] ?? ''),
                'icon' => (string) ($achievement['icon'] ?? ''),
                'unlocked' => $isUnlocked,
                'unlocked_at' => $isUnlocked && $unlockedMap[$key] !== '' ? $unlockedMap[$key] : null,
            ];
        }

        return $showcase;
    }

    /**
     * @param array<string, array{total: int, completed: int}> $levels
     */
    private function isLevelComplete(array $levels, string $cefrLevel): bool
    {
        if (!isset($levels[$cefrLevel])) {
            return false;
        }

        $total = (int) ($levels[$cefrLevel]['total'] ?? 0);
        $completed = (int) ($levels[$cefrLevel]['completed'] ?? 0);

        return $total > 0 && $completed >= $total;
    }
}
