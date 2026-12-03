<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Exercises\ExerciseTypeRegistry;
use App\Services\Lessons\LessonTemplateRegistry;
use App\Services\LessonService;

final class AdminLessonController
{
    private const OLD_IMPORT_KEY = '_old_lesson_import';

    private LessonService $lessonService;

    public function __construct(?LessonService $lessonService = null)
    {
        $this->lessonService = $lessonService ?? new LessonService();
    }

    public function index(Request $request): void
    {
        $level = $request->query('level');
        $activeLevel = is_string($level) && in_array(strtoupper(trim($level)), LessonService::ALLOWED_LEVELS, true)
            ? strtoupper(trim($level))
            : null;

        $kind = $request->query('kind');
        $activeKind = is_string($kind) && in_array(strtolower(trim($kind)), LessonService::ALLOWED_KINDS, true)
            ? strtolower(trim($kind))
            : null;

        $lessons = $this->lessonService->getAdminLessons($activeLevel, $activeKind);

        View::render('admin/lessons_index', [
            'pageTitle' => 'Gestionar Lecciones',
            'lessons' => $lessons,
            'levels' => LessonService::ALLOWED_LEVELS,
            'activeLevel' => $activeLevel,
            'kinds' => LessonService::KIND_META,
            'activeKind' => $activeKind,
            'extraJs' => ['js/admin.js'],
        ], 'layouts/admin');
    }

    public function showImport(Request $request): void
    {
        $old = Session::get(self::OLD_IMPORT_KEY, []);
        Session::remove(self::OLD_IMPORT_KEY);

        $exerciseRegistry = ExerciseTypeRegistry::default();
        $templateRegistry = LessonTemplateRegistry::default();

        $registryPayload = [
            'types' => $exerciseRegistry->toClientArray(true),
            'templates' => $templateRegistry->toClientArray(true),
            'kinds' => LessonService::KIND_META,
        ];
        $exerciseRegistryJson = json_encode(
            $registryPayload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        View::render('admin/lessons_import', [
            'pageTitle' => 'Importar o Generar Lección',
            'levels' => LessonService::ALLOWED_LEVELS,
            'allowedKinds' => LessonService::KIND_META,
            'templates' => $templateRegistry->enabled(),
            'exerciseRegistryJson' => is_string($exerciseRegistryJson) ? $exerciseRegistryJson : '{}',
            'levelContext' => $this->lessonService->getLevelPlanningContext(),
            'old' => is_array($old) ? $old : [],
            'extraJs' => ['js/admin.js'],
        ], 'layouts/admin');
    }

    public function import(Request $request): void
    {
        $adminId = (int) Session::userId();
        $meta = [
            'cefr_level' => (string) $request->input('cefr_level', 'A1'),
            'lesson_kind' => (string) $request->input('lesson_kind', 'lesson'),
            'title' => (string) $request->input('title', ''),
            'slug' => (string) $request->input('slug', ''),
            'summary' => (string) $request->input('summary', ''),
            'sort_order' => (int) $request->input('sort_order', 1),
            'is_published' => $request->input('is_published') !== null && $request->input('is_published') !== '0',
        ];
        $contentJson = (string) $request->input('content_json', '');
        $cacheTopic = (string) $request->input('cache_topic', '');

        $result = $this->lessonService->importLesson($meta, $contentJson, $adminId, $cacheTopic);

        if ($request->wantsJson()) {
            Response::json($result, $result['ok'] ? 200 : 422);
            return;
        }

        if (!$result['ok']) {
            Session::set(self::OLD_IMPORT_KEY, array_merge($meta, [
                'content_json' => $contentJson,
                'cache_topic' => $cacheTopic,
            ]));
            Session::flash('error', (string) ($result['error'] ?? 'No se pudo importar la lección.'));
            Response::redirect('/admin/lessons/import');
            return;
        }

        Session::flash('success', 'Lección guardada correctamente (' . ($result['slug'] ?? '') . ').');
        Response::redirect('/admin/lessons');
    }

    public function cacheCheck(Request $request): void
    {
        $level = (string) $request->input('cefr_level', 'A1');
        $topic = (string) $request->input('topic', '');
        $template = (string) $request->input('template', 'classic');
        $kind = (string) $request->input('lesson_kind', 'lesson');

        $result = $this->lessonService->checkAiCache($level, $topic, $template, $kind);
        Response::json($result, $result['ok'] ? 200 : 422);
    }

    public function togglePublish(Request $request, string $id): void
    {
        $lessonId = ctype_digit($id) ? (int) $id : 0;
        if ($this->lessonService->togglePublish($lessonId)) {
            Session::flash('success', 'Visibilidad de la lección actualizada.');
        } else {
            Session::flash('error', 'No se encontró la lección.');
        }

        Response::redirect('/admin/lessons');
    }

    public function delete(Request $request, string $id): void
    {
        $lessonId = ctype_digit($id) ? (int) $id : 0;
        if ($this->lessonService->deleteLesson($lessonId)) {
            Session::flash('info', 'Lección eliminada permanentemente.');
        } else {
            Session::flash('error', 'No se encontró la lección.');
        }

        Response::redirect('/admin/lessons');
    }
}
