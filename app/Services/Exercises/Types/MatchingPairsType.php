<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Core\Feature;
use App\Services\Exercises\ExerciseTypeInterface;

final class MatchingPairsType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'matching_pairs';
    }

    public function label(): string
    {
        return 'Emparejar parejas';
    }

    public function skill(): string
    {
        return 'vocabulary';
    }

    public function validate(array $exercise, int $position): array
    {
        $pairs = $exercise['pairs'] ?? null;
        if (!is_array($pairs)) {
            return ['ok' => false, 'error' => 'Ejercicio matching_pairs #' . $position . ' debe incluir una lista "pairs".'];
        }

        $count = count($pairs);
        if ($count < 3 || $count > 6) {
            return ['ok' => false, 'error' => 'Ejercicio matching_pairs #' . $position . ' debe tener entre 3 y 6 parejas.'];
        }

        foreach ($pairs as $index => $pair) {
            if (!is_array($pair)) {
                return ['ok' => false, 'error' => 'Ejercicio matching_pairs #' . $position . ' pareja #' . ($index + 1) . ' inválida.'];
            }

            $en = $pair['en'] ?? null;
            $es = $pair['es'] ?? null;
            if (!is_string($en) || trim($en) === '' || !is_string($es) || trim($es) === '') {
                return ['ok' => false, 'error' => 'Ejercicio matching_pairs #' . $position . ' pareja #' . ($index + 1) . ' requiere "en" y "es" no vacíos.'];
            }
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "matching_pairs", "prompt": "Empareja cada palabra con su significado", "pairs": [{"en": "book", "es": "libro"}, {"en": "water", "es": "agua"}, {"en": "house", "es": "casa"}]}';
    }

    public function promptRules(): string
    {
        return 'Provide 3 to 6 vocabulary pairs in "pairs", each with non-empty "en" (English) and "es" (Spanish) strings. Optional Spanish instruction in "prompt".';
    }

    public function sample(): array
    {
        return [
            'type' => 'matching_pairs',
            'prompt' => 'Empareja cada palabra en inglés con su traducción al español.',
            'pairs' => [
                ['en' => 'schedule', 'es' => 'horario'],
                ['en' => 'meeting', 'es' => 'reunión'],
                ['en' => 'deadline', 'es' => 'fecha límite'],
                ['en' => 'colleague', 'es' => 'colega'],
            ],
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/matchingPairs.js';
    }

    public function cssAsset(): ?string
    {
        return 'css/exercises/matching_pairs.css';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('type_matching_pairs');
    }
}
