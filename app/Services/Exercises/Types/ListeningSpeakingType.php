<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Services\Exercises\ExerciseTypeInterface;

final class ListeningSpeakingType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'listening_speaking';
    }

    public function label(): string
    {
        return 'Escucha y pronunciación';
    }

    public function skill(): string
    {
        return 'speaking';
    }

    public function validate(array $exercise, int $position): array
    {
        if (empty($exercise['phrase'])) {
            return ['ok' => false, 'error' => 'Ejercicio listening_speaking #' . $position . ' requiere "phrase".'];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "listening_speaking", "mode": "both", "phrase": "Natural English phrase.", "translation": "Spanish translation."}';
    }

    public function promptRules(): string
    {
        return 'Use "mode": "both" with a natural English "phrase" and its Spanish "translation".';
    }

    public function sample(): array
    {
        return [
            'type' => 'listening_speaking',
            'mode' => 'both',
            'phrase' => 'Could you speak a little more slowly?',
            'translation' => '¿Podrías hablar un poco más despacio?',
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/speechPractice.js';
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
