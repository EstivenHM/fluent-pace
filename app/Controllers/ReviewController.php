<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Exercises\ExerciseTypeRegistry;
use App\Services\MistakeService;

final class ReviewController
{
    private MistakeService $mistakeService;
    private ExerciseTypeRegistry $exerciseTypes;

    public function __construct(
        ?MistakeService $mistakeService = null,
        ?ExerciseTypeRegistry $exerciseTypes = null
    ) {
        $this->mistakeService = $mistakeService ?? new MistakeService();
        $this->exerciseTypes = $exerciseTypes ?? ExerciseTypeRegistry::default();
    }

    public function index(Request $request): void
    {
        if (!Feature::enabled('mistakes_review')) {
            View::render('errors/404', [
                'pageTitle' => 'Página no encontrada',
            ], 'layouts/main', 404);
            return;
        }

        $userId = (int) Session::userId();
        $session = $this->mistakeService->buildReviewSession($userId, MistakeService::DEFAULT_REVIEW_LIMIT);
        $exercises = $session['exercises'];
        $totalActive = (int) $session['total_active'];

        $extraCss = array_values(array_unique(array_merge(
            ['css/exercises.css'],
            $this->exerciseTypes->assetsCss(true)
        )));
        $extraJs = array_values(array_unique(array_merge(
            ['js/engine/hooks.js'],
            $this->exerciseTypes->assetsJs(true),
            ['js/features/mistakesCollector.js', 'js/engine/lessonRunner.js']
        )));

        View::render('learning/review', [
            'pageTitle' => 'Repaso de errores',
            'exercises' => $exercises,
            'totalActive' => $totalActive,
            'extraCss' => $extraCss,
            'extraJs' => $extraJs,
        ]);
    }

    public function complete(Request $request): void
    {
        if (!Feature::enabled('mistakes_review')) {
            Response::json([
                'ok' => false,
                'error' => 'Recurso no disponible.',
            ], 404);
            return;
        }

        $userId = (int) Session::userId();
        $rawExtras = $request->input('extras', []);
        $rawResults = null;

        if (is_array($rawExtras) && isset($rawExtras['mistakes']) && is_array($rawExtras['mistakes'])) {
            $rawResults = $rawExtras['mistakes'];
        } else {
            $directResults = $request->input('results', []);
            if (is_array($directResults)) {
                $rawResults = $directResults;
            }
        }

        if (!is_array($rawResults) || $rawResults === []) {
            Response::json([
                'ok' => false,
                'error' => 'No se recibieron resultados de repaso.',
            ], 422);
            return;
        }

        $result = $this->mistakeService->completeReview($userId, $rawResults);

        Response::json($result, 200);
    }
}
