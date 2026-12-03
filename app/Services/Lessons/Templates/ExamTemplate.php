<?php

declare(strict_types=1);

namespace App\Services\Lessons\Templates;

use App\Core\Feature;
use App\Services\Lessons\LessonTemplateInterface;

final class ExamTemplate implements LessonTemplateInterface
{
    public function key(): string
    {
        return 'exam';
    }

    public function label(): string
    {
        return 'Examen (20 ejercicios · bloque o nivel)';
    }

    public function description(): string
    {
        return 'Evaluación integral de 20 ejercicios graduados que cubren gramática, vocabulario, lectura y comprensión auditiva para exámenes de bloque o pruebas de nivel.';
    }

    public function allowedKinds(): array
    {
        return ['checkpoint', 'placement'];
    }

    public function exerciseCount(): int
    {
        return 20;
    }

    public function typeMix(): array
    {
        return [
            '*' => [0, 8],
        ];
    }

    public function minDistinctTypes(): int
    {
        return 3;
    }

    public function promptGuidance(): string
    {
        return 'Create EXACTLY 20 graded exam exercises in the "exercises" array covering grammar, vocabulary, reading, and listening. Use at least 3 distinct enabled exercise types from the catalog above (maximum 8 exercises of any single type). Progress gradually from foundational to challenging items, with clear, unambiguous answers suitable for a formal checkpoint or placement exam.';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('checkpoint_exam') || Feature::enabled('placement_test');
    }
}
