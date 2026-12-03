<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\FeedbackRepository;

final class FeedbackService
{
    public const ALLOWED_CATEGORIES = ['bug', 'content_error', 'suggestion', 'other'];
    public const ALLOWED_STATUSES = ['pending', 'reviewed', 'resolved'];
    private const COOLDOWN_SECONDS = 30;
    private const SESSION_LAST_KEY = '_last_feedback_ts';

    /** @var array<string, string> */
    public const CATEGORY_LABELS = [
        'bug' => 'Error técnico',
        'content_error' => 'Error en lección',
        'suggestion' => 'Sugerencia',
        'other' => 'Otro',
    ];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        'pending' => 'Pendiente',
        'reviewed' => 'Revisado',
        'resolved' => 'Resuelto',
    ];

    private FeedbackRepository $feedback;

    public function __construct(?FeedbackRepository $feedback = null)
    {
        $this->feedback = $feedback ?? new FeedbackRepository();
    }

    /**
     * @return array{ok: bool, id?: int, error?: string}
     */
    public function submitFeedback(
        int $userId,
        string $category,
        string $subject,
        string $message,
        ?string $lessonReference = null,
        ?string $exerciseKey = null
    ): array {
        $lastTs = (int) Session::get(self::SESSION_LAST_KEY, 0);
        if ($lastTs > 0 && (time() - $lastTs) < self::COOLDOWN_SECONDS) {
            return ['ok' => false, 'error' => 'Por favor espera unos segundos antes de enviar otro mensaje.'];
        }

        $cleanCategory = trim($category);
        if (!in_array($cleanCategory, self::ALLOWED_CATEGORIES, true)) {
            $cleanCategory = 'suggestion';
        }

        $cleanSubject = trim($subject);
        if (mb_strlen($cleanSubject) < 3 || mb_strlen($cleanSubject) > 150) {
            return ['ok' => false, 'error' => 'El asunto debe tener entre 3 y 150 caracteres.'];
        }

        $cleanMessage = trim($message);
        if (mb_strlen($cleanMessage) < 10 || mb_strlen($cleanMessage) > 2000) {
            return ['ok' => false, 'error' => 'El mensaje debe tener entre 10 y 2000 caracteres.'];
        }

        $cleanRef = $lessonReference !== null ? trim($lessonReference) : '';
        $refValue = $cleanRef !== '' ? mb_substr($cleanRef, 0, 120) : null;

        $cleanExerciseKey = $exerciseKey !== null
            ? preg_replace('/[^a-zA-Z0-9]/', '', trim($exerciseKey))
            : '';
        $exerciseKeyValue = ($cleanExerciseKey !== null && $cleanExerciseKey !== '')
            ? substr($cleanExerciseKey, 0, 16)
            : null;

        $id = $this->feedback->create(
            $userId,
            $cleanCategory,
            $cleanSubject,
            $cleanMessage,
            $refValue,
            $exerciseKeyValue
        );
        Session::set(self::SESSION_LAST_KEY, time());

        return ['ok' => true, 'id' => $id];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStudentHistory(int $userId): array
    {
        return $this->feedback->findByUser($userId, 10);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, counts: array<string, int>, filters: array{status: ?string, category: ?string}}
     */
    public function getAdminInbox(?string $status, ?string $category): array
    {
        $validStatus = ($status !== null && in_array($status, self::ALLOWED_STATUSES, true)) ? $status : null;
        $validCategory = ($category !== null && in_array($category, self::ALLOWED_CATEGORIES, true)) ? $category : null;

        return [
            'items' => $this->feedback->findAllFiltered($validStatus, $validCategory),
            'counts' => $this->feedback->countByStatus(),
            'filters' => [
                'status' => $validStatus,
                'category' => $validCategory,
            ],
        ];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function changeStatus(int $feedbackId, string $status): array
    {
        if ($feedbackId <= 0) {
            return ['ok' => false, 'error' => 'Mensaje inválido.'];
        }

        $cleanStatus = trim($status);
        if (!in_array($cleanStatus, self::ALLOWED_STATUSES, true)) {
            return ['ok' => false, 'error' => 'Estado no válido.'];
        }

        if (!$this->feedback->updateStatus($feedbackId, $cleanStatus)) {
            return ['ok' => false, 'error' => 'No se encontró el mensaje solicitado.'];
        }

        return ['ok' => true];
    }
}
