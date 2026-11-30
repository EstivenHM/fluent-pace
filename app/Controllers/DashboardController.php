<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\LessonService;
use App\Services\ProgressService;

final class DashboardController
{
    private LessonService $lessonService;
    private ProgressService $progressService;

    public function __construct(
        ?LessonService $lessonService = null,
        ?ProgressService $progressService = null
    ) {
        $this->lessonService = $lessonService ?? new LessonService();
        $this->progressService = $progressService ?? new ProgressService();
    }

    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $user = Session::user() ?? [];

        $catalog = $this->lessonService->getDashboardCatalog($userId);
        $streak = $this->progressService->getDashboardSummary($userId);

        View::render('learning/dashboard', [
            'pageTitle' => 'Mis lecciones',
            'user' => $user,
            'catalog' => $catalog,
            'streak' => $streak,
        ]);
    }
}
