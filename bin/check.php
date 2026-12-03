<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo "Forbidden: CLI only.\n";
    exit(1);
}

$rootDir = dirname(__DIR__);

require_once $rootDir . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register($rootDir . '/app');

$errors = [];
$phpBinary = defined('PHP_BINARY') && PHP_BINARY !== '' ? PHP_BINARY : 'php';

// 1. Recursive php -l syntax check
$phpFiles = [];
$scanDirs = ['app', 'config', 'views', 'routes', 'bin'];

foreach ($scanDirs as $dir) {
    $fullDir = $rootDir . DIRECTORY_SEPARATOR . $dir;
    if (!is_dir($fullDir)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($fullDir, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $fileInfo) {
        /** @var SplFileInfo $fileInfo */
        if ($fileInfo->isFile() && strtolower($fileInfo->getExtension()) === 'php') {
            $phpFiles[] = $fileInfo->getPathname();
        }
    }
}

$indexFile = $rootDir . DIRECTORY_SEPARATOR . 'index.php';
if (is_file($indexFile)) {
    $phpFiles[] = $indexFile;
}

sort($phpFiles);
$lintCount = count($phpFiles);

foreach ($phpFiles as $file) {
    $cmd = escapeshellarg($phpBinary) . ' -l ' . escapeshellarg($file) . ' 2>&1';
    $output = [];
    $exitCode = 0;
    exec($cmd, $output, $exitCode);
    if ($exitCode !== 0) {
        $rel = ltrim(str_replace($rootDir, '', $file), '/\\');
        $errors[] = '[php -l] ' . $rel . ': ' . implode(' | ', $output);
    }
}

// 2. Validate registered exercise types and their sample()
$allowedSkills = ['grammar', 'vocabulary', 'listening', 'speaking', 'reading', 'writing'];
$registry = \App\Services\Exercises\ExerciseTypeRegistry::default();
$allTypes = $registry->all();
$typeCount = count($allTypes);

if ($typeCount === 0) {
    $errors[] = '[types] No exercise types discovered in ExerciseTypeRegistry.';
}

foreach ($allTypes as $key => $type) {
    if ($type->key() === '' || $type->label() === '') {
        $errors[] = '[types] Type "' . $key . '" has empty key() or label().';
    }

    if (!in_array($type->skill(), $allowedSkills, true)) {
        $errors[] = '[types] Type "' . $key . '" has invalid skill(): ' . $type->skill();
    }

    $sample = $type->sample();
    if (($sample['type'] ?? null) !== $key) {
        $errors[] = '[types] Type "' . $key . '" sample() must declare "type": "' . $key . '".';
    }

    $validation = $type->validate($sample, 1);
    if (empty($validation['ok'])) {
        $errors[] = '[types] Type "' . $key . '" sample() failed validate(): ' . (string) ($validation['error'] ?? 'unknown error');
    }

    $jsPath = $rootDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($type->jsAsset(), '/\\'));
    if (!is_file($jsPath)) {
        $errors[] = '[types] Type "' . $key . '" jsAsset() not found: assets/' . $type->jsAsset();
    }

    $cssAsset = $type->cssAsset();
    if ($cssAsset !== null && trim($cssAsset) !== '') {
        $cssPath = $rootDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($cssAsset, '/\\'));
        if (!is_file($cssPath)) {
            $errors[] = '[types] Type "' . $key . '" cssAsset() not found: assets/' . $cssAsset;
        }
    }
}

// 3. Validate exercise fixtures in database/fixtures/exercises/*.json
$validateSingleExercise = static function (array $exercise, string $label) use ($registry, &$errors): void {
    $typeKey = (string) ($exercise['type'] ?? '');
    if ($typeKey === '') {
        $errors[] = '[fixtures] ' . $label . ': missing "type" field.';
        return;
    }

    $type = $registry->get($typeKey);
    if ($type === null) {
        $errors[] = '[fixtures] ' . $label . ': unregistered exercise type "' . $typeKey . '".';
        return;
    }

    $res = $type->validate($exercise, 1);
    if (empty($res['ok'])) {
        $errors[] = '[fixtures] ' . $label . ': ' . (string) ($res['error'] ?? 'validation failed');
    }
};

$validateLessonBlock = static function (array $lesson, string $label) use ($validateSingleExercise, &$errors): void {
    $content = isset($lesson['content']) && is_array($lesson['content']) ? $lesson['content'] : $lesson;

    if (!isset($content['theory']) || !is_array($content['theory'])) {
        $errors[] = '[fixtures] ' . $label . ': missing "theory" block.';
    }

    $exercises = $content['exercises'] ?? null;
    if (!is_array($exercises) || $exercises === []) {
        $errors[] = '[fixtures] ' . $label . ': missing or empty "exercises" array.';
        return;
    }

    foreach ($exercises as $idx => $ex) {
        if (!is_array($ex)) {
            $errors[] = '[fixtures] ' . $label . ' exercise #' . ($idx + 1) . ': must be an object.';
            continue;
        }
        $validateSingleExercise($ex, $label . ' exercise #' . ($idx + 1));
    }
};

$fixturesDir = $rootDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'fixtures' . DIRECTORY_SEPARATOR . 'exercises';
$fixtureCount = 0;

if (is_dir($fixturesDir)) {
    $fixtureFiles = glob($fixturesDir . DIRECTORY_SEPARATOR . '*.json');
    if (is_array($fixtureFiles)) {
        sort($fixtureFiles);
        $fixtureCount = count($fixtureFiles);

        foreach ($fixtureFiles as $fixtureFile) {
            $base = basename($fixtureFile);
            $raw = file_get_contents($fixtureFile);
            if (!is_string($raw)) {
                $errors[] = '[fixtures] ' . $base . ': unreadable file.';
                continue;
            }

            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                $errors[] = '[fixtures] ' . $base . ': invalid JSON (' . json_last_error_msg() . ').';
                continue;
            }

            if (isset($decoded['exercise']) || isset($decoded['lesson'])) {
                if (isset($decoded['exercise'])) {
                    if (is_array($decoded['exercise'])) {
                        $validateSingleExercise($decoded['exercise'], $base . ' (exercise)');
                    } else {
                        $errors[] = '[fixtures] ' . $base . ': "exercise" must be an object.';
                    }
                }
                if (isset($decoded['lesson'])) {
                    if (is_array($decoded['lesson'])) {
                        $validateLessonBlock($decoded['lesson'], $base . ' (lesson)');
                    } else {
                        $errors[] = '[fixtures] ' . $base . ': "lesson" must be an object.';
                    }
                }
            } elseif (isset($decoded['exercises']) || isset($decoded['content'])) {
                $validateLessonBlock($decoded, $base);
            } elseif (isset($decoded['type'])) {
                $validateSingleExercise($decoded, $base);
            } else {
                $errors[] = '[fixtures] ' . $base . ': unrecognized fixture format.';
            }
        }
    }
}

// 4. Optional: Validate LessonTemplateRegistry if present
$templateCount = 0;
$templateRegistryFile = $rootDir . '/app/Services/Lessons/LessonTemplateRegistry.php';
if (is_file($templateRegistryFile)) {
    $templateClass = '\\App\\Services\\Lessons\\LessonTemplateRegistry';
    if (class_exists($templateClass)) {
        $templateRegistry = method_exists($templateClass, 'default')
            ? $templateClass::default()
            : new $templateClass();

        $templates = method_exists($templateRegistry, 'all') ? $templateRegistry->all() : [];
        $templateCount = is_array($templates) ? count($templates) : 0;

        foreach ($templates as $tKey => $template) {
            if (!method_exists($template, 'key') || !method_exists($template, 'exerciseCount')) {
                $errors[] = '[templates] Template "' . $tKey . '" missing required methods.';
                continue;
            }
            if ((int) $template->exerciseCount() <= 0) {
                $errors[] = '[templates] Template "' . $tKey . '" exerciseCount() must be > 0.';
            }
            if (method_exists($template, 'typeMix')) {
                $mix = $template->typeMix();
                if (is_array($mix)) {
                    foreach (array_keys($mix) as $mixTypeKey) {
                        if ((string) $mixTypeKey === '*') {
                            continue;
                        }
                        if ($registry->get((string) $mixTypeKey) === null) {
                            $errors[] = '[templates] Template "' . $tKey . '" references unknown type "' . $mixTypeKey . '".';
                        }
                    }
                }
            }
        }
    }
}

// 5. Optional: Check database/migrations/ for duplicate numeric prefixes
$migrationCount = 0;
$migrationsDir = $rootDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'migrations';
if (is_dir($migrationsDir)) {
    $migrationFiles = glob($migrationsDir . DIRECTORY_SEPARATOR . '*.sql');
    if (is_array($migrationFiles)) {
        sort($migrationFiles);
        $migrationCount = count($migrationFiles);
        $seenPrefixes = [];

        foreach ($migrationFiles as $mFile) {
            $base = basename($mFile);
            if (!preg_match('/^(\d{3})_[a-z0-9_]+\.sql$/i', $base, $matches)) {
                $errors[] = '[migrations] Invalid migration filename (expected NNN_description.sql): ' . $base;
                continue;
            }

            $prefix = $matches[1];
            if (isset($seenPrefixes[$prefix])) {
                $errors[] = '[migrations] Duplicate migration prefix ' . $prefix . ': ' . $seenPrefixes[$prefix] . ' and ' . $base;
            } else {
                $seenPrefixes[$prefix] = $base;
            }
        }
    }
}

// Output summary
echo "Fluent Pace check summary:\n";
echo "  PHP linted : {$lintCount} files\n";
echo "  Types      : {$typeCount} registered\n";
echo "  Fixtures   : {$fixtureCount} checked\n";
echo "  Templates  : {$templateCount} checked\n";
echo "  Migrations : {$migrationCount} checked\n";

if ($errors !== []) {
    echo "\nFAILURES (" . count($errors) . "):\n";
    foreach ($errors as $error) {
        echo "  - {$error}\n";
    }
    exit(1);
}

echo "OK: All checks passed.\n";
exit(0);
