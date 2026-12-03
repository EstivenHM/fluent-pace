<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Services\Exercises\ExerciseTypeInterface;

final class FlashcardType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'flashcard';
    }

    public function label(): string
    {
        return 'Tarjeta de vocabulario';
    }

    public function skill(): string
    {
        return 'vocabulary';
    }

    public function validate(array $exercise, int $position): array
    {
        if (empty($exercise['word']) || empty($exercise['meaning'])) {
            return ['ok' => false, 'error' => 'Ejercicio flashcard #' . $position . ' incompleto.'];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "flashcard", "word": "vocabulary_word", "meaning": "Spanish meaning", "example": "English example sentence."}';
    }

    public function promptRules(): string
    {
        return 'Provide an English "word", its Spanish "meaning", and a natural English "example" sentence.';
    }

    public function sample(): array
    {
        return [
            'type' => 'flashcard',
            'word' => 'polite',
            'meaning' => 'Educado/a, cortés',
            'example' => 'Always use polite phrases in customer support.',
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/flashcards.js';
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
