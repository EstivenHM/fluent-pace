<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Core\Feature;
use App\Services\Exercises\ExerciseTypeInterface;

final class ErrorSpottingType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'error_spotting';
    }

    public function label(): string
    {
        return 'Encontrar el error';
    }

    public function skill(): string
    {
        return 'grammar';
    }

    public function validate(array $exercise, int $position): array
    {
        $sentence = isset($exercise['sentence']) && is_string($exercise['sentence'])
            ? trim($exercise['sentence'])
            : '';
        $errorIndex = $exercise['error_index'] ?? null;
        $correction = isset($exercise['correction']) && is_string($exercise['correction'])
            ? trim($exercise['correction'])
            : '';
        $explanation = isset($exercise['explanation']) && is_string($exercise['explanation'])
            ? trim($exercise['explanation'])
            : '';

        if ($sentence === '' || !is_int($errorIndex) || $correction === '' || $explanation === '') {
            return ['ok' => false, 'error' => 'Ejercicio error_spotting #' . $position . ' incompleto.'];
        }

        $tokens = preg_split('/\s+/u', $sentence, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($tokens) || $errorIndex < 0 || $errorIndex >= count($tokens)) {
            return ['ok' => false, 'error' => 'Ejercicio error_spotting #' . $position . ': error_index fuera de rango.'];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "error_spotting", "sentence": "She don\'t like coffee.", "error_index": 1, "correction": "doesn\'t", "explanation": "Spanish explanation of the grammatical error"}';
    }

    public function promptRules(): string
    {
        return 'Provide an English "sentence" containing exactly one grammatical error, a 0-based integer "error_index" matching the whitespace-split token index of that error, the "correction", and a clear Spanish "explanation".';
    }

    public function sample(): array
    {
        return [
            'type' => 'error_spotting',
            'sentence' => "She don't like coffee in the morning.",
            'error_index' => 1,
            'correction' => "doesn't",
            'explanation' => "Con he/she/it en presente simple negativo se usa doesn't en lugar de don't.",
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/errorSpotting.js';
    }

    public function cssAsset(): ?string
    {
        return 'css/exercises/error_spotting.css';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('type_error_spotting');
    }
}
