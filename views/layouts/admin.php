<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Feature;
use App\Core\View;

$title = isset($pageTitle) && $pageTitle !== ''
    ? View::e($pageTitle) . ' | Admin Fluent Pace'
    : 'Administración | Fluent Pace';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2563eb">
    <link rel="icon" type="image/svg+xml" href="<?= View::e(View::asset('img/favicon.svg')) ?>">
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
    <link rel="stylesheet" href="<?= View::e(View::asset('css/admin.css')) ?>">
</head>
<body>
    <header class="fp-header fp-admin-bar">
        <div class="fp-container">
            <nav class="fp-nav" aria-label="Navegación de administración">
                <a class="fp-brand" href="<?= View::e(View::url('/admin')) ?>">
                    <span class="fp-brand-mark" aria-hidden="true">FP</span>
                    <span>Panel Admin</span>
                    <span class="fp-badge fp-badge-accent" style="font-size: 0.72rem; margin-left: 0.25rem;">Beta 1.0.1.2</span>
                </a>

                <div class="fp-admin-nav">
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin')) ?>">Analíticas</a>
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin/lessons')) ?>">Lecciones</a>
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin/lessons/import')) ?>">Importar / IA</a>
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin/users')) ?>">Usuarios / IA</a>
                    <?php if (Feature::enabled('exercise_stats')): ?>
                        <a class="fp-admin-link" href="<?= View::e(View::url('/admin/stats')) ?>">Estadísticas</a>
                    <?php endif; ?>
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin/feedback')) ?>">Feedback</a>
                    <button
                        type="button"
                        class="fp-btn fp-btn-secondary fp-btn-sm fp-theme-toggle"
                        data-theme-toggle
                        aria-label="Cambiar entre modo claro y oscuro"
                        aria-pressed="false"
                    >
                        <span data-theme-icon aria-hidden="true">&#9790;</span>
                        <span data-theme-label>Oscuro</span>
                    </button>
                    <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/dashboard')) ?>">
                        Volver a la App
                    </a>
                </div>
            </nav>
        </div>
    </header>

    <main class="fp-main">
        <div class="fp-container">
            <?php View::partial('partials/flash_messages'); ?>
            <?= $content ?? '' ?>
        </div>
    </main>

    <script src="<?= View::e(View::asset('js/app.js')) ?>" defer></script>
    <?php if (!empty($extraJs) && is_array($extraJs)): ?>
        <?php foreach ($extraJs as $jsPath): ?>
            <script src="<?= View::e(View::asset((string) $jsPath)) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
