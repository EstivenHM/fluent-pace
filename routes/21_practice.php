<?php

declare(strict_types=1);

use App\Controllers\PracticeController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/practice', [PracticeController::class, 'index'], [AuthMiddleware::class]);
$router->get('/practice/{level}', [PracticeController::class, 'showLevel'], [AuthMiddleware::class]);
$router->post('/api/practice/complete', [PracticeController::class, 'complete'], [AuthMiddleware::class]);
