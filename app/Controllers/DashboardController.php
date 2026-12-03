<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\LessonService;
use App\Services\ProgressService;
use App\Services\Widgets\WidgetRegistry;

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
        $widgets = WidgetRegistry::collect('dashboard', $userId);
        $widgetCss = WidgetRegistry::collectCss('dashboard');

        View::render('learning/dashboard', [
            'pageTitle' => 'Mis lecciones',
            'user' => $user,
            'catalog' => $catalog,
            'streak' => $streak,
            'widgets' => $widgets,
            'extraCss' => $widgetCss,
        ]);
    }

    public function showLevel(Request $request, string $level): void
    {
        $userId = (int) Session::userId();
        $rawPage = $request->query('page');
        $page = is_string($rawPage) && ctype_digit($rawPage)
            ? max(1, (int) $rawPage)
            : 1;

        $levelCatalog = $this->lessonService->getLevelCatalog($userId, $level, $page);
        if ($levelCatalog === null) {
            View::render('errors/404', [
                'pageTitle' => 'Nivel no encontrado',
            ], 'layouts/main', 404);
            return;
        }

        View::render('learning/level_lessons', [
            'pageTitle' => 'Clases ' . $levelCatalog['code'] . ' — ' . $levelCatalog['name'],
            'levelCatalog' => $levelCatalog,
        ]);
    }
}
