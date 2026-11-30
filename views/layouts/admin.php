<?php

declare(strict_types=1);

use App\Core\Csrf;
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
    <?= Csrf::metaTag() ?>
    <title><?= $title ?></title>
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
                </a>

                <div class="fp-admin-nav">
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin')) ?>">Analíticas</a>
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin/lessons')) ?>">Lecciones</a>
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin/lessons/import')) ?>">Importar / IA</a>
                    <a class="fp-admin-link" href="<?= View::e(View::url('/admin/feedback')) ?>">Feedback</a>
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
