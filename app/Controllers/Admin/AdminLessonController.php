<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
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

        $lessons = $this->lessonService->getAdminLessons($activeLevel);

        View::render('admin/lessons_index', [
            'pageTitle' => 'Gestionar Lecciones',
            'lessons' => $lessons,
            'levels' => LessonService::ALLOWED_LEVELS,
            'activeLevel' => $activeLevel,
            'extraJs' => ['js/admin.js'],
        ], 'layouts/admin');
    }

    public function showImport(Request $request): void
    {
        $old = Session::get(self::OLD_IMPORT_KEY, []);
        Session::remove(self::OLD_IMPORT_KEY);

        View::render('admin/lessons_import', [
            'pageTitle' => 'Importar o Generar Lección',
            'levels' => LessonService::ALLOWED_LEVELS,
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

        $result = $this->lessonService->checkAiCache($level, $topic);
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
