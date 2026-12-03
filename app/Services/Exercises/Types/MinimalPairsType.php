<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Core\Feature;
use App\Services\Exercises\ExerciseTypeInterface;

final class MinimalPairsType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'minimal_pairs';
    }

    public function label(): string
    {
        return 'Pares mínimos';
    }

    public function skill(): string
    {
        return 'listening';
    }

    public function validate(array $exercise, int $position): array
    {
        $pair = $exercise['pair'] ?? null;
        $target = $exercise['target'] ?? null;

        if (
            !is_array($pair)
            || count($pair) !== 2
            || !array_key_exists(0, $pair)
            || !array_key_exists(1, $pair)
            || !is_string($pair[0])
            || trim($pair[0]) === ''
            || !is_string($pair[1])
            || trim($pair[1]) === ''
        ) {
            return [
                'ok' => false,
                'error' => 'Ejercicio minimal_pairs #' . $position . ' requiere "pair" con exactamente 2 palabras no vacías.',
            ];
        }

        if (!is_int($target) || ($target !== 0 && $target !== 1)) {
            return [
                'ok' => false,
                'error' => 'Ejercicio minimal_pairs #' . $position . ' requiere "target" entero (0 o 1).',
            ];
        }

        if (array_key_exists('tip', $exercise) && $exercise['tip'] !== null && !is_string($exercise['tip'])) {
            return [
                'ok' => false,
                'error' => 'Ejercicio minimal_pairs #' . $position . ' tiene un campo "tip" inválido.',
            ];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "minimal_pairs", "pair": ["ship", "sheep"], "target": 1, "tip": "Breve explicación en español de la diferencia de sonido"}';
    }

    public function promptRules(): string
    {
        return 'Provide "pair" as an array of exactly 2 confusable English words differing in one phoneme, "target" as 0 or 1, and an optional "tip" in Spanish explaining the pronunciation contrast for Spanish speakers.';
    }

    public function sample(): array
    {
        return [
            'type' => 'minimal_pairs',
            'pair' => ['ship', 'sheep'],
            'target' => 1,
            'tip' => 'En "ship" la vocal /ɪ/ es corta y relajada; en "sheep" la vocal /iː/ es más larga y tensa (como una "i" estirada).',
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/minimalPairs.js';
    }

    public function cssAsset(): ?string
    {
        return 'css/exercises/minimal_pairs.css';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('type_minimal_pairs');
    }
}
