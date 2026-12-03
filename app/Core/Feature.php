<?php

declare(strict_types=1);

namespace App\Core;

final class Feature
{
    /** @var array<string, bool>|null */
    private static ?array $flags = null;

    public static function enabled(string $key): bool
    {
        $flags = self::all();

        return !empty($flags[$key]);
    }

    /**
     * @return array<string, bool>
     */
    public static function all(): array
    {
        if (self::$flags === null) {
            self::reload();
        }

        return self::$flags ?? [];
    }

    public static function reload(?string $configPath = null): void
    {
        $path = $configPath ?? (
            defined('ROOT_PATH')
                ? ROOT_PATH . '/config/features.php'
                : dirname(__DIR__, 2) . '/config/features.php'
        );

        if (!is_file($path)) {
            self::$flags = [];
            return;
        }

        $loaded = require $path;
        if (!is_array($loaded)) {
            self::$flags = [];
            return;
        }

        $normalized = [];
        foreach ($loaded as $key => $value) {
            $normalized[(string) $key] = (bool) $value;
        }

        self::$flags = $normalized;
    }
}
