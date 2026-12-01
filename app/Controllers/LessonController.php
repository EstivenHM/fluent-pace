<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\LessonService;
use App\Services\ProgressService;

final class LessonController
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

    public function show(Request $request, string $slug): void
    {
        $lesson = $this->lessonService->getLessonBySlug($slug);
        if ($lesson === null) {
            View::render('errors/404', [
                'pageTitle' => 'Lección no encontrada',
            ], 'layouts/main', 404);
            return;
        }

        $userId = (int) Session::userId();
        $progress = $this->progressService->getUserLessonProgress($userId, (int) $lesson['id']);
        $spanishSupport = $this->progressService->getSpanishSupportPolicy($userId, (string) $lesson['cefr_level']);

        View::render('learning/lesson', [
            'pageTitle' => $lesson['cefr_level'] . ' · ' . $lesson['title'],
            'lesson' => $lesson,
            'progress' => $progress,
            'spanishSupport' => $spanishSupport,
            'extraCss' => ['css/exercises.css'],
            'extraJs' => [
                'js/engine/multipleChoice.js',
                'js/engine/fillBlanks.js',
                'js/engine/sentenceBuilder.js',
                'js/engine/flashcards.js',
                'js/engine/speechPractice.js',
                'js/engine/lessonRunner.js',
            ],
        ]);
    }

    public function complete(Request $request, string $id): void
    {
        if (!ctype_digit($id) || (int) $id <= 0) {
            Response::json([
                'ok' => false,
                'error' => 'Identificador de lección inválido.',
            ], 422);
            return;
        }

        $lessonId = (int) $id;
        $userId = (int) Session::userId();
        $correctCount = (int) $request->input('correct_count', 0);
        $totalCount = (int) $request->input('total_count', 0);
        $rawFlashcards = $request->input('flashcards', []);
        $flashcards = is_array($rawFlashcards) ? $rawFlashcards : [];

        if ($totalCount <= 0) {
            Response::json([
                'ok' => false,
                'error' => 'El total de ejercicios debe ser mayor a cero.',
            ], 422);
            return;
        }

        $result = $this->progressService->completeLesson(
            $userId,
            $lessonId,
            $correctCount,
            $totalCount,
            $flashcards
        );

        if (!$result['ok']) {
            $status = (int) ($result['status'] ?? 400);
            Response::json([
                'ok' => false,
                'error' => (string) ($result['error'] ?? 'No se pudo guardar el progreso.'),
            ], $status);
            return;
        }

        Response::json($result, 200);
    }
}
