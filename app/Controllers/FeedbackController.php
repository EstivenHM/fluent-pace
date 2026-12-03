<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\FeedbackService;

final class FeedbackController
{
    private const OLD_KEY = '_old_feedback';

    private FeedbackService $feedbackService;

    public function __construct(?FeedbackService $feedbackService = null)
    {
        $this->feedbackService = $feedbackService ?? new FeedbackService();
    }

    public function create(Request $request): void
    {
        $userId = (int) Session::userId();
        $old = Session::get(self::OLD_KEY, []);
        Session::remove(self::OLD_KEY);

        $oldArray = is_array($old) ? $old : [];
        $lessonPrefill = trim((string) $request->query('lesson', $oldArray['lesson_reference'] ?? ''));

        $exerciseRaw = trim((string) $request->query('exercise', $oldArray['exercise_key'] ?? ''));
        $exerciseSanitized = preg_replace('/[^a-zA-Z0-9]/', '', $exerciseRaw);
        $exercisePrefill = $exerciseSanitized !== null ? substr($exerciseSanitized, 0, 16) : '';

        $categoryQuery = trim((string) $request->query('category', ''));
        $oldCategory = (string) ($oldArray['category'] ?? 'suggestion');
        if ($categoryQuery !== '' && in_array($categoryQuery, FeedbackService::ALLOWED_CATEGORIES, true)) {
            $categoryPrefill = $categoryQuery;
        } elseif (in_array($oldCategory, FeedbackService::ALLOWED_CATEGORIES, true)) {
            $categoryPrefill = $oldCategory;
        } else {
            $categoryPrefill = 'suggestion';
        }

        View::render('feedback/create', [
            'pageTitle' => 'Enviar feedback',
            'categories' => FeedbackService::CATEGORY_LABELS,
            'statusLabels' => FeedbackService::STATUS_LABELS,
            'old' => $oldArray,
            'lessonPrefill' => $lessonPrefill,
            'exercisePrefill' => $exercisePrefill,
            'categoryPrefill' => $categoryPrefill,
            'history' => $this->feedbackService->getStudentHistory($userId),
        ]);
    }

    public function store(Request $request): void
    {
        $userId = (int) Session::userId();
        $category = (string) $request->input('category', 'suggestion');
        $subject = (string) $request->input('subject', '');
        $message = (string) $request->input('message', '');
        $lessonRef = (string) $request->input('lesson_reference', '');
        $exerciseKey = (string) $request->input('exercise_key', '');

        $result = $this->feedbackService->submitFeedback(
            $userId,
            $category,
            $subject,
            $message,
            $lessonRef,
            $exerciseKey
        );

        if (!$result['ok']) {
            Session::set(self::OLD_KEY, [
                'category' => $category,
                'subject' => $subject,
                'message' => $message,
                'lesson_reference' => $lessonRef,
                'exercise_key' => $exerciseKey,
            ]);
            Session::flash('error', (string) ($result['error'] ?? 'No se pudo enviar tu mensaje.'));
            Response::redirect('/feedback');
            return;
        }

        Session::flash('success', '¡Gracias por tu comentario! Nuestro equipo lo revisará pronto.');
        Response::redirect('/feedback');
    }
}
