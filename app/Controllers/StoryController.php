<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Repositories\LessonRepository;
use App\Services\Exercises\ExerciseTypeRegistry;
use App\Services\LessonService;
use App\Services\ProgressService;

final class StoryController
{
    /** @var array<string, string> */
    private const STORY_FEATURE_SCRIPTS = [
        'mistakes_review' => 'js/features/mistakesCollector.js',
        'achievements' => 'js/features/achievementToast.js',
        'exercise_stats' => 'js/features/resultsCollector.js',
        'report_exercise' => 'js/features/reportExercise.js',
        'student_ai' => 'js/ai-client.js',
        'ai_explain_again' => 'js/features/explainAgain.js',
        'pronunciation_score' => 'js/features/pronunciationScore.js',
    ];

    private LessonRepository $lessons;
    private LessonService $lessonService;
    private ProgressService $progressService;
    private ExerciseTypeRegistry $exerciseTypes;

    public function __construct(
        ?LessonRepository $lessons = null,
        ?LessonService $lessonService = null,
        ?ProgressService $progressService = null,
        ?ExerciseTypeRegistry $exerciseTypes = null
    ) {
        $this->lessons = $lessons ?? new LessonRepository();
        $this->lessonService = $lessonService ?? new LessonService($this->lessons);
        $this->progressService = $progressService ?? new ProgressService();
        $this->exerciseTypes = $exerciseTypes ?? ExerciseTypeRegistry::default();
    }

    public function index(Request $request): void
    {
        if (!Feature::enabled('graded_stories')) {
            $this->renderNotFound();
            return;
        }

        $rawLevel = strtoupper(trim((string) $request->query('level', '')));
        $levelFilter = in_array($rawLevel, LessonService::ALLOWED_LEVELS, true) ? $rawLevel : null;

        $rows = $this->lessons->findPublishedByKind('story', $levelFilter);
        $stories = [];

        foreach ($rows as $row) {
            $decoded = json_decode((string) ($row['content_json'] ?? ''), true);
            $exercisesCount = is_array($decoded) && is_array($decoded['exercises'] ?? null)
                ? count($decoded['exercises'])
                : 0;
            $introText = is_array($decoded) && is_array($decoded['theory'] ?? null)
                ? trim((string) ($decoded['theory']['intro'] ?? ''))
                : '';
            $wordCount = $introText !== '' ? str_word_count($introText) : 0;

            $stories[] = [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'cefr_level' => (string) $row['cefr_level'],
                'title' => (string) $row['title'],
                'summary' => (string) $row['summary'],
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'exercises_count' => $exercisesCount,
                'word_count' => $wordCount,
            ];
        }

        View::render('learning/stories', [
            'pageTitle' => $levelFilter !== null
                ? 'Historias graduadas · ' . $levelFilter
                : 'Historias graduadas',
            'stories' => $stories,
            'activeLevel' => $levelFilter,
            'allowedLevels' => LessonService::ALLOWED_LEVELS,
            'levelMeta' => LessonService::LEVEL_META,
        ]);
    }

    public function show(Request $request, string $slug): void
    {
        if (!Feature::enabled('graded_stories')) {
            $this->renderNotFound();
            return;
        }

        $story = $this->lessonService->getLessonBySlug($slug);
        if ($story === null || (string) ($story['lesson_kind'] ?? '') !== 'story') {
            $this->renderNotFound('Historia no encontrada');
            return;
        }

        $userId = (int) Session::userId();
        $progress = $this->progressService->getUserLessonProgress($userId, (int) $story['id']);

        $extraCss = array_values(array_unique(array_merge(
            ['css/exercises.css'],
            $this->exerciseTypes->assetsCss(true)
        )));

        $extraJs = array_values(array_unique(array_merge(
            ['js/engine/hooks.js'],
            $this->exerciseTypes->assetsJs(true),
            $this->getStoryFeatureAssets(),
            ['js/engine/lessonRunner.js']
        )));

        View::render('learning/story', [
            'pageTitle' => $story['cefr_level'] . ' · ' . $story['title'],
            'story' => $story,
            'progress' => $progress,
            'extraCss' => $extraCss,
            'extraJs' => $extraJs,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function getStoryFeatureAssets(): array
    {
        $assetsRoot = defined('ROOT_PATH')
            ? ROOT_PATH . '/assets'
            : dirname(__DIR__, 2) . '/assets';

        $scripts = [];
        foreach (self::STORY_FEATURE_SCRIPTS as $flag => $relativeJs) {
            if (!Feature::enabled($flag)) {
                continue;
            }
            if (is_file($assetsRoot . '/' . $relativeJs)) {
                $scripts[] = $relativeJs;
            }
        }

        return $scripts;
    }

    private function renderNotFound(string $title = 'Página no encontrada'): void
    {
        View::render('errors/404', [
            'pageTitle' => $title,
        ], 'layouts/main', 404);
    }
}
