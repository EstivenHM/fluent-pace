<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Core\Feature;
use App\Services\Exercises\ExerciseTypeInterface;

final class ListenChooseType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'listen_choose';
    }

    public function label(): string
    {
        return 'Escuchar y elegir';
    }

    public function skill(): string
    {
        return 'listening';
    }

    public function validate(array $exercise, int $position): array
    {
        $phrase = $exercise['phrase'] ?? null;
        $options = $exercise['options'] ?? null;
        $answer = $exercise['answer'] ?? null;

        if (!is_string($phrase) || trim($phrase) === '') {
            return ['ok' => false, 'error' => 'Ejercicio listen_choose #' . $position . ' requiere una frase (phrase) no vacía.'];
        }

        if (!is_array($options) || count($options) < 2) {
            return ['ok' => false, 'error' => 'Ejercicio listen_choose #' . $position . ' requiere al menos 2 opciones.'];
        }

        foreach ($options as $option) {
            if (!is_string($option) || trim($option) === '') {
                return ['ok' => false, 'error' => 'Ejercicio listen_choose #' . $position . ' contiene una opción vacía o inválida.'];
            }
        }

        if (!is_int($answer) || !array_key_exists($answer, $options)) {
            return ['ok' => false, 'error' => 'Ejercicio listen_choose #' . $position . ' requiere un índice entero válido en answer.'];
        }

        if (array_key_exists('explanation', $exercise) && $exercise['explanation'] !== null && !is_string($exercise['explanation'])) {
            return ['ok' => false, 'error' => 'Ejercicio listen_choose #' . $position . ' tiene una explicación inválida.'];
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "listen_choose", "phrase": "English phrase to listen to", "options": ["Correct option", "Distractor 1", "Distractor 2"], "answer": 0, "explanation": "Optional Spanish explanation of WHY it is correct"}';
    }

    public function promptRules(): string
    {
        return 'Provide a natural English "phrase" to be spoken via TTS, 3-4 plausible "options" (Spanish meanings or comprehension choices), a 0-based integer "answer" index, and an optional concise Spanish "explanation".';
    }

    public function sample(): array
    {
        return [
            'type' => 'listen_choose',
            'phrase' => 'Could you tell me where the train station is?',
            'options' => [
                '¿Podrías decirme dónde está la estación de tren?',
                '¿A qué hora sale el último tren?',
                '¿Cuánto cuesta el boleto de tren?',
            ],
            'answer' => 0,
            'explanation' => '"Where the train station is" pregunta por la ubicación de la estación de tren.',
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/listenChoose.js';
    }

    public function cssAsset(): ?string
    {
        return 'css/exercises/listen_choose.css';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('type_listen_choose');
    }
}
