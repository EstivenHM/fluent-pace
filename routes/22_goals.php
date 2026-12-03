<?php

declare(strict_types=1);

use App\Controllers\GoalController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->post('/goals', [GoalController::class, 'update'], [AuthMiddleware::class]);
