<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Core\Feature;
use App\Services\Exercises\ExerciseTypeInterface;

final class DialogueOrderType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'dialogue_order';
    }

    public function label(): string
    {
        return 'Ordenar diálogo';
    }

    public function skill(): string
    {
        return 'reading';
    }

    public function validate(array $exercise, int $position): array
    {
        $lines = $exercise['lines'] ?? null;

        if (!is_array($lines) || count($lines) < 3 || count($lines) > 6) {
            return [
                'ok' => false,
                'error' => 'Ejercicio dialogue_order #' . $position . ' debe incluir entre 3 y 6 líneas en "lines".',
            ];
        }

        foreach ($lines as $line) {
            if (
                !is_array($line)
                || !is_string($line['speaker'] ?? null)
                || trim($line['speaker']) === ''
                || !is_string($line['text'] ?? null)
                || trim($line['text']) === ''
            ) {
                return [
                    'ok' => false,
                    'error' => 'Ejercicio dialogue_order #' . $position . ' contiene una línea incompleta (requiere "speaker" y "text").',
                ];
            }
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "dialogue_order", "lines": [{"speaker": "A", "text": "Hello! How can I help you?"}, {"speaker": "B", "text": "Hi, I would like a coffee, please."}, {"speaker": "A", "text": "Sure, anything else?"}]}';
    }

    public function promptRules(): string
    {
        return 'Provide "lines" as an ordered array of 3 to 6 dialogue turns, each with non-empty "speaker" and English "text" strings.';
    }

    public function sample(): array
    {
        return [
            'type' => 'dialogue_order',
            'lines' => [
                ['speaker' => 'Waiter', 'text' => 'Good morning! Are you ready to order?'],
                ['speaker' => 'Customer', 'text' => 'Yes, I would like a coffee and a croissant, please.'],
                ['speaker' => 'Waiter', 'text' => 'Would you like milk or sugar with your coffee?'],
                ['speaker' => 'Customer', 'text' => 'Just a little milk, thank you.'],
            ],
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/dialogueOrder.js';
    }

    public function cssAsset(): ?string
    {
        return 'css/exercises/dialogue_order.css';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('type_dialogue_order');
    }
}
