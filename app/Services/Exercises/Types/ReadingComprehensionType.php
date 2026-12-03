<?php

declare(strict_types=1);

namespace App\Services\Exercises\Types;

use App\Core\Feature;
use App\Services\Exercises\ExerciseTypeInterface;

final class ReadingComprehensionType implements ExerciseTypeInterface
{
    public function key(): string
    {
        return 'reading_comprehension';
    }

    public function label(): string
    {
        return 'Lectura con preguntas';
    }

    public function skill(): string
    {
        return 'reading';
    }

    public function validate(array $exercise, int $position): array
    {
        $passage = $exercise['passage'] ?? null;
        if (!is_string($passage) || trim($passage) === '') {
            return ['ok' => false, 'error' => 'Ejercicio reading_comprehension #' . $position . ' requiere un texto "passage" no vacío.'];
        }

        $questions = $exercise['questions'] ?? null;
        if (!is_array($questions) || count($questions) < 2 || count($questions) > 4) {
            return ['ok' => false, 'error' => 'Ejercicio reading_comprehension #' . $position . ' requiere entre 2 y 4 preguntas en "questions".'];
        }

        foreach ($questions as $qIndex => $question) {
            $qNum = $qIndex + 1;
            if (!is_array($question)) {
                return ['ok' => false, 'error' => 'Ejercicio reading_comprehension #' . $position . ' pregunta #' . $qNum . ' debe ser un objeto.'];
            }

            $prompt = $question['prompt'] ?? null;
            $options = $question['options'] ?? null;
            $answer = $question['answer'] ?? null;
            $explanation = $question['explanation'] ?? null;

            if (
                !is_string($prompt)
                || trim($prompt) === ''
                || !is_array($options)
                || count($options) < 2
                || !is_int($answer)
                || !array_key_exists($answer, $options)
                || !is_string($explanation)
                || trim($explanation) === ''
            ) {
                return ['ok' => false, 'error' => 'Ejercicio reading_comprehension #' . $position . ' pregunta #' . $qNum . ' incompleta.'];
            }

            foreach ($options as $opt) {
                if (!is_string($opt) || trim($opt) === '') {
                    return ['ok' => false, 'error' => 'Ejercicio reading_comprehension #' . $position . ' pregunta #' . $qNum . ' tiene opciones vacías.'];
                }
            }
        }

        return ['ok' => true, 'error' => null];
    }

    public function promptSchema(): string
    {
        return '{"type": "reading_comprehension", "title": "Optional short title", "passage": "Short English reading passage (50-100 words)...", "questions": [{"prompt": "Comprehension question?", "options": ["Option A", "Option B", "Option C"], "answer": 0, "explanation": "Spanish explanation of WHY it is correct"}]}';
    }

    public function promptRules(): string
    {
        return 'Write a natural English "passage" (50-100 words matching the CEFR level) and 2-4 comprehension items in "questions". Each question needs "prompt", 3-4 "options", a 0-based integer "answer" index, and a clear Spanish "explanation".';
    }

    public function sample(): array
    {
        return [
            'type' => 'reading_comprehension',
            'title' => 'A Busy Morning at the Market',
            'passage' => "Every Saturday morning, Elena walks to the local farmers' market near the main square. She usually arrives at eight o'clock before it gets crowded. First, she buys fresh tomatoes, apples, and warm bread from the same baker she has known for years. After shopping, she sits at a small corner café, drinks a cup of coffee, and reads her book for thirty minutes before heading home.",
            'questions' => [
                [
                    'prompt' => 'Why does Elena arrive at the market at eight o\'clock?',
                    'options' => [
                        'Because the market closes at nine',
                        'To arrive before it becomes crowded',
                        'Because she works at the bakery',
                    ],
                    'answer' => 1,
                    'explanation' => 'El texto indica que llega a las ocho "before it gets crowded" (antes de que se llene de gente).',
                ],
                [
                    'prompt' => 'What does Elena do after she finishes shopping?',
                    'options' => [
                        'She goes straight home to cook',
                        'She meets her friends in the square',
                        'She has coffee and reads at a corner café',
                    ],
                    'answer' => 2,
                    'explanation' => 'Después de comprar ("After shopping"), se sienta en un café de la esquina a tomar café y leer su libro.',
                ],
                [
                    'prompt' => 'How long does Elena stay at the café?',
                    'options' => [
                        'Thirty minutes',
                        'One hour',
                        'Two hours',
                    ],
                    'answer' => 0,
                    'explanation' => 'El pasaje menciona explícitamente "reads her book for thirty minutes" (lee su libro durante treinta minutos).',
                ],
            ],
        ];
    }

    public function jsAsset(): string
    {
        return 'js/engine/readingComprehension.js';
    }

    public function cssAsset(): ?string
    {
        return 'css/exercises/reading_comprehension.css';
    }

    public function isEnabled(): bool
    {
        return Feature::enabled('type_reading_comprehension');
    }
}
