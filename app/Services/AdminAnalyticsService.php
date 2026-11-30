<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AnalyticsRepository;

final class AdminAnalyticsService
{
    private AnalyticsRepository $analytics;

    public function __construct(?AnalyticsRepository $analytics = null)
    {
        $this->analytics = $analytics ?? new AnalyticsRepository();
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardMetrics(): array
    {
        $cutoff7dDateTime = gmdate('Y-m-d H:i:s', strtotime('-7 days'));
        $cutoff7dDate = gmdate('Y-m-d', strtotime('-7 days'));
        $cutoff30dDate = gmdate('Y-m-d', strtotime('-30 days'));

        $users = $this->analytics->getUserTotals($cutoff7dDateTime);
        $active7d = $this->analytics->countActiveUsersSince($cutoff7dDate);
        $active30d = $this->analytics->countActiveUsersSince($cutoff30dDate);
        $streaks = $this->analytics->getStreakSummary();
        $levelRows = $this->analytics->getCompletionByLevel();
        $topLessons = $this->analytics->getTopPracticedLessons(8);
        $pendingFeedback = $this->analytics->countPendingFeedback();

        $totalStarted = 0;
        $totalCompleted = 0;
        $levels = [];

        foreach ($levelRows as $row) {
            $started = (int) ($row['started_count'] ?? 0);
            $completed = (int) ($row['completed_count'] ?? 0);
            $totalStarted += $started;
            $totalCompleted += $completed;

            $levels[] = [
                'cefr_level' => (string) $row['cefr_level'],
                'published_lessons' => (int) ($row['published_lessons'] ?? 0),
                'started_count' => $started,
                'completed_count' => $completed,
                'completion_rate' => $started > 0 ? round(($completed / $started) * 100, 1) : 0.0,
            ];
        }

        $globalCompletionRate = $totalStarted > 0
            ? round(($totalCompleted / $totalStarted) * 100, 1)
            : 0.0;

        return [
            'users' => $users,
            'active_7d' => $active7d,
            'active_30d' => $active30d,
            'streaks' => $streaks,
            'global_completion_rate' => $globalCompletionRate,
            'total_started' => $totalStarted,
            'total_completed' => $totalCompleted,
            'levels' => $levels,
            'top_lessons' => $topLessons,
            'pending_feedback' => $pendingFeedback,
        ];
    }
}
