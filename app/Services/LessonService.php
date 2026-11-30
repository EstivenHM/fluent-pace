<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\LessonRepository;

final class LessonService
{
    public const ALLOWED_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    public const ALLOWED_EXERCISE_TYPES = [
        'multiple_choice',
        'fill_blanks',
        'sentence_builder',
        'flashcard',
        'listening_speaking',
    ];

    /** @var array<string, array{name: string, description: string}> */
    public const LEVEL_META = [
        'A1' => [
            'name' => 'Principiante',
            'description' => 'Bases esenciales: verbo to be, rutinas diarias y vocabulario cotidiano.',
        ],
        'A2' => [
            'name' => 'Elemental',
            'description' => 'Historias en pasado, comparaciones y situaciones prácticas.',
        ],
        'B1' => [
            'name' => 'Intermedio',
            'description' => 'Experiencias, tiempos perfectos y condicionales reales e hipotéticos.',
        ],
        'B2' => [
            'name' => 'Intermedio Alto',
            'description' => 'Registro formal, voz pasiva y phrasal verbs de entorno profesional.',
        ],
    ];

    private LessonRepository $lessons;

    public function __construct(?LessonRepository $lessons = null)
    {
        $this->lessons = $lessons ?? new LessonRepository();
    }

    /**
     * @return array{levels: array<string, array<string, mixed>>, total_lessons: int, completed_lessons: int}
     */
    public function getDashboardCatalog(int $userId): array
    {
        $rows = $this->lessons->findAllPublishedWithUserProgress($userId);

        $levels = [];
        foreach (self::ALLOWED_LEVELS as $code) {
            $levels[$code] = [
                'code' => $code,
                'name' => self::LEVEL_META[$code]['name'],
                'description' => self::LEVEL_META[$code]['description'],
                'lessons' => [],
                'total' => 0,
                'completed' => 0,
                'percent' => 0,
            ];
        }

        $totalLessons = 0;
        $completedLessons = 0;

        foreach ($rows as $row) {
            $level = (string) ($row['cefr_level'] ?? 'A1');
            if (!isset($levels[$level])) {
                continue;
            }

            $isCompleted = (int) ($row['is_completed'] ?? 0) === 1;
            $attempts = (int) ($row['attempts_count'] ?? 0);

            $levels[$level]['lessons'][] = [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'cefr_level' => $level,
                'title' => (string) $row['title'],
                'summary' => (string) $row['summary'],
                'sort_order' => (int) $row['sort_order'],
                'best_score' => (int) ($row['best_score'] ?? 0),
                'attempts_count' => $attempts,
                'is_completed' => $isCompleted,
            ];

            $levels[$level]['total']++;
            $totalLessons++;

            if ($isCompleted) {
                $levels[$level]['completed']++;
                $completedLessons++;
            }
        }

        foreach ($levels as $code => $group) {
            $levels[$code]['percent'] = $group['total'] > 0
                ? (int) round(($group['completed'] / $group['total']) * 100)
                : 0;
        }

        return [
            'levels' => $levels,
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedLessons,
        ];
    }

    public function getLessonBySlug(string $slug): ?array
    {
        $cleanSlug = trim($slug);
        if ($cleanSlug === '') {
            return null;
        }

        $row = $this->lessons->findPublishedBySlug($cleanSlug);
        if ($row === null) {
            return null;
        }

        $decoded = json_decode((string) $row['content_json'], true);
        if (!is_array($decoded)) {
            return null;
        }

        $rawTheory = is_array($decoded['theory'] ?? null) ? $decoded['theory'] : [];
        $theory = [
            'intro' => (string) ($rawTheory['intro'] ?? ''),
            'key_rules' => is_array($rawTheory['key_rules'] ?? null) ? array_values($rawTheory['key_rules']) : [],
            'examples' => is_array($rawTheory['examples'] ?? null) ? array_values($rawTheory['examples']) : [],
            'vocabulary' => is_array($rawTheory['vocabulary'] ?? null) ? array_values($rawTheory['vocabulary']) : [],
        ];

        $exercises = is_array($decoded['exercises'] ?? null) ? array_values($decoded['exercises']) : [];
        $nextSlug = $this->lessons->findNextLessonSlug(
            (string) $row['cefr_level'],
            (int) $row['sort_order'],
            (int) $row['id']
        );

        return [
            'id' => (int) $row['id'],
            'slug' => (string) $row['slug'],
            'cefr_level' => (string) $row['cefr_level'],
            'title' => (string) $row['title'],
            'summary' => (string) $row['summary'],
            'sort_order' => (int) $row['sort_order'],
            'theory' => $theory,
            'exercises' => $exercises,
            'next_lesson_slug' => $nextSlug,
        ];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function validateLessonContent(array $content): array
    {
        $theory = $content['theory'] ?? null;
        if (!is_array($theory)) {
            return ['ok' => false, 'error' => 'El JSON debe incluir el bloque "theory".'];
        }

        if (!isset($theory['intro']) || !is_string($theory['intro']) || trim($theory['intro']) === '') {
            return ['ok' => false, 'error' => 'El bloque "theory.intro" es obligatorio.'];
        }

        foreach (['key_rules', 'examples', 'vocabulary'] as $listKey) {
            if (!isset($theory[$listKey]) || !is_array($theory[$listKey])) {
                return ['ok' => false, 'error' => 'El bloque "theory.' . $listKey . '" debe ser una lista.'];
            }
        }

        $exercises = $content['exercises'] ?? null;
        if (!is_array($exercises) || $exercises === []) {
            return ['ok' => false, 'error' => 'El JSON debe incluir al menos un ejercicio en "exercises".'];
        }

        foreach ($exercises as $index => $exercise) {
            $position = $index + 1;
            if (!is_array($exercise)) {
                return ['ok' => false, 'error' => 'El ejercicio #' . $position . ' tiene formato inválido.'];
            }

            $type = (string) ($exercise['type'] ?? '');
            if (!in_array($type, self::ALLOWED_EXERCISE_TYPES, true)) {
                return ['ok' => false, 'error' => 'Tipo de ejercicio no válido en #' . $position . ': ' . $type];
            }

            $itemValidation = $this->validateExerciseByType($type, $exercise, $position);
            if (!$itemValidation['ok']) {
                return $itemValidation;
            }
        }

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    private function validateExerciseByType(string $type, array $exercise, int $position): array
    {
        switch ($type) {
            case 'multiple_choice':
                $options = $exercise['options'] ?? null;
                $answer = $exercise['answer'] ?? null;
                if (
                    empty($exercise['prompt'])
                    || !is_array($options)
                    || count($options) < 2
                    || !is_int($answer)
                    || !array_key_exists($answer, $options)
                    || empty($exercise['explanation'])
                ) {
                    return ['ok' => false, 'error' => 'Ejercicio multiple_choice #' . $position . ' incompleto.'];
                }
                return ['ok' => true];

            case 'fill_blanks':
                if (
                    empty($exercise['sentence'])
                    || !is_array($exercise['accepted_answers'] ?? null)
                    || $exercise['accepted_answers'] === []
                ) {
                    return ['ok' => false, 'error' => 'Ejercicio fill_blanks #' . $position . ' incompleto.'];
                }
                return ['ok' => true];

            case 'sentence_builder':
                if (
                    empty($exercise['translation'])
                    || !is_array($exercise['tokens'] ?? null)
                    || count($exercise['tokens']) < 2
                ) {
                    return ['ok' => false, 'error' => 'Ejercicio sentence_builder #' . $position . ' incompleto.'];
                }
                return ['ok' => true];

            case 'flashcard':
                if (empty($exercise['word']) || empty($exercise['meaning'])) {
                    return ['ok' => false, 'error' => 'Ejercicio flashcard #' . $position . ' incompleto.'];
                }
                return ['ok' => true];

            case 'listening_speaking':
                if (empty($exercise['phrase'])) {
                    return ['ok' => false, 'error' => 'Ejercicio listening_speaking #' . $position . ' requiere "phrase".'];
                }
                return ['ok' => true];

            default:
                return ['ok' => false, 'error' => 'Tipo de ejercicio desconocido en #' . $position . '.'];
        }
    }
}
