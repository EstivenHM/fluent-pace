<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\View;
use App\Services\AdminAnalyticsService;

final class AdminDashboardController
{
    private AdminAnalyticsService $analyticsService;

    public function __construct(?AdminAnalyticsService $analyticsService = null)
    {
        $this->analyticsService = $analyticsService ?? new AdminAnalyticsService();
    }

    public function index(Request $request): void
    {
        $metrics = $this->analyticsService->getDashboardMetrics();

        View::render('admin/dashboard', [
            'pageTitle' => 'Analíticas',
            'metrics' => $metrics,
        ], 'layouts/admin');
    }
}
