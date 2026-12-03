<?php

declare(strict_types=1);

namespace App\Services\Exercises;

final class ExerciseTypeRegistry
{
    private const CLASSIC_ORDER = [
        'multiple_choice',
        'fill_blanks',
        'sentence_builder',
        'flashcard',
        'listening_speaking',
    ];

    private static ?self $defaultInstance = null;

    /** @var array<string, ExerciseTypeInterface>|null */
    private ?array $types = null;

    private string $typesDir;

    public function __construct(?string $typesDir = null)
    {
        $this->typesDir = $typesDir ?? (__DIR__ . DIRECTORY_SEPARATOR . 'Types');
    }

    public static function default(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
        }

        return self::$defaultInstance;
    }

    /**
     * @return array<string, ExerciseTypeInterface>
     */
    public function all(): array
    {
        $this->discover();

        return $this->types ?? [];
    }

    /**
     * @return array<string, ExerciseTypeInterface>
     */
    public function enabled(): array
    {
        $result = [];
        foreach ($this->all() as $key => $type) {
            if ($type->isEnabled()) {
                $result[$key] = $type;
            }
        }

        return $result;
    }

    public function get(string $key): ?ExerciseTypeInterface
    {
        $all = $this->all();

        return $all[$key] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public function allowedKeys(bool $onlyEnabled = false): array
    {
        $items = $onlyEnabled ? $this->enabled() : $this->all();

        return array_keys($items);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function toClientArray(bool $onlyEnabled = true): array
    {
        $items = $onlyEnabled ? $this->enabled() : $this->all();
        $payload = [];

        foreach ($items as $type) {
            $payload[] = [
                'key' => $type->key(),
                'label' => $type->label(),
                'skill' => $type->skill(),
                'promptSchema' => $type->promptSchema(),
                'promptRules' => $type->promptRules(),
                'sample' => $type->sample(),
                'jsAsset' => $type->jsAsset(),
                'cssAsset' => $type->cssAsset(),
                'enabled' => $type->isEnabled(),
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

    /**
     * @return array<int, string>
     */
    public function assetsJs(bool $onlyEnabled = true): array
    {
        $items = $onlyEnabled ? $this->enabled() : $this->all();
        $assets = [];

        foreach ($items as $type) {
            $asset = trim($type->jsAsset());
            if ($asset !== '' && !in_array($asset, $assets, true)) {
                $assets[] = $asset;
            }
        }

        return $assets;
    }

    /**
     * @return array<int, string>
     */
    public function assetsCss(bool $onlyEnabled = true): array
    {
        $items = $onlyEnabled ? $this->enabled() : $this->all();
        $assets = [];

        foreach ($items as $type) {
            $asset = $type->cssAsset();
            if ($asset === null) {
                continue;
            }

            $clean = trim($asset);
            if ($clean !== '' && !in_array($clean, $assets, true)) {
                $assets[] = $clean;
            }
        }

        return $assets;
    }

    private function discover(): void
    {
        if ($this->types !== null) {
            return;
        }

        $discovered = [];
        $pattern = rtrim($this->typesDir, '/\\') . DIRECTORY_SEPARATOR . '*Type.php';
        $files = glob($pattern);

        if (is_array($files)) {
            sort($files);
            foreach ($files as $file) {
                $className = 'App\\Services\\Exercises\\Types\\' . basename($file, '.php');
                if (!class_exists($className)) {
                    require_once $file;
                }

                if (!class_exists($className) || !is_subclass_of($className, ExerciseTypeInterface::class)) {
                    continue;
                }

                $reflection = new \ReflectionClass($className);
                if ($reflection->isAbstract() || $reflection->isInterface()) {
                    continue;
                }

                /** @var ExerciseTypeInterface $instance */
                $instance = $reflection->newInstance();
                $discovered[$instance->key()] = $instance;
            }
        }

        $ordered = [];
        foreach (self::CLASSIC_ORDER as $classicKey) {
            if (isset($discovered[$classicKey])) {
                $ordered[$classicKey] = $discovered[$classicKey];
                unset($discovered[$classicKey]);
            }
        }

        ksort($discovered);
        foreach ($discovered as $key => $instance) {
            $ordered[$key] = $instance;
        }

        $this->types = $ordered;
    }
}
