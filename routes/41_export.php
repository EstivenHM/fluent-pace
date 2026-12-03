<?php

declare(strict_types=1);

use App\Controllers\ExportController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/flashcards/export.csv', [ExportController::class, 'exportCsv'], [AuthMiddleware::class]);
$router->get('/flashcards/export.txt', [ExportController::class, 'exportAnki'], [AuthMiddleware::class]);
