<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    private static string $viewsDir = '';
    private static string $basePath = '';

    public static function configure(string $viewsDir, string $basePath = ''): void
    {
        self::$viewsDir = rtrim($viewsDir, '/\\') . DIRECTORY_SEPARATOR;
        self::$basePath = $basePath === '' ? '' : '/' . trim($basePath, '/');
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function url(string $path = '/'): string
    {
        $normalized = '/' . ltrim($path, '/');
        if ($normalized === '/' && self::$basePath !== '') {
            return self::$basePath . '/';
        }

        return self::$basePath . $normalized;
    }

    public static function asset(string $path): string
    {
        $cleanPath = ltrim($path, '/');
        $url = self::url('assets/' . $cleanPath);

        if (defined('ROOT_PATH')) {
            $diskPath = ROOT_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR
                . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $cleanPath);
            if (is_file($diskPath)) {
                $mtime = filemtime($diskPath);
                if ($mtime !== false) {
                    return $url . '?v=' . $mtime;
                }
            }
        }

        return $url;
    }

    public static function render(
        string $template,
        array $data = [],
        ?string $layout = 'layouts/main',
        int $statusCode = 200
    ): void {
        $templatePath = self::resolvePath($template);
        $content = self::capture($templatePath, $data);

        if ($layout !== null) {
            $layoutPath = self::resolvePath($layout);
            $layoutData = array_merge($data, ['content' => $content]);
            $output = self::capture($layoutPath, $layoutData);
        } else {
            $output = $content;
        }

        Response::html($output, $statusCode);
    }

    public static function partial(string $partial, array $data = []): void
    {
        $partialPath = self::resolvePath($partial);
        echo self::capture($partialPath, $data);
    }

    private static function resolvePath(string $name): string
    {
        if (self::$viewsDir === '') {
            throw new RuntimeException('View directory has not been configured.');
        }

        $relative = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($name, '/\\'));
        $fullPath = self::$viewsDir . $relative . '.php';

        if (!is_file($fullPath)) {
            throw new RuntimeException('View template not found: ' . $name);
        }

        return $fullPath;
    }

    private static function capture(string $filePath, array $data): string
    {
        extract($data, EXTR_SKIP);

        ob_start();
        require $filePath;

        return (string) ob_get_clean();
    }
}
