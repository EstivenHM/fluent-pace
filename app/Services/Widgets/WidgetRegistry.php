<?php

declare(strict_types=1);

namespace App\Services\Widgets;

use App\Core\Feature;

final class WidgetRegistry
{
    /** @var array<int, WidgetProviderInterface>|null */
    private static ?array $providers = null;

    /**
     * Collects widget data arrays keyed by provider key() for a given slot.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function collect(string $slot, int $userId): array
    {
        $collected = [];

        foreach (self::enabledForSlot($slot) as $provider) {
            try {
                $data = $provider->data($userId);
                $collected[$provider->key()] = is_array($data) ? $data : [];
            } catch (\Throwable $e) {
                error_log('[Fluent Pace][Widget:' . $provider->key() . '] ' . $e->getMessage());
            }
        }

        return $collected;
    }

    /**
     * Collects unique CSS asset paths for enabled widgets in a given slot.
     *
     * @return array<int, string>
     */
    public static function collectCss(string $slot): array
    {
        $assets = [];

        foreach (self::enabledForSlot($slot) as $provider) {
            try {
                $css = $provider->cssAsset();
                if ($css === null) {
                    continue;
                }
                $clean = trim($css);
                if ($clean !== '' && !in_array($clean, $assets, true)) {
                    $assets[] = $clean;
                }
            } catch (\Throwable $e) {
                error_log('[Fluent Pace][WidgetCSS:' . $provider->key() . '] ' . $e->getMessage());
            }
        }

        return $assets;
    }

    public static function reset(): void
    {
        self::$providers = null;
    }

    /**
     * @return array<int, WidgetProviderInterface>
     */
    private static function enabledForSlot(string $slot): array
    {
        $result = [];

        foreach (self::discover() as $provider) {
            if ($provider->slot() !== $slot) {
                continue;
            }

            $flag = $provider->flag();
            if ($flag !== null && !Feature::enabled($flag)) {
                continue;
            }

            $result[] = $provider;
        }

        return $result;
    }

    /**
     * @return array<int, WidgetProviderInterface>
     */
    private static function discover(): array
    {
        if (self::$providers !== null) {
            return self::$providers;
        }

        $discovered = [];
        $files = glob(__DIR__ . DIRECTORY_SEPARATOR . '*Provider.php');

        if (is_array($files)) {
            sort($files);
            foreach ($files as $file) {
                $className = 'App\\Services\\Widgets\\' . basename($file, '.php');
                try {
                    if (!class_exists($className)) {
                        require_once $file;
                    }

                    if (!class_exists($className) || !is_subclass_of($className, WidgetProviderInterface::class)) {
                        continue;
                    }

                    $reflection = new \ReflectionClass($className);
                    if ($reflection->isAbstract() || $reflection->isInterface()) {
                        continue;
                    }

                    /** @var WidgetProviderInterface $instance */
                    $instance = $reflection->newInstance();
                    $discovered[] = $instance;
                } catch (\Throwable $e) {
                    error_log('[Fluent Pace][WidgetDiscover:' . $className . '] ' . $e->getMessage());
                }
            }
        }

        self::$providers = $discovered;

        return self::$providers;
    }
}
