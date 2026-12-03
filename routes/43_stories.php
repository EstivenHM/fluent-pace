<?php

declare(strict_types=1);

use App\Controllers\StoryController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/stories', [StoryController::class, 'index'], [AuthMiddleware::class]);
$router->get('/stories/{slug}', [StoryController::class, 'show'], [AuthMiddleware::class]);
