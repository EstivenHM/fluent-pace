<?php

declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

define('ROOT_PATH', __DIR__);

require ROOT_PATH . '/app/Core/Autoloader.php';
Autoloader::register(ROOT_PATH . '/app');

$appConfigPath = is_file(ROOT_PATH . '/config/app.php')
    ? ROOT_PATH . '/config/app.php'
    : ROOT_PATH . '/config/app.example.php';

/** @var array<string, mixed> $appConfig */
$appConfig = require $appConfigPath;

$isDebug = (bool) ($appConfig['debug'] ?? false);
error_reporting(E_ALL);
ini_set('display_errors', $isDebug ? '1' : '0');

date_default_timezone_set((string) ($appConfig['timezone'] ?? 'UTC'));

$dbConfigPath = is_file(ROOT_PATH . '/config/database.php')
    ? ROOT_PATH . '/config/database.php'
    : ROOT_PATH . '/config/database.example.php';

if (is_file($dbConfigPath)) {
    /** @var array<string, mixed> $dbConfig */
    $dbConfig = require $dbConfigPath;
    Database::configure($dbConfig);
}

$request = new Request((string) ($appConfig['base_url'] ?? ''));

$forceHttps = (bool) ($appConfig['force_https'] ?? false);
if ($forceHttps && !$request->isHttps() && !$request->isLocalHost()) {
    $statusCode = in_array($request->method(), ['GET', 'HEAD'], true) ? 301 : 308;
    header('Location: ' . $request->httpsUrl(), true, $statusCode);
    exit;
}

$sessionConfig = is_array($appConfig['session'] ?? null) ? $appConfig['session'] : [];
Session::start($sessionConfig);

Response::setBasePath($request->basePath());
View::configure(ROOT_PATH . '/views', $request->basePath());

set_exception_handler(static function (\Throwable $exception) use ($isDebug, $request): void {
    error_log('[Fluent Pace] ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());

    $message = $isDebug
        ? $exception->getMessage()
        : 'Error interno del servidor. Inténtalo nuevamente más tarde.';

    if ($request->wantsJson()) {
        Response::json([
            'ok' => false,
            'error' => $message,
        ], 500);
        return;
    }

    try {
        View::render('errors/500', [
            'pageTitle' => 'Error interno',
            'debugDetail' => $isDebug ? $exception->getMessage() : null,
        ], 'layouts/main', 500);
    } catch (\Throwable $renderError) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
    }
});

$router = new Router();

$routeFiles = glob(ROOT_PATH . '/routes/*.php');
if (is_array($routeFiles)) {
    sort($routeFiles);
    foreach ($routeFiles as $routeFile) {
        require $routeFile;
    }
}

$router->dispatch($request);
