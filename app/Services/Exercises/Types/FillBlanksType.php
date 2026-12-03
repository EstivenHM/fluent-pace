<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Services\Exercises\ExerciseTypeInterface;

final class FillBlanksType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'fill_blanks';
    }

    public function label(): string
    {
        return 'Completar espacios';
    }

    public function skill(): string
    {
        return 'grammar';
    }

    public function validate(array $exercise, int $position): array
    {
        if (
            empty($exercise['sentence'])
            || !is_array($exercise['accepted_answers'] ?? null)
            || $exercise['accepted_answers'] === []
        ) {
            return ['ok' => false, 'error' => 'Ejercicio fill_blanks #' . $position . ' incompleto.'];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "fill_blanks", "sentence": "Sentence with ___ blank.", "accepted_answers": ["word"], "hint": "short Spanish hint"}';
    }

    public function promptRules(): string
    {
        return 'Include "___" in "sentence", at least one valid string in "accepted_answers", and a short Spanish "hint".';
    }

    public function sample(): array
    {
        return [
            'type' => 'fill_blanks',
            'sentence' => 'She ___ speak three languages fluently.',
            'accepted_answers' => ['can'],
            'hint' => 'habilidad en presente',
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/fillBlanks.js';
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
