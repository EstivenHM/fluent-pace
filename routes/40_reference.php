<?php

declare(strict_types=1);

use App\Controllers\ReferenceController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/reference', [ReferenceController::class, 'index'], [AuthMiddleware::class]);
$router->get('/reference/{topic}', [ReferenceController::class, 'show'], [AuthMiddleware::class]);
