<?php

declare(strict_types=1);

namespace App\Services\Lessons\Templates;

use App\Services\Lessons\LessonTemplateInterface;

final class ClassicTemplate implements LessonTemplateInterface
{
    public function key(): string
    {
        return 'classic';
    }

    public function label(): string
    {
        return 'Clásica (10 ejercicios · 5 tipos × 2)';
    }

    public function description(): string
    {
        return 'Estructura clásica de 10 ejercicios repartidos entre los 5 tipos base (opción múltiple, completar espacios, armar oración, flashcard y escucha/habla).';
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
            'multiple_choice' => [0, 10],
            'fill_blanks' => [0, 10],
            'sentence_builder' => [0, 10],
            'flashcard' => [0, 10],
            'listening_speaking' => [0, 10],
        ];
    }

    public function minDistinctTypes(): int
    {
        return 1;
    }

    public function promptGuidance(): string
    {
        return 'Include EXACTLY 10 varied exercises in the "exercises" array covering all 5 types listed above (2 of each type: multiple_choice, fill_blanks, sentence_builder, flashcard, listening_speaking), progressing from easier to more challenging.';
    }

    public function isEnabled(): bool
    {
        return true;
    }
}
