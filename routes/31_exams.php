<?php

declare(strict_types=1);

use App\Controllers\ExamController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/levels/{level}/checkpoint', [ExamController::class, 'showCheckpoint'], [AuthMiddleware::class]);
$router->post('/api/exams/{id}/complete', [ExamController::class, 'complete'], [AuthMiddleware::class]);
