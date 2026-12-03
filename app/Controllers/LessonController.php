<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AiAccess;
use App\Core\Feature;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Exercises\ExerciseTypeRegistry;
use App\Services\LessonService;
use App\Services\ProgressService;

final class LessonController
{
    private const MAX_EXTRAS_BYTES = 51200;

    /** @var array<string, string> */
    private const LESSON_FEATURE_SCRIPTS = [
        'mistakes_review' => 'js/features/mistakesCollector.js',
        'achievements' => 'js/features/achievementToast.js',
        'exercise_stats' => 'js/features/resultsCollector.js',
        'report_exercise' => 'js/features/reportExercise.js',
        'lesson_notes' => 'js/features/lessonNotes.js',
        'student_ai' => 'js/ai-client.js',
        'ai_explain_again' => 'js/features/explainAgain.js',
        'pronunciation_score' => 'js/features/pronunciationScore.js',
    ];

    private LessonService $lessonService;
    private ProgressService $progressService;
    private ExerciseTypeRegistry $exerciseTypes;

    public function __construct(
        ?LessonService $lessonService = null,
        ?ProgressService $progressService = null,
        ?ExerciseTypeRegistry $exerciseTypes = null
    ) {
        $this->lessonService = $lessonService ?? new LessonService();
        $this->progressService = $progressService ?? new ProgressService();
        $this->exerciseTypes = $exerciseTypes ?? ExerciseTypeRegistry::default();
    }

    public function show(Request $request, string $slug): void
    {
        $lesson = $this->lessonService->getLessonBySlug($slug);
        if ($lesson === null) {
            View::render('errors/404', [
                'pageTitle' => 'Lección no encontrada',
            ], 'layouts/main', 404);
            return;
        }

        $userId = (int) Session::userId();
        $progress = $this->progressService->getUserLessonProgress($userId, (int) $lesson['id']);
        $spanishSupport = $this->progressService->getSpanishSupportPolicy($userId, (string) $lesson['cefr_level']);

        $extraCss = array_values(array_unique(array_merge(
            ['css/exercises.css'],
            $this->exerciseTypes->assetsCss(true)
        )));
        $extraJs = array_values(array_unique(array_merge(
            ['js/engine/hooks.js'],
            $this->exerciseTypes->assetsJs(true),
            $this->getLessonFeatureAssets(),
            ['js/engine/lessonRunner.js']
        )));

        View::render('learning/lesson', [
            'pageTitle' => $lesson['cefr_level'] . ' · ' . $lesson['title'],
            'lesson' => $lesson,
            'progress' => $progress,
            'spanishSupport' => $spanishSupport,
            'extraCss' => $extraCss,
            'extraJs' => $extraJs,
        ]);
    }

    public function complete(Request $request, string $id): void
    {
        if (!ctype_digit($id) || (int) $id <= 0) {
            Response::json([
                'ok' => false,
                'error' => 'Identificador de lección inválido.',
            ], 422);
            return;
        }

        $lessonId = (int) $id;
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
            $lessonId,
            $correctCount,
            $totalCount,
            $flashcards,
            $extras
        );

        if (!$result['ok']) {
            $status = (int) ($result['status'] ?? 400);
            Response::json([
                'ok' => false,
                'error' => (string) ($result['error'] ?? 'No se pudo guardar el progreso.'),
            ], $status);
            return;
        }

        Response::json($result, 200);
    }

    /**
     * @return array<int, string>
     */
    private function getLessonFeatureAssets(): array
    {
        $assetsRoot = defined('ROOT_PATH')
            ? ROOT_PATH . '/assets'
            : dirname(__DIR__, 2) . '/assets';

        $scripts = [];
        $canUseAi = AiAccess::canCurrentUserUseAi();
        foreach (self::LESSON_FEATURE_SCRIPTS as $flag => $relativeJs) {
            if ($flag === 'student_ai') {
                if (!$canUseAi || (!Feature::enabled('student_ai') && !Feature::enabled('ai_explain_again'))) {
                    continue;
                }
            } elseif ($flag === 'ai_explain_again') {
                if (!Feature::enabled($flag) || !$canUseAi) {
                    continue;
                }
            } elseif (!Feature::enabled($flag)) {
                continue;
            }
            if (is_file($assetsRoot . '/' . $relativeJs)) {
                $scripts[] = $relativeJs;
            }
        }

        return $scripts;
    }
}
