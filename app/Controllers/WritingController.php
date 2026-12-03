<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AiAccess;
use App\Core\Feature;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;

final class WritingController
{
    /** @var array<int, string> */
    private const ALLOWED_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    public function index(Request $request): void
    {
        if (!Feature::enabled('ai_writing_tutor') || !AiAccess::canCurrentUserUseAi()) {
            $this->renderNotFound();
            return;
        }

        $user = Session::user() ?? [];
        $rawLevel = strtoupper(trim((string) ($user['current_level'] ?? 'A1')));
        $defaultLevel = in_array($rawLevel, self::ALLOWED_LEVELS, true) ? $rawLevel : 'A1';

        View::render('learning/writing', [
            'pageTitle' => 'Tutor de escritura IA',
            'defaultLevel' => $defaultLevel,
            'allowedLevels' => self::ALLOWED_LEVELS,
            'extraJs' => [
                'js/ai-client.js',
                'js/features/writingTutor.js',
            ],
        ]);
    }

    private function renderNotFound(string $title = 'Página no encontrada'): void
    {
        View::render('errors/404', [
            'pageTitle' => $title,
        ], 'layouts/main', 404);
    }
}
