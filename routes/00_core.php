<?php

declare(strict_types=1);

use App\Controllers\Admin\AdminDashboardController;
use App\Controllers\Admin\AdminFeedbackController;
use App\Controllers\Admin\AdminLessonController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\FeedbackController;
use App\Controllers\FlashcardController;
use App\Controllers\HomeController;
use App\Controllers\LessonController;
use App\Controllers\ProfileController;
use App\Core\Router;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;

/** @var Router $router */

$router->addGlobalMiddleware(CsrfMiddleware::class);

$router->get('/', [HomeController::class, 'index']);

$router->get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'login'], [GuestMiddleware::class]);
$router->get('/register', [AuthController::class, 'showRegister'], [GuestMiddleware::class]);
$router->post('/register', [AuthController::class, 'register'], [GuestMiddleware::class]);

$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class]);
$router->get('/profile', [ProfileController::class, 'index'], [AuthMiddleware::class]);
$router->post('/profile/update', [ProfileController::class, 'updatePreferences'], [AuthMiddleware::class]);
$router->post('/profile/password', [ProfileController::class, 'updatePassword'], [AuthMiddleware::class]);
$router->post('/profile/delete', [ProfileController::class, 'deleteAccount'], [AuthMiddleware::class]);

$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);
$router->get('/levels/{level}', [DashboardController::class, 'showLevel'], [AuthMiddleware::class]);
$router->get('/lessons/{slug}', [LessonController::class, 'show'], [AuthMiddleware::class]);
$router->post('/api/lessons/{id}/complete', [LessonController::class, 'complete'], [AuthMiddleware::class]);
$router->get('/flashcards', [FlashcardController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/flashcards/sync', [FlashcardController::class, 'sync'], [AuthMiddleware::class]);
$router->get('/feedback', [FeedbackController::class, 'create'], [AuthMiddleware::class]);
$router->post('/feedback', [FeedbackController::class, 'store'], [AuthMiddleware::class]);

$router->get('/admin', [AdminDashboardController::class, 'index'], [AdminMiddleware::class]);
$router->get('/admin/lessons', [AdminLessonController::class, 'index'], [AdminMiddleware::class]);
$router->get('/admin/lessons/import', [AdminLessonController::class, 'showImport'], [AdminMiddleware::class]);
$router->post('/admin/lessons/import', [AdminLessonController::class, 'import'], [AdminMiddleware::class]);
$router->post('/admin/lessons/cache-check', [AdminLessonController::class, 'cacheCheck'], [AdminMiddleware::class]);
$router->post('/admin/lessons/{id}/toggle', [AdminLessonController::class, 'togglePublish'], [AdminMiddleware::class]);
$router->post('/admin/lessons/{id}/delete', [AdminLessonController::class, 'delete'], [AdminMiddleware::class]);
$router->get('/admin/feedback', [AdminFeedbackController::class, 'index'], [AdminMiddleware::class]);
$router->post('/admin/feedback/{id}/status', [AdminFeedbackController::class, 'updateStatus'], [AdminMiddleware::class]);
