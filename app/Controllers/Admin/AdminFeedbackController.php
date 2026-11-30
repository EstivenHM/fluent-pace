<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\FeedbackService;

final class AdminFeedbackController
{
    private FeedbackService $feedbackService;

    public function __construct(?FeedbackService $feedbackService = null)
    {
        $this->feedbackService = $feedbackService ?? new FeedbackService();
    }

    public function index(Request $request): void
    {
        $status = $request->query('status');
        $category = $request->query('category');

        $inbox = $this->feedbackService->getAdminInbox(
            is_string($status) ? $status : null,
            is_string($category) ? $category : null
        );

        View::render('admin/feedback_index', [
            'pageTitle' => 'Buzón de Feedback',
            'inbox' => $inbox,
            'categoryLabels' => FeedbackService::CATEGORY_LABELS,
            'statusLabels' => FeedbackService::STATUS_LABELS,
        ], 'layouts/admin');
    }

    public function updateStatus(Request $request, string $id): void
    {
        $feedbackId = ctype_digit($id) ? (int) $id : 0;
        $newStatus = (string) $request->input('status', 'resolved');

        $result = $this->feedbackService->changeStatus($feedbackId, $newStatus);
        if (!$result['ok']) {
            Session::flash('error', (string) ($result['error'] ?? 'No se pudo actualizar el estado.'));
        } else {
            Session::flash('success', 'Estado del mensaje actualizado.');
        }

        Response::redirect('/admin/feedback');
    }
}
