<?php

declare(strict_types=1);

use App\Core\AiAccess;
use App\Core\Csrf;
use App\Core\Feature;
use App\Core\Session;
use App\Core\View;

$title = isset($pageTitle) && $pageTitle !== ''
    ? View::e($pageTitle) . ' | Fluent Pace'
    : 'Fluent Pace — Aprende inglés a tu ritmo';

$description = isset($pageDescription) && is_string($pageDescription) && $pageDescription !== ''
    ? $pageDescription
    : 'Aprende inglés gratis a tu propio ritmo (niveles A1 a B2) con explicaciones claras en español, ejercicios interactivos sin cronómetro, flashcards y práctica de pronunciación.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= View::e($description) ?>">
    <meta name="theme-color" content="#2563eb">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= $title ?>">
    <meta property="og:description" content="<?= View::e($description) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= View::e(View::asset('img/favicon.svg')) ?>">
    <?= Csrf::metaTag() ?>
    <?php if (Feature::enabled('pwa_offline')): ?>
        <link rel="manifest" href="<?= View::e(View::url('/manifest.webmanifest')) ?>">
        <meta name="theme-color" content="#2563eb">
    <?php endif; ?>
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
        <?php $aiProxyConfig = AiAccess::currentClientConfig(); ?>
        <?php if ($aiProxyConfig !== null): ?>
            <script type="application/json" id="fp-ai-proxy-config"><?= json_encode($aiProxyConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
        <?php endif; ?>
    <?php endif; ?>

    <script src="<?= View::e(View::asset('js/app.js')) ?>" defer></script>
    <?php if (!empty($extraJs) && is_array($extraJs)): ?>
        <?php foreach ($extraJs as $jsPath): ?>
            <script src="<?= View::e(View::asset((string) $jsPath)) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if (Feature::enabled('pwa_offline')): ?>
        <script>
            (function () {
                if (!('serviceWorker' in navigator)) {
                    return;
                }
                var swUrl = <?= json_encode(View::url('/sw.js'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
                var swScope = <?= json_encode(View::url('/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register(swUrl, { scope: swScope }).catch(function () {});
                });
                window.addEventListener('online', function () {
                    if (navigator.serviceWorker.controller) {
                        navigator.serviceWorker.controller.postMessage({ type: 'FP_FLUSH_QUEUE' });
                    }
                });
            })();
        </script>
    <?php endif; ?>
</body>
</html>
