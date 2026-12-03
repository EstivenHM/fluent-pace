<?php

declare(strict_types=1);

namespace App\Services\Lessons\Templates;

use App\Core\Feature;
use App\Services\Lessons\LessonTemplateInterface;

final class MixedExtendedTemplate implements LessonTemplateInterface
{
    public function key(): string
    {
        return 'mixed_extended';
    }

    public function label(): string
    {
        return 'Mixta extendida (10 ejercicios · todos los tipos)';
    }

    public function description(): string
    {
        return 'Mezcla los tipos clásicos con los nuevos formatos interactivos (dictado, detectar errores, relacionar pares, ordenar diálogo, lectura comprensiva, transformación, escuchar y elegir, y pares mínimos).';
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
            '*' => [0, 3],
        ];
    }

    public function minDistinctTypes(): int
    {
        return 4;
    }

    public function promptGuidance(): string
    {
        return 'Include EXACTLY 10 varied exercises in the "exercises" array combining at least 4 distinct enabled exercise types from the catalog above (maximum 3 exercises of any single type). Mix classic and interactive formats where appropriate for the topic and CEFR level, progressing naturally from easier to more challenging.';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('template_mixed_extended');
    }
}
