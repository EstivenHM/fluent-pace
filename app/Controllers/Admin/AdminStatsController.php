<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Feature;
use App\Core\Request;
use App\Core\View;
use App\Repositories\ExerciseStatsRepository;

final class AdminStatsController
{
    private ExerciseStatsRepository $statsRepository;

    public function __construct(?ExerciseStatsRepository $statsRepository = null)
    {
        $this->statsRepository = $statsRepository ?? new ExerciseStatsRepository();
    }

    public function index(Request $request): void
    {
        if (!Feature::enabled('exercise_stats')) {
            View::render('errors/404', [
                'pageTitle' => 'Página no encontrada',
            ], 'layouts/admin', 404);
            return;
        }

        $exercises = $this->statsRepository->findHardestExercises(50);

        View::render('admin/stats', [
            'pageTitle' => 'Estadísticas de ejercicios',
            'exercises' => $exercises,
        ], 'layouts/admin');
    }
}
