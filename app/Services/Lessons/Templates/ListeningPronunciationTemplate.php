<?php

declare(strict_types=1);

namespace App\Services\Lessons\Templates;

use App\Core\Feature;
use App\Services\Lessons\LessonTemplateInterface;

final class ListeningPronunciationTemplate implements LessonTemplateInterface
{
    public function key(): string
    {
        return 'listening_pronunciation';
    }

    public function label(): string
    {
        return 'Escucha y pronunciación (10 ejercicios)';
    }

    public function description(): string
    {
        return 'Práctica intensiva de comprensión auditiva y pronunciación con dictados, selección por audio, pares mínimos y repetición guiada.';
    }

    public function allowedKinds(): array
    {
        return ['lesson'];
    }

    public function exerciseCount(): int
    {
        return 10;
    }

    public function typeMix(): array
    {
        return [
            'dictation' => [1, 4],
            'listen_choose' => [1, 4],
            'minimal_pairs' => [1, 4],
            'listening_speaking' => [1, 4],
        ];
    }

    public function minDistinctTypes(): int
    {
        return 3;
    }

    public function promptGuidance(): string
    {
        return 'Include EXACTLY 10 audio and pronunciation exercises in the "exercises" array mixing dictation, listen_choose, minimal_pairs, and listening_speaking (at least 1 and at most 4 of each type, covering at least 3 distinct types), progressing from clear phonetic contrasts to longer listening and speaking tasks.';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('template_listening');
    }
}
