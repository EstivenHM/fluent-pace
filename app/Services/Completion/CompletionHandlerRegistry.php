<?php

declare(strict_types=1);

namespace App\Services\Completion;

use App\Core\Feature;

final class CompletionHandlerRegistry
{
    /** @var array<int, CompletionHandlerInterface>|null */
    private static ?array $handlers = null;

    /**
     * Runs all enabled completion handlers and returns non-empty results keyed by handler key().
     *
     * @param array<string, mixed> $extras
     * @param array<string, mixed> $lesson
     * @param array<string, mixed> $context
     * @return array<string, array<string, mixed>>
     */
    public static function runAll(
        int $userId,
        int $lessonId,
        array $extras,
        array $lesson,
        array $context
    ): array {
        $results = [];

        foreach (self::discover() as $handler) {
            $flag = $handler->flag();
            if ($flag !== null && !Feature::enabled($flag)) {
                continue;
            }

            $key = $handler->key();
            $extraPayload = isset($extras[$key]) && is_array($extras[$key]) ? $extras[$key] : [];

            try {
                $output = $handler->handle($userId, $lessonId, $extraPayload, $lesson, $context);
                if (is_array($output) && $output !== []) {
                    $results[$key] = $output;
                }
            } catch (\Throwable $e) {
                error_log('[Fluent Pace][CompletionHandler:' . $key . '] ' . $e->getMessage());
            }
        }

        return $results;
    }

    public static function reset(): void
    {
        self::$handlers = null;
    }

    /**
     * @return array<int, CompletionHandlerInterface>
     */
    private static function discover(): array
    {
        if (self::$handlers !== null) {
            return self::$handlers;
        }

        $discovered = [];
        $handlersDir = __DIR__ . DIRECTORY_SEPARATOR . 'Handlers';
        $files = is_dir($handlersDir) ? glob($handlersDir . DIRECTORY_SEPARATOR . '*Handler.php') : false;

        if (is_array($files)) {
            sort($files);
            foreach ($files as $file) {
                $className = 'App\\Services\\Completion\\Handlers\\' . basename($file, '.php');
                try {
                    if (!class_exists($className)) {
                        require_once $file;
                    }

                    if (!class_exists($className) || !is_subclass_of($className, CompletionHandlerInterface::class)) {
                        continue;
                    }

                    $reflection = new \ReflectionClass($className);
                    if ($reflection->isAbstract() || $reflection->isInterface()) {
                        continue;
                    }

                    /** @var CompletionHandlerInterface $instance */
                    $instance = $reflection->newInstance();
                    $discovered[] = $instance;
                } catch (\Throwable $e) {
                    error_log('[Fluent Pace][CompletionHandlerDiscover:' . $className . '] ' . $e->getMessage());
                }
            }
        }

        self::$handlers = $discovered;

        return self::$handlers;
    }
}
