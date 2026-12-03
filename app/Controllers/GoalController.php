<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\GoalService;

final class GoalController
{
    private GoalService $goalService;

    public function __construct(?GoalService $goalService = null)
    {
        $this->goalService = $goalService ?? new GoalService();
    }

    public function update(Request $request): void
    {
        $redirectTarget = $this->resolveRedirectTarget($request);

        if (!Feature::enabled('daily_goal')) {
            Response::redirect($redirectTarget);
            return;
        }

        $userId = (int) Session::userId();
        $lessonsGoal = (int) $request->input('daily_lessons_goal', GoalService::DEFAULT_LESSONS_GOAL);
        $exercisesGoal = (int) $request->input('daily_exercises_goal', GoalService::DEFAULT_EXERCISES_GOAL);

        $saved = $this->goalService->updateGoal($userId, $lessonsGoal, $exercisesGoal);

        Session::flash(
            'success',
            sprintf(
                'Meta diaria actualizada: %d %s o %d ejercicios por día.',
                $saved['lessons_goal'],
                $saved['lessons_goal'] === 1 ? 'lección' : 'lecciones',
                $saved['exercises_goal']
            )
        );

        Response::redirect($redirectTarget);
    }

    private function resolveRedirectTarget(Request $request): string
    {
        $requested = trim((string) $request->input('redirect_to', ''));
        if ($requested === '/profile' || $requested === '/dashboard') {
            return $requested;
        }

        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        if ($referer !== '') {
            $refererPath = (string) parse_url($referer, PHP_URL_PATH);
            if (str_ends_with($refererPath, '/profile')) {
                return '/profile';
            }
        }

        return '/dashboard';
    }
}
