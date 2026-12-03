<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Services\Exercises\ExerciseTypeInterface;

final class MultipleChoiceType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'multiple_choice';
    }

    public function label(): string
    {
        return 'Opción múltiple';
    }

    public function skill(): string
    {
        return 'grammar';
    }

    public function validate(array $exercise, int $position): array
    {
        $options = $exercise['options'] ?? null;
        $answer = $exercise['answer'] ?? null;
        if (
            empty($exercise['prompt'])
            || !is_array($options)
            || count($options) < 2
            || !is_int($answer)
            || !array_key_exists($answer, $options)
            || empty($exercise['explanation'])
        ) {
            return ['ok' => false, 'error' => 'Ejercicio multiple_choice #' . $position . ' incompleto.'];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "multiple_choice", "prompt": "...", "options": ["...", "...", "..."], "answer": 0, "explanation": "Spanish explanation of WHY it is correct"}';
    }

    public function promptRules(): string
    {
        return 'Provide 3-4 options, a 0-based integer "answer" index, and a clear Spanish "explanation".';
    }

    public function sample(): array
    {
        return [
            'type' => 'multiple_choice',
            'prompt' => 'Elige la petición más cortés: ___ you pass me the salt?',
            'options' => ['Could', 'Must', "Shouldn't"],
            'answer' => 0,
            'explanation' => 'Could se usa para hacer peticiones amables en inglés.',
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/multipleChoice.js';
    }

    public function cssAsset(): ?string
    {
        return null;
    }

    public function isEnabled(): bool
    {
        return true;
    }
}
