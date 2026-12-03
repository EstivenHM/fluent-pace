<?php

declare(strict_types=1);

use App\Controllers\PwaController;
use App\Core\Router;

/** @var Router $router */

$router->get('/sw.js', [PwaController::class, 'serviceWorker']);
$router->get('/manifest.webmanifest', [PwaController::class, 'manifest']);
