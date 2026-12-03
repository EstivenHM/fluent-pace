<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Repositories\FlashcardRepository;

final class ExportController
{
    private FlashcardRepository $flashcards;

    public function __construct(?FlashcardRepository $flashcards = null)
    {
        $this->flashcards = $flashcards ?? new FlashcardRepository();
    }

    public function exportCsv(Request $request): void
    {
        if (!$this->isFeatureEnabled()) {
            $this->renderNotFound();
            return;
        }

        $cards = $this->fetchUserCards($request);

        http_response_code(200);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="fluent-pace-vocabulary.csv"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            return;
        }

        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['word', 'translation_hint', 'cefr_level', 'status', 'review_count'], ',', '"', '');

        foreach ($cards as $card) {
            fputcsv($stream, [
                $this->sanitizeCsvCell((string) ($card['word'] ?? '')),
                $this->sanitizeCsvCell((string) ($card['translation_hint'] ?? '')),
                $this->sanitizeCsvCell((string) ($card['cefr_level'] ?? '')),
                $this->sanitizeCsvCell((string) ($card['status'] ?? '')),
                $this->sanitizeCsvCell((string) (int) ($card['review_count'] ?? 0)),
            ], ',', '"', '');
        }

        rewind($stream);
        fpassthru($stream);
        fclose($stream);
    }

    public function exportAnki(Request $request): void
    {
        if (!$this->isFeatureEnabled()) {
            $this->renderNotFound();
            return;
        }

        $cards = $this->fetchUserCards($request);

        http_response_code(200);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="fluent-pace-anki.txt"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $lines = [];
        foreach ($cards as $card) {
            $word = $this->sanitizeAnkiField((string) ($card['word'] ?? ''));
            $translation = $this->sanitizeAnkiField((string) ($card['translation_hint'] ?? ''));
            $level = $this->sanitizeAnkiField((string) ($card['cefr_level'] ?? ''));

            $lines[] = $word . "\t" . $translation . "\t" . $level;
        }

        if ($lines !== []) {
            echo implode("\n", $lines) . "\n";
        }
    }

    private function isFeatureEnabled(): bool
    {
        return Feature::enabled('export_vocabulary');
    }

    private function renderNotFound(): void
    {
        View::render('errors/404', [
            'pageTitle' => 'Página no encontrada',
        ], 'layouts/main', 404);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchUserCards(Request $request): array
    {
        $userId = (int) Session::userId();
        $statusFilter = $request->query('status');

        return $this->flashcards->findAllByUser(
            $userId,
            is_string($statusFilter) ? $statusFilter : null
        );
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function sanitizeAnkiField(string $value): string
    {
        $cleaned = preg_replace('/[\t\r\n]+/', ' ', $value);

        return trim($cleaned ?? $value);
    }
}
