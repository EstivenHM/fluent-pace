<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Core\Feature;
use App\Services\Exercises\ExerciseTypeInterface;

final class DictationType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'dictation';
    }

    public function label(): string
    {
        return 'Dictado';
    }

    public function skill(): string
    {
        return 'listening';
    }

    public function validate(array $exercise, int $position): array
    {
        if (!isset($exercise['phrase']) || !is_string($exercise['phrase']) || trim($exercise['phrase']) === '') {
            return ['ok' => false, 'error' => 'Ejercicio dictation #' . $position . ' requiere "phrase" no vacío.'];
        }

        if (array_key_exists('translation', $exercise) && $exercise['translation'] !== null && !is_string($exercise['translation'])) {
            return ['ok' => false, 'error' => 'Ejercicio dictation #' . $position . ' tiene "translation" inválido (debe ser texto).'];
        }

        if (array_key_exists('accepted_variants', $exercise) && $exercise['accepted_variants'] !== null) {
            if (!is_array($exercise['accepted_variants'])) {
                return ['ok' => false, 'error' => 'Ejercicio dictation #' . $position . ' tiene "accepted_variants" inválido (debe ser un arreglo).'];
            }

            foreach ($exercise['accepted_variants'] as $variant) {
                if (!is_string($variant) || trim($variant) === '') {
                    return ['ok' => false, 'error' => 'Ejercicio dictation #' . $position . ' contiene una variante inválida en "accepted_variants".'];
                }
            }
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "dictation", "phrase": "Natural English sentence to transcribe.", "translation": "Traducción opcional al español.", "accepted_variants": ["Alternative valid transcription."]}';
    }

    public function promptRules(): string
    {
        return 'Provide a natural spoken English "phrase" (6-14 words), an optional Spanish "translation", and optional "accepted_variants" array of alternative valid transcriptions.';
    }

    public function sample(): array
    {
        return [
            'type' => 'dictation',
            'phrase' => "I don't think we'll arrive before noon.",
            'translation' => 'No creo que lleguemos antes del mediodía.',
            'accepted_variants' => [
                'I do not think we will arrive before noon.',
            ],
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/dictation.js';
    }

    public function cssAsset(): ?string
    {
        return 'css/exercises/dictation.css';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('type_dictation');
    }
}
