<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\LessonRepository;
use App\Repositories\UserRepository;

final class PlacementService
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

    /**
     * Loads the first published placement test (lesson_kind='placement'),
     * decodes content_json, and injects _key into each exercise.
     *
     * @return ?array<string, mixed>
     */
    public function getActivePlacementTest(): ?array
    {
        $rows = $this->lessons->findPublishedByKind('placement');
        if ($rows === []) {
            return null;
        }

        $row = $rows[0];
        $decoded = json_decode((string) ($row['content_json'] ?? ''), true);
        if (!is_array($decoded)) {
            return null;
        }

        $rawTheory = is_array($decoded['theory'] ?? null) ? $decoded['theory'] : [];
        $theory = [
            'intro' => (string) ($rawTheory['intro'] ?? ''),
            'key_rules' => is_array($rawTheory['key_rules'] ?? null) ? array_values($rawTheory['key_rules']) : [],
            'examples' => is_array($rawTheory['examples'] ?? null) ? array_values($rawTheory['examples']) : [],
            'vocabulary' => is_array($rawTheory['vocabulary'] ?? null) ? array_values($rawTheory['vocabulary']) : [],
        ];

        $rawExercises = is_array($decoded['exercises'] ?? null) ? array_values($decoded['exercises']) : [];
        $exercises = [];
        foreach ($rawExercises as $exercise) {
            if (is_array($exercise)) {
                $exercise['_key'] = LessonService::computeExerciseKey($exercise);
                $exercises[] = $exercise;
            }
        }

        $meta = is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [];

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'cefr_level' => (string) ($row['cefr_level'] ?? 'A1'),
            'lesson_kind' => (string) ($row['lesson_kind'] ?? 'placement'),
            'title' => (string) ($row['title'] ?? 'Prueba de nivel inicial'),
            'summary' => (string) ($row['summary'] ?? ''),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
            'meta' => $meta,
            'theory' => $theory,
            'exercises' => $exercises,
        ];
    }

    /**
     * Evaluates placement test results, maps percentage to CEFR level,
     * persists current_level on the user, and updates session state.
     *
     * Thresholds:
     *   < 35%  => A1
     *   35-59% => A2
     *   60-82% => B1
     *   >= 83% => B2
     *
     * @return array{ok: bool, assigned_level?: string, score?: int, status?: int, error?: string}
     */
    public function evaluateAndAssignLevel(int $userId, int $correctCount, int $totalCount): array
    {
        if ($userId <= 0) {
            return [
                'ok' => false,
                'status' => 401,
                'error' => 'Usuario no autenticado.',
            ];
        }

        if ($totalCount <= 0) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'El total de ejercicios debe ser mayor a cero.',
            ];
        }

        $safeCorrect = max(0, min($totalCount, $correctCount));
        $score = (int) round(($safeCorrect / $totalCount) * 100);

        if ($score < 35) {
            $assignedLevel = 'A1';
        } elseif ($score < 60) {
            $assignedLevel = 'A2';
        } elseif ($score < 83) {
            $assignedLevel = 'B1';
        } else {
            $assignedLevel = 'B2';
        }

        $this->users->updateCurrentLevel($userId, $assignedLevel);

        $sessionUser = Session::user();
        if (is_array($sessionUser) && (int) ($sessionUser['id'] ?? 0) === $userId) {
            $sessionUser['current_level'] = $assignedLevel;
            Session::setUser($sessionUser);
        }

        return [
            'ok' => true,
            'assigned_level' => $assignedLevel,
            'score' => $score,
        ];
    }
}
