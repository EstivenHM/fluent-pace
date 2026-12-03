<?php

declare(strict_types=1);

use App\Controllers\PlacementController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/placement', [PlacementController::class, 'show'], [AuthMiddleware::class]);
$router->post('/api/placement/complete', [PlacementController::class, 'complete'], [AuthMiddleware::class]);
