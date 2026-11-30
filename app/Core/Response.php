<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    private static string $basePath = '';

    public static function setBasePath(string $basePath): void
    {
        self::$basePath = $basePath === '' ? '' : '/' . trim($basePath, '/');
    }

    public static function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function redirect(string $path, int $statusCode = 302): void
    {
        $target = $path;
        if (!preg_match('#^https?://#i', $path)) {
            $normalized = '/' . ltrim($path, '/');
            $target = self::$basePath . ($normalized === '/' && self::$basePath !== '' ? '/' : $normalized);
        }

        http_response_code($statusCode);
        header('Location: ' . $target);
    }

    public static function html(string $content, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: text/html; charset=utf-8');
        echo $content;
    }
}
