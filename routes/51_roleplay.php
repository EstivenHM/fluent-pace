<?php

declare(strict_types=1);

use App\Controllers\RoleplayController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/** @var Router $router */

$router->get('/roleplay', [RoleplayController::class, 'index'], [AuthMiddleware::class]);
