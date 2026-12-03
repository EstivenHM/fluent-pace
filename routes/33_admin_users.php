<?php

declare(strict_types=1);

use App\Controllers\Admin\AdminUserController;
use App\Middleware\AdminMiddleware;

$router->get('/admin/users', [AdminUserController::class, 'index'], [AdminMiddleware::class]);
$router->post('/admin/users/{id}/ai-toggle', [AdminUserController::class, 'toggleAi'], [AdminMiddleware::class]);
