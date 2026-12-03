<?php

declare(strict_types=1);

use App\Controllers\WritingController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/writing', [WritingController::class, 'index'], [AuthMiddleware::class]);
