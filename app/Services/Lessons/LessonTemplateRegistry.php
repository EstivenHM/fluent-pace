<?php

declare(strict_types=1);

namespace App\Services\Lessons;

final class LessonTemplateRegistry
{
    private static ?self $defaultInstance = null;

    /** @var array<string, LessonTemplateInterface>|null */
    private ?array $templates = null;

    private string $templatesDir;

    public function __construct(?string $templatesDir = null)
    {
        $this->templatesDir = $templatesDir ?? (__DIR__ . DIRECTORY_SEPARATOR . 'Templates');
    }

    public static function default(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
        }

        return self::$defaultInstance;
    }

    public static function reset(): void
    {
        self::$defaultInstance = null;
    }

    /**
     * @return array<string, LessonTemplateInterface>
     */
    public function all(): array
    {
        $this->discover();

        return $this->templates ?? [];
    }

    /**
     * @return array<string, LessonTemplateInterface>
     */
    public function enabled(): array
    {
        $result = [];
        foreach ($this->all() as $key => $template) {
            if ($template->isEnabled()) {
                $result[$key] = $template;
            }
        }

        return $result;
    }

    public function get(string $key): ?LessonTemplateInterface
    {
        $all = $this->all();

        return $all[$key] ?? null;
    }

    /**
     * @return array<string, LessonTemplateInterface>
     */
    public function forKind(string $kind, bool $onlyEnabled = true): array
    {
        $items = $onlyEnabled ? $this->enabled() : $this->all();
        $filtered = [];

        foreach ($items as $key => $template) {
            if (in_array($kind, $template->allowedKinds(), true)) {
                $filtered[$key] = $template;
            }
        }

        return $filtered;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function toClientArray(bool $onlyEnabled = true): array
    {
        $items = $onlyEnabled ? $this->enabled() : $this->all();
        $payload = [];

        foreach ($items as $template) {
            $payload[] = [
                'key' => $template->key(),
                'label' => $template->label(),
                'description' => $template->description(),
                'allowedKinds' => $template->allowedKinds(),
                'exerciseCount' => $template->exerciseCount(),
                'typeMix' => $template->typeMix(),
                'minDistinctTypes' => $template->minDistinctTypes(),
                'promptGuidance' => $template->promptGuidance(),
                'enabled' => $template->isEnabled(),
            ];
        }

        return $payload;
    }

    public function toClientJson(bool $onlyEnabled = true): string
    {
        $encoded = json_encode(
            $this->toClientArray($onlyEnabled),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        return is_string($encoded) ? $encoded : '[]';
    }

    private function discover(): void
    {
        if ($this->templates !== null) {
            return;
        }

        $discovered = [];
        $pattern = rtrim($this->templatesDir, '/\\') . DIRECTORY_SEPARATOR . '*Template.php';
        $files = glob($pattern);

        if (is_array($files)) {
            sort($files);
            foreach ($files as $file) {
                $className = 'App\\Services\\Lessons\\Templates\\' . basename($file, '.php');
                if (!class_exists($className)) {
                    require_once $file;
                }

                if (!class_exists($className) || !is_subclass_of($className, LessonTemplateInterface::class)) {
                    continue;
                }

                $reflection = new \ReflectionClass($className);
                if ($reflection->isAbstract() || $reflection->isInterface()) {
                    continue;
                }

                /** @var LessonTemplateInterface $instance */
                $instance = $reflection->newInstance();
                $discovered[$instance->key()] = $instance;
            }
        }

        $ordered = [];
        if (isset($discovered['classic'])) {
            $ordered['classic'] = $discovered['classic'];
            unset($discovered['classic']);
        }

        ksort($discovered);
        foreach ($discovered as $key => $instance) {
            $ordered[$key] = $instance;
        }

        $this->templates = $ordered;
    }
}
