<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Services\Exercises\ExerciseTypeInterface;

final class SentenceBuilderType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'sentence_builder';
    }

    public function label(): string
    {
        return 'Ordenar oración';
    }

    public function skill(): string
    {
        return 'writing';
    }

    public function validate(array $exercise, int $position): array
    {
        if (
            empty($exercise['translation'])
            || !is_array($exercise['tokens'] ?? null)
            || count($exercise['tokens']) < 2
        ) {
            return ['ok' => false, 'error' => 'Ejercicio sentence_builder #' . $position . ' incompleto.'];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "sentence_builder", "translation": "Spanish translation", "tokens": ["Word1", "word2", "word3."]}';
    }

    public function promptRules(): string
    {
        return 'Provide the Spanish "translation" and the ordered English words in "tokens" (at least 2 tokens).';
    }

    public function sample(): array
    {
        return [
            'type' => 'sentence_builder',
            'translation' => '¿Puedo usar tu bolígrafo?',
            'tokens' => ['Can', 'I', 'use', 'your', 'pen?'],
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/sentenceBuilder.js';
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
