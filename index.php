<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\FlashcardController;
use App\Controllers\HomeController;
use App\Controllers\LessonController;
use App\Controllers\ProfileController;
use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;

define('ROOT_PATH', __DIR__);

require ROOT_PATH . '/app/Core/Autoloader.php';
Autoloader::register(ROOT_PATH . '/app');

$appConfigPath = is_file(ROOT_PATH . '/config/app.php')
    ? ROOT_PATH . '/config/app.php'
    : ROOT_PATH . '/config/app.example.php';

/** @var array<string, mixed> $appConfig */
$appConfig = require $appConfigPath;

date_default_timezone_set((string) ($appConfig['timezone'] ?? 'UTC'));

$dbConfigPath = is_file(ROOT_PATH . '/config/database.php')
    ? ROOT_PATH . '/config/database.php'
    : ROOT_PATH . '/config/database.example.php';

if (is_file($dbConfigPath)) {
    /** @var array<string, mixed> $dbConfig */
    $dbConfig = require $dbConfigPath;
    Database::configure($dbConfig);
}

$sessionConfig = is_array($appConfig['session'] ?? null) ? $appConfig['session'] : [];
Session::start($sessionConfig);

$request = new Request((string) ($appConfig['base_url'] ?? ''));
Response::setBasePath($request->basePath());
View::configure(ROOT_PATH . '/views', $request->basePath());

$router = new Router();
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
$router->get('/lessons/{slug}', [LessonController::class, 'show'], [AuthMiddleware::class]);
$router->post('/api/lessons/{id}/complete', [LessonController::class, 'complete'], [AuthMiddleware::class]);
$router->get('/flashcards', [FlashcardController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/flashcards/sync', [FlashcardController::class, 'sync'], [AuthMiddleware::class]);

$router->dispatch($request);
