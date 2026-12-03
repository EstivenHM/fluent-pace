<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\LessonRepository;
use App\Services\AchievementService;
use App\Services\Exercises\ExerciseTypeRegistry;
use App\Services\LessonService;
use App\Services\ProgressService;

final class ExamController
{
    public const UNLOCK_THRESHOLD = 80;
    public const PASS_THRESHOLD = 70;

    private const MAX_EXTRAS_BYTES = 51200;

    private LessonRepository $lessons;
    private ProgressService $progressService;
    private AchievementService $achievementService;
    private ExerciseTypeRegistry $exerciseTypes;

    public function __construct(
        ?LessonRepository $lessons = null,
        ?ProgressService $progressService = null,
        ?AchievementService $achievementService = null,
        ?ExerciseTypeRegistry $exerciseTypes = null
    ) {
        $this->lessons = $lessons ?? new LessonRepository();
        $this->progressService = $progressService ?? new ProgressService();
        $this->achievementService = $achievementService ?? new AchievementService();
        $this->exerciseTypes = $exerciseTypes ?? ExerciseTypeRegistry::default();
    }

    public function showCheckpoint(Request $request, string $level): void
    {
        if (!Feature::enabled('checkpoint_exam')) {
            $this->renderNotFound();
            return;
        }

        $cleanLevel = strtoupper(trim($level));
        if (!in_array($cleanLevel, LessonService::ALLOWED_LEVELS, true)) {
            $this->renderNotFound('Nivel no encontrado');
            return;
        }

        $userId = (int) Session::userId();
        $stats = $this->lessons->getLevelProgressStats($userId, $cleanLevel);
        $totalLessons = (int) ($stats['total'] ?? 0);
        $completedLessons = (int) ($stats['completed'] ?? 0);
        $progressPercent = $totalLessons > 0
            ? (int) round(($completedLessons / $totalLessons) * 100)
            : 0;
        $isUnlocked = $totalLessons > 0 && $progressPercent >= self::UNLOCK_THRESHOLD;

        $exam = null;
        $examProgress = null;
        $extraCss = [];
        $extraJs = [];

        if ($isUnlocked) {
            $checkpoints = $this->lessons->findPublishedByKind('checkpoint', $cleanLevel);
            $examRow = $checkpoints[0] ?? null;

            if (is_array($examRow)) {
                $decoded = json_decode((string) ($examRow['content_json'] ?? ''), true);
                $rawExercises = is_array($decoded) && is_array($decoded['exercises'] ?? null)
                    ? array_values($decoded['exercises'])
                    : [];

                $exercises = [];
                foreach ($rawExercises as $ex) {
                    if (is_array($ex)) {
                        $ex['_key'] = LessonService::computeExerciseKey($ex);
                        $exercises[] = $ex;
                    }
                }

                $exam = [
                    'id' => (int) $examRow['id'],
                    'slug' => (string) $examRow['slug'],
                    'cefr_level' => (string) $examRow['cefr_level'],
                    'lesson_kind' => (string) ($examRow['lesson_kind'] ?? 'checkpoint'),
                    'title' => (string) $examRow['title'],
                    'summary' => (string) $examRow['summary'],
                    'exercises' => $exercises,
                ];

                $examProgress = $this->progressService->getUserLessonProgress($userId, (int) $examRow['id']);

                if ($exercises !== []) {
                    $extraCss = array_values(array_unique(array_merge(
                        ['css/exercises.css'],
                        $this->exerciseTypes->assetsCss(true)
                    )));

                    $featureScripts = [];
                    if (Feature::enabled('achievements')) {
                        $assetsRoot = defined('ROOT_PATH')
                            ? ROOT_PATH . '/assets'
                            : dirname(__DIR__, 2) . '/assets';
                        if (is_file($assetsRoot . '/js/features/achievementToast.js')) {
                            $featureScripts[] = 'js/features/achievementToast.js';
                        }
                    }

                    $extraJs = array_values(array_unique(array_merge(
                        ['js/engine/hooks.js'],
                        $this->exerciseTypes->assetsJs(true),
                        $featureScripts,
                        ['js/engine/lessonRunner.js']
                    )));
                }
            }
        }

        View::render('learning/exam', [
            'pageTitle' => 'Examen de bloque · ' . $cleanLevel,
            'level' => $cleanLevel,
            'levelMeta' => LessonService::LEVEL_META[$cleanLevel],
            'isUnlocked' => $isUnlocked,
            'unlockThreshold' => self::UNLOCK_THRESHOLD,
            'passThreshold' => self::PASS_THRESHOLD,
            'progressPercent' => $progressPercent,
            'completedLessons' => $completedLessons,
            'totalLessons' => $totalLessons,
            'exam' => $exam,
            'examProgress' => $examProgress,
            'extraCss' => $extraCss,
            'extraJs' => $extraJs,
        ]);
    }

    public function complete(Request $request, string $id): void
    {
        if (!Feature::enabled('checkpoint_exam')) {
            Response::json([
                'ok' => false,
                'error' => 'Función no disponible.',
            ], 404);
            return;
        }

        if (!ctype_digit($id) || (int) $id <= 0) {
            Response::json([
                'ok' => false,
                'error' => 'Identificador de examen inválido.',
            ], 422);
            return;
        }

        $examId = (int) $id;
        $examRow = $this->lessons->findPublishedById($examId);
        if ($examRow === null || (string) ($examRow['lesson_kind'] ?? '') !== 'checkpoint') {
            Response::json([
                'ok' => false,
                'error' => 'Examen no encontrado.',
            ], 404);
            return;
        }

        $userId = (int) Session::userId();
        $correctCount = (int) $request->input('correct_count', 0);
        $totalCount = (int) $request->input('total_count', 0);
        $rawFlashcards = $request->input('flashcards', []);
        $flashcards = is_array($rawFlashcards) ? $rawFlashcards : [];

        if ($totalCount <= 0) {
            Response::json([
                'ok' => false,
                'error' => 'El total de ejercicios debe ser mayor a cero.',
            ], 422);
            return;
        }

        $rawExtras = $request->input('extras', []);
        if ($rawExtras === null) {
            $extras = [];
        } elseif (!is_array($rawExtras)) {
            Response::json([
                'ok' => false,
                'error' => 'El campo extras debe ser un objeto válido.',
            ], 422);
            return;
        } else {
            $encodedExtras = json_encode($rawExtras, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($encodedExtras) || strlen($encodedExtras) > self::MAX_EXTRAS_BYTES) {
                Response::json([
                    'ok' => false,
                    'error' => 'El bloque extras excede el tamaño máximo permitido.',
                ], 422);
                return;
            }
            $extras = $rawExtras;
        }

        $result = $this->progressService->completeLesson(
            $userId,
            $examId,
            $correctCount,
            $totalCount,
            $flashcards,
            $extras
        );

        if (!$result['ok']) {
            $status = (int) ($result['status'] ?? 400);
            Response::json([
                'ok' => false,
                'error' => (string) ($result['error'] ?? 'No se pudo guardar el resultado del examen.'),
            ], $status);
            return;
        }

        $score = (int) ($result['score'] ?? 0);
        $passed = $score >= self::PASS_THRESHOLD;

        $result['passed'] = $passed;
        $result['pass_threshold'] = self::PASS_THRESHOLD;
        $result['is_completed'] = $passed;

        if ($passed && Feature::enabled('achievements')) {
            $levelKey = 'level_' . strtolower((string) ($examRow['cefr_level'] ?? '')) . '_complete';
            $unlockedAchievement = $this->achievementService->unlockKey($userId, $levelKey);

            if ($unlockedAchievement !== null) {
                $resultExtras = is_array($result['extras'] ?? null) ? $result['extras'] : [];
                $achievementsBlock = is_array($resultExtras['achievements'] ?? null)
                    ? $resultExtras['achievements']
                    : [];
                $unlockedList = is_array($achievementsBlock['unlocked'] ?? null)
                    ? $achievementsBlock['unlocked']
                    : [];

                $alreadyInList = false;
                foreach ($unlockedList as $item) {
                    if (is_array($item) && ($item['key'] ?? '') === $unlockedAchievement['key']) {
                        $alreadyInList = true;
                        break;
                    }
                }

                if (!$alreadyInList) {
                    $unlockedList[] = $unlockedAchievement;
                }

                $achievementsBlock['unlocked'] = $unlockedList;
                $resultExtras['achievements'] = $achievementsBlock;
                $result['extras'] = $resultExtras;
            }
        }

        Response::json($result, 200);
    }

    private function renderNotFound(string $title = 'Página no encontrada'): void
    {
        View::render('errors/404', [
            'pageTitle' => $title,
        ], 'layouts/main', 404);
    }
}
