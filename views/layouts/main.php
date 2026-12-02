<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;

$title = isset($pageTitle) && $pageTitle !== ''
    ? View::e($pageTitle) . ' | Fluent Pace'
    : 'Fluent Pace — Aprende inglés a tu ritmo';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= Csrf::metaTag() ?>
    <title><?= $title ?></title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('fp_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = (saved === 'dark' || saved === 'light') ? saved : (prefersDark ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="<?= View::e(View::asset('css/main.css')) ?>">
    <?php if (!empty($extraCss) && is_array($extraCss)): ?>
        <?php foreach ($extraCss as $cssPath): ?>
            <link rel="stylesheet" href="<?= View::e(View::asset((string) $cssPath)) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <?php View::partial('partials/navbar'); ?>

    <main class="fp-main">
        <div class="fp-container">
            <?php View::partial('partials/flash_messages'); ?>
            <?= $content ?? '' ?>
        </div>
    </main>

    <?php View::partial('partials/footer'); ?>

    <?php if (Session::isAuthenticated()): ?>
        <?php View::partial('partials/dictionary_drawer'); ?>
        <script src="<?= View::e(View::asset('js/dictionary.js')) ?>" defer></script>
    <?php endif; ?>

    <script src="<?= View::e(View::asset('js/app.js')) ?>" defer></script>
    <?php if (!empty($extraJs) && is_array($extraJs)): ?>
        <?php foreach ($extraJs as $jsPath): ?>
            <script src="<?= View::e(View::asset((string) $jsPath)) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
