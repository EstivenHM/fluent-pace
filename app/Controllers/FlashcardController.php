<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\FlashcardService;

final class FlashcardController
{
    private FlashcardService $flashcardService;

    public function __construct(?FlashcardService $flashcardService = null)
    {
        $this->flashcardService = $flashcardService ?? new FlashcardService();
    }

    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $user = Session::user() ?? [];
        $statusFilter = $request->query('status');
        $deck = $this->flashcardService->getUserDeck(
            $userId,
            is_string($statusFilter) ? $statusFilter : null
        );

        View::render('learning/flashcards', [
            'pageTitle' => 'Mis Flashcards',
            'user' => $user,
            'deck' => $deck,
            'srsEnabled' => (bool) ($deck['srs_enabled'] ?? false),
            'levels' => FlashcardService::ALLOWED_LEVELS,
            'extraCss' => ['css/exercises.css'],
            'extraJs' => ['js/engine/flashcards.js'],
        ]);
    }

    public function sync(Request $request): void
    {
        $userId = (int) Session::userId();
        $user = Session::user() ?? [];
        $defaultLevel = (string) ($user['current_level'] ?? 'A1');

        $items = $request->input('items', []);
        if (!is_array($items) || $items === []) {
            Response::json([
                'ok' => false,
                'error' => 'Debes enviar al menos una tarjeta para sincronizar.',
            ], 422);
            return;
        }

        $result = $this->flashcardService->syncBatch($userId, $items, $defaultLevel);
        if (!$result['ok']) {
            Response::json($result, 422);
            return;
        }

        Response::json($result, 200);
    }
}
