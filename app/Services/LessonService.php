<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\LessonRepository;

final class LessonService
{
    public const ALLOWED_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    public const REQUIRED_EXERCISES_COUNT = 10;

    public const DASHBOARD_PREVIEW_LIMIT = 3;

    public const LEVEL_LESSONS_PER_PAGE = 20;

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
                'has_more' => false,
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

            if (count($levels[$level]['lessons']) < self::DASHBOARD_PREVIEW_LIMIT) {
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
            }

            $levels[$level]['total']++;
            $totalLessons++;

            if ($isCompleted) {
                $levels[$level]['completed']++;
                $completedLessons++;
            }
        }

        foreach ($levels as $code => $group) {
            $totalInLevel = $group['total'];
            $levels[$code]['percent'] = $totalInLevel > 0
                ? (int) round(($group['completed'] / $totalInLevel) * 100)
                : 0;
            $levels[$code]['has_more'] = $totalInLevel > self::DASHBOARD_PREVIEW_LIMIT;
        }

        return [
            'levels' => $levels,
            'total_lessons' => $totalLessons,
            'completed_lessons' => $completedLessons,
        ];
    }

    /**
     * @return ?array<string, mixed>
     */
    public function getLevelCatalog(
        int $userId,
        string $cefrLevel,
        int $page = 1,
        int $perPage = self::LEVEL_LESSONS_PER_PAGE
    ): ?array {
        $level = strtoupper(trim($cefrLevel));
        if (!in_array($level, self::ALLOWED_LEVELS, true)) {
            return null;
        }

        $safePerPage = max(1, $perPage);
        $stats = $this->lessons->getLevelProgressStats($userId, $level);
        $total = $stats['total'];
        $completed = $stats['completed'];
        $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        $totalPages = max(1, (int) ceil($total / $safePerPage));
        $currentPage = max(1, min($totalPages, $page));
        $offset = ($currentPage - 1) * $safePerPage;

        $rows = $total > 0
            ? $this->lessons->findPublishedByLevelPaginated($userId, $level, $safePerPage, $offset)
            : [];

        $lessons = [];
        foreach ($rows as $row) {
            $lessons[] = [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'cefr_level' => $level,
                'title' => (string) $row['title'],
                'summary' => (string) $row['summary'],
                'sort_order' => (int) $row['sort_order'],
                'best_score' => (int) ($row['best_score'] ?? 0),
                'attempts_count' => (int) ($row['attempts_count'] ?? 0),
                'is_completed' => (int) ($row['is_completed'] ?? 0) === 1,
            ];
        }

        return [
            'code' => $level,
            'name' => self::LEVEL_META[$level]['name'],
            'description' => self::LEVEL_META[$level]['description'],
            'lessons' => $lessons,
            'total' => $total,
            'completed' => $completed,
            'percent' => $percent,
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'per_page' => $safePerPage,
            'start_item' => $total > 0 ? ($offset + 1) : 0,
            'end_item' => $total > 0 ? min($total, $offset + count($lessons)) : 0,
            'all_levels' => self::LEVEL_META,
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
            return ['ok' => false, 'error' => 'El JSON debe incluir ejercicios en "exercises".'];
        }

        if (count($exercises) !== self::REQUIRED_EXERCISES_COUNT) {
            return [
                'ok' => false,
                'error' => 'Las nuevas lecciones deben incluir exactamente ' . self::REQUIRED_EXERCISES_COUNT . ' ejercicios (se recibieron ' . count($exercises) . ').',
            ];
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

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAdminLessons(?string $levelFilter = null): array
    {
        $cleanLevel = $levelFilter !== null ? strtoupper(trim($levelFilter)) : null;
        $validLevel = ($cleanLevel !== null && in_array($cleanLevel, self::ALLOWED_LEVELS, true))
            ? $cleanLevel
            : null;

        return $this->lessons->findAllForAdmin($validLevel);
    }

    /**
     * @return array<string, array{next_order: int, count: int, existing_titles: array<int, string>, existing_slugs: array<int, string>}>
     */
    public function getLevelPlanningContext(): array
    {
        $context = [];
        foreach (self::ALLOWED_LEVELS as $level) {
            $context[$level] = [
                'next_order' => 1,
                'count' => 0,
                'existing_titles' => [],
                'existing_slugs' => [],
            ];
        }

        $rows = $this->lessons->findAllForAdmin(null);
        foreach ($rows as $row) {
            $level = (string) ($row['cefr_level'] ?? 'A1');
            if (!isset($context[$level])) {
                continue;
            }

            $context[$level]['count']++;
            $context[$level]['existing_titles'][] = (string) ($row['title'] ?? '');
            $context[$level]['existing_slugs'][] = (string) ($row['slug'] ?? '');
            $order = (int) ($row['sort_order'] ?? 0);
            if ($order >= $context[$level]['next_order']) {
                $context[$level]['next_order'] = $order + 1;
            }
        }

        return $context;
    }

    /**
     * @param array<string, mixed> $meta
     * @return array{ok: bool, slug?: string, error?: string}
     */
    public function importLesson(
        array $meta,
        string $rawContentJson,
        int $adminUserId,
        ?string $cacheTopic = null
    ): array {
        $level = strtoupper(trim((string) ($meta['cefr_level'] ?? 'A1')));
        if (!in_array($level, self::ALLOWED_LEVELS, true)) {
            return ['ok' => false, 'error' => 'Nivel CEFR inválido.'];
        }

        $title = trim((string) ($meta['title'] ?? ''));
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            return ['ok' => false, 'error' => 'El título debe tener entre 3 y 150 caracteres.'];
        }

        $summary = trim((string) ($meta['summary'] ?? ''));
        if (mb_strlen($summary) < 5 || mb_strlen($summary) > 255) {
            return ['ok' => false, 'error' => 'El resumen debe tener entre 5 y 255 caracteres.'];
        }

        $slugInput = trim((string) ($meta['slug'] ?? ''));
        $slug = $this->slugify($slugInput !== '' ? $slugInput : ($level . '-' . $title));
        if ($slug === '') {
            return ['ok' => false, 'error' => 'No se pudo generar un slug válido.'];
        }

        $sortOrder = max(1, min(999, (int) ($meta['sort_order'] ?? 1)));
        $isPublished = !empty($meta['is_published']);

        $decoded = json_decode($rawContentJson, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'error' => 'El contenido JSON tiene errores de sintaxis.'];
        }

        // Accept either { theory, exercises } or { content: { theory, exercises } }
        $content = isset($decoded['content']) && is_array($decoded['content'])
            ? $decoded['content']
            : $decoded;

        $validation = $this->validateLessonContent($content);
        if (!$validation['ok']) {
            return $validation;
        }

        $encodedContent = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (!is_string($encodedContent)) {
            return ['ok' => false, 'error' => 'No se pudo serializar el contenido JSON.'];
        }

        $this->lessons->upsertFromImport(
            $slug,
            $level,
            $title,
            $summary,
            $sortOrder,
            $encodedContent,
            $isPublished,
            $adminUserId > 0 ? $adminUserId : null
        );

        $cleanTopic = $cacheTopic !== null ? trim($cacheTopic) : '';
        if ($cleanTopic !== '') {
            $cachePayload = json_encode([
                'title' => $title,
                'summary' => $summary,
                'slug' => $slug,
                'content' => $content,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if (is_string($cachePayload)) {
                $hash = $this->buildAiPromptHash($level, $cleanTopic);
                $this->lessons->saveAiCache($hash, $level, mb_substr($cleanTopic, 0, 150), $cachePayload);
            }
        }

        return ['ok' => true, 'slug' => $slug];
    }

    /**
     * @return array{ok: bool, cached: bool, data?: array<string, mixed>, error?: string}
     */
    public function checkAiCache(string $cefrLevel, string $topic): array
    {
        $level = strtoupper(trim($cefrLevel));
        $cleanTopic = trim($topic);

        if (!in_array($level, self::ALLOWED_LEVELS, true) || $cleanTopic === '') {
            return ['ok' => false, 'cached' => false, 'error' => 'Nivel o tema inválido.'];
        }

        $hash = $this->buildAiPromptHash($level, $cleanTopic);
        $cached = $this->lessons->findAiCacheByHash($hash);
        if ($cached === null) {
            return ['ok' => true, 'cached' => false];
        }

        $decoded = json_decode((string) $cached['generated_json'], true);
        if (!is_array($decoded)) {
            return ['ok' => true, 'cached' => false];
        }

        $cachedContent = isset($decoded['content']) && is_array($decoded['content'])
            ? $decoded['content']
            : $decoded;
        $cachedExercises = is_array($cachedContent['exercises'] ?? null) ? $cachedContent['exercises'] : [];
        if (count($cachedExercises) !== self::REQUIRED_EXERCISES_COUNT) {
            return ['ok' => true, 'cached' => false];
        }

        return [
            'ok' => true,
            'cached' => true,
            'data' => $decoded,
        ];
    }

    public function togglePublish(int $lessonId): bool
    {
        return $lessonId > 0 && $this->lessons->togglePublished($lessonId);
    }

    public function deleteLesson(int $lessonId): bool
    {
        return $lessonId > 0 && $this->lessons->deleteById($lessonId);
    }

    private function buildAiPromptHash(string $level, string $topic): string
    {
        $normalized = preg_replace('/\s+/', ' ', strtolower(trim($topic))) ?? strtolower(trim($topic));

        return hash('sha256', $level . '|' . $normalized);
    }

    private function slugify(string $text): string
    {
        $lower = strtolower(trim($text));
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $lower);
        $base = is_string($ascii) && $ascii !== '' ? $ascii : $lower;
        $slug = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';

        return mb_substr(trim($slug, '-'), 0, 120);
    }
}
