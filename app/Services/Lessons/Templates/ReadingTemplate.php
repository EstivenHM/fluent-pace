<?php

declare(strict_types=1);

namespace App\Services\Lessons\Templates;

use App\Core\Feature;
use App\Services\Lessons\LessonTemplateInterface;

final class ReadingTemplate implements LessonTemplateInterface
{
    public function key(): string
    {
        return 'reading';
    }

    public function label(): string
    {
        return 'Lectura y comprensión (10 ejercicios)';
    }

    public function description(): string
    {
        return 'Enfoque de lectura con pasajes de comprensión lectora combinados con ejercicios variados de vocabulario y gramática.';
    }

    public function allowedKinds(): array
    {
        return ['lesson', 'story'];
    }

    public function exerciseCount(): int
    {
        return 10;
    }

    public function typeMix(): array
    {
        return [
            'reading_comprehension' => [1, 3],
            'multiple_choice' => [0, 4],
            'fill_blanks' => [0, 4],
            'matching_pairs' => [0, 3],
            'flashcard' => [0, 4],
            'dialogue_order' => [0, 3],
            'error_spotting' => [0, 3],
            'sentence_transform' => [0, 3],
        ];
    }

    public function minDistinctTypes(): int
    {
        return 3;
    }

    public function promptGuidance(): string
    {
        return 'Include EXACTLY 10 exercises in the "exercises" array focused on reading and comprehension: include 2 "reading_comprehension" passages plus 8 varied vocabulary and grammar exercises (choosing from multiple_choice, fill_blanks, matching_pairs, flashcard, dialogue_order, error_spotting, and sentence_transform; using at least 3 distinct exercise types), progressing from easier to more challenging.';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('template_reading');
    }
}
