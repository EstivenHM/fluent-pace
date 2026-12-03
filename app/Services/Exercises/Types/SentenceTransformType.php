<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Core\Feature;
use App\Services\Exercises\ExerciseTypeInterface;

final class SentenceTransformType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'sentence_transform';
    }

    public function label(): string
    {
        return 'Transformar oración';
    }

    public function skill(): string
    {
        return 'grammar';
    }

    public function validate(array $exercise, int $position): array
    {
        if (!isset($exercise['source']) || !is_string($exercise['source']) || trim($exercise['source']) === '') {
            return ['ok' => false, 'error' => 'Ejercicio sentence_transform #' . $position . ' requiere "source" no vacío.'];
        }

        if (!isset($exercise['instruction']) || !is_string($exercise['instruction']) || trim($exercise['instruction']) === '') {
            return ['ok' => false, 'error' => 'Ejercicio sentence_transform #' . $position . ' requiere "instruction" no vacío.'];
        }

        $accepted = $exercise['accepted_answers'] ?? null;
        if (!is_array($accepted) || $accepted === []) {
            return ['ok' => false, 'error' => 'Ejercicio sentence_transform #' . $position . ' requiere "accepted_answers" con al menos una respuesta.'];
        }

        foreach ($accepted as $answer) {
            if (!is_string($answer) || trim($answer) === '') {
                return ['ok' => false, 'error' => 'Ejercicio sentence_transform #' . $position . ' contiene una respuesta inválida en "accepted_answers".'];
            }
        }

        if (array_key_exists('hint', $exercise) && $exercise['hint'] !== null && !is_string($exercise['hint'])) {
            return ['ok' => false, 'error' => 'Ejercicio sentence_transform #' . $position . ' tiene un "hint" inválido.'];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "sentence_transform", "source": "She works at a hospital.", "instruction": "Reescribe la oración en forma negativa.", "accepted_answers": ["She doesn\'t work at a hospital.", "She does not work at a hospital."], "hint": "usa doesn\'t + verbo en forma base"}';
    }

    public function promptRules(): string
    {
        return 'Provide an English "source" sentence, a clear Spanish "instruction" (e.g. negative, question, past tense, passive), at least one valid string in "accepted_answers" (include contracted and full forms when applicable), and an optional short Spanish "hint".';
    }

    public function sample(): array
    {
        return [
            'type' => 'sentence_transform',
            'source' => 'She works at a hospital.',
            'instruction' => 'Reescribe la oración en forma negativa.',
            'accepted_answers' => [
                "She doesn't work at a hospital.",
                'She does not work at a hospital.',
            ],
            'hint' => "usa doesn't + verbo en forma base",
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/sentenceTransform.js';
    }

    public function cssAsset(): ?string
    {
        return 'css/exercises/sentence_transform.css';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('type_sentence_transform');
    }
}
