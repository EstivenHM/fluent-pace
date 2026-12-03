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
use App\Services\PlacementService;

final class PlacementController
{
    private PlacementService $placementService;
    private ExerciseTypeRegistry $exerciseTypes;

    public function __construct(
        ?PlacementService $placementService = null,
        ?ExerciseTypeRegistry $exerciseTypes = null
    ) {
        $this->placementService = $placementService ?? new PlacementService();
        $this->exerciseTypes = $exerciseTypes ?? ExerciseTypeRegistry::default();
    }

    public function show(Request $request): void
    {
        if (!Feature::enabled('placement_test')) {
            View::render('errors/404', [
                'pageTitle' => 'Página no encontrada',
            ], 'layouts/main', 404);
            return;
        }

        $placement = $this->placementService->getActivePlacementTest();
        $hasExercises = is_array($placement) && !empty($placement['exercises']);

        $extraCss = [];
        $extraJs = [];
        if ($hasExercises) {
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

        View::render('learning/placement', [
            'pageTitle' => 'Prueba de nivel inicial',
            'placement' => $placement,
            'levelMeta' => LessonService::LEVEL_META,
            'extraCss' => $extraCss,
            'extraJs' => $extraJs,
        ]);
    }

    public function complete(Request $request): void
    {
        if (!Feature::enabled('placement_test')) {
            Response::json([
                'ok' => false,
                'error' => 'Función no disponible.',
            ], 404);
            return;
        }

        $userId = (int) Session::userId();
        $correctCount = (int) $request->input('correct_count', 0);
        $totalCount = (int) $request->input('total_count', 0);

        $result = $this->placementService->evaluateAndAssignLevel($userId, $correctCount, $totalCount);
        if (!$result['ok']) {
            $status = (int) ($result['status'] ?? 422);
            Response::json([
                'ok' => false,
                'error' => (string) ($result['error'] ?? 'No se pudo evaluar la prueba de nivel.'),
            ], $status);
            return;
        }

        Response::json($result, 200);
    }
}
