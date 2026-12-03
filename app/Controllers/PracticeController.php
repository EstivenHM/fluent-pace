<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Exercises\ExerciseTypeRegistry;
use App\Services\LessonService;
use App\Services\PracticeService;

final class PracticeController
{
    private PracticeService $practiceService;
    private ExerciseTypeRegistry $exerciseTypes;

    public function __construct(
        ?PracticeService $practiceService = null,
        ?ExerciseTypeRegistry $exerciseTypes = null
    ) {
        $this->practiceService = $practiceService ?? new PracticeService();
        $this->exerciseTypes = $exerciseTypes ?? ExerciseTypeRegistry::default();
    }

    public function index(Request $request): void
    {
        if (!Feature::enabled('mixed_practice')) {
            $this->renderNotFound();
            return;
        }

        $user = Session::user();
        $preferredLevel = is_array($user) ? (string) ($user['current_level'] ?? 'A1') : 'A1';
        $targetLevel = $this->practiceService->normalizeLevel($preferredLevel) ?? 'A1';

        Response::redirect('/practice/' . $targetLevel);
    }

    public function showLevel(Request $request, string $level): void
    {
        if (!Feature::enabled('mixed_practice')) {
            $this->renderNotFound();
            return;
        }

        $cleanLevel = $this->practiceService->normalizeLevel($level);
        if ($cleanLevel === null) {
            $this->renderNotFound('Nivel de práctica no encontrado');
            return;
        }

        $userId = (int) Session::userId();
        $session = $this->practiceService->buildMixedSession($userId, $cleanLevel, PracticeService::DEFAULT_LIMIT);
        $completedCounts = $this->practiceService->getCompletedCountsByLevel($userId);

        $extraCss = [];
        $extraJs = [];
        if ($session['exercises'] !== []) {
            $extraCss = array_values(array_unique(array_merge(
                ['css/exercises.css'],
                $this->exerciseTypes->assetsCss(true)
            )));
            $extraJs = array_values(array_unique(array_merge(
                ['js/engine/hooks.js'],
                $this->exerciseTypes->assetsJs(true),
                ['js/engine/lessonRunner.js']
            )));
        }

        View::render('learning/practice', [
            'pageTitle' => 'Práctica mixta · ' . $cleanLevel,
            'level' => $cleanLevel,
            'levelMeta' => LessonService::LEVEL_META[$cleanLevel],
            'allLevels' => LessonService::LEVEL_META,
            'completedCounts' => $completedCounts,
            'session' => $session,
            'extraCss' => $extraCss,
            'extraJs' => $extraJs,
        ]);
    }

    public function complete(Request $request): void
    {
        if (!Feature::enabled('mixed_practice')) {
            Response::json([
                'ok' => false,
                'error' => 'Función no disponible.',
            ], 404);
            return;
        }

        $userId = (int) Session::userId();
        $rawLevel = $request->input('cefr_level');
        if (!is_string($rawLevel) || trim($rawLevel) === '') {
            $rawLevel = $request->input('level');
        }
        if (!is_string($rawLevel) || trim($rawLevel) === '') {
            $rawLevel = $request->query('level', '');
        }
        $cefrLevel = is_string($rawLevel) ? $rawLevel : '';

        $correctCount = (int) $request->input('correct_count', 0);
        $totalCount = (int) $request->input('total_count', 0);
        $rawFlashcards = $request->input('flashcards', []);
        $flashcards = is_array($rawFlashcards) ? $rawFlashcards : [];

        $result = $this->practiceService->completeMixedSession(
            $userId,
            $cefrLevel,
            $correctCount,
            $totalCount,
            $flashcards
        );

        if (!$result['ok']) {
            $status = (int) ($result['status'] ?? 422);
            Response::json([
                'ok' => false,
                'error' => (string) ($result['error'] ?? 'No se pudo registrar la práctica.'),
            ], $status);
            return;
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
