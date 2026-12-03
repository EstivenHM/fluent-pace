<?php

declare(strict_types=1);

namespace App\Services\Widgets;

use App\Controllers\ExamController;
use App\Repositories\LessonRepository;
use App\Services\LessonService;

final class CheckpointWidgetProvider implements WidgetProviderInterface
{
    private LessonRepository $lessons;

    public function __construct(?LessonRepository $lessons = null)
    {
        $this->lessons = $lessons ?? new LessonRepository();
    }

    public function key(): string
    {
        return 'checkpoint';
    }

    public function slot(): string
    {
        return 'dashboard';
    }

    public function flag(): ?string
    {
        return 'checkpoint_exam';
    }

    /**
     * @return array{available: array<int, array{level: string, level_name: string, title: string, percent: int, completed: int, total: int}>}
     */
    public function data(int $userId): array
    {
        $checkpoints = $this->lessons->findPublishedByKind('checkpoint');
        if ($checkpoints === []) {
            return ['available' => []];
        }

        $byLevel = [];
        foreach ($checkpoints as $row) {
            $lvl = strtoupper((string) ($row['cefr_level'] ?? ''));
            if ($lvl !== '' && !isset($byLevel[$lvl])) {
                $byLevel[$lvl] = $row;
            }
        }

        $available = [];
        foreach (LessonService::ALLOWED_LEVELS as $level) {
            if (!isset($byLevel[$level])) {
                continue;
            }

            $stats = $this->lessons->getLevelProgressStats($userId, $level);
            $total = (int) ($stats['total'] ?? 0);
            $completed = (int) ($stats['completed'] ?? 0);
            $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

            if ($total > 0 && $percent >= ExamController::UNLOCK_THRESHOLD) {
                $available[] = [
                    'level' => $level,
                    'level_name' => LessonService::LEVEL_META[$level]['name'] ?? $level,
                    'title' => (string) ($byLevel[$level]['title'] ?? ('Examen de bloque ' . $level)),
                    'percent' => $percent,
                    'completed' => $completed,
                    'total' => $total,
                ];
            }
        }

        return [
            'available' => $available,
        ];
    }

    public function cssAsset(): ?string
    {
        return null;
    }
}
