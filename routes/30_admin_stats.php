<?php

declare(strict_types=1);

use App\Controllers\Admin\AdminStatsController;
use App\Core\Router;
use App\Middleware\AdminMiddleware;

/** @var Router $router */

$router->get('/admin/stats', [AdminStatsController::class, 'index'], [AdminMiddleware::class]);
