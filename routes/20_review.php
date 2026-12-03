<?php

declare(strict_types=1);

use App\Controllers\ReviewController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/review', [ReviewController::class, 'index'], [AuthMiddleware::class]);
$router->post('/api/review/complete', [ReviewController::class, 'complete'], [AuthMiddleware::class]);
