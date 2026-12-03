<?php

declare(strict_types=1);

use App\Core\AiAccess;
use App\Core\Csrf;
use App\Core\Feature;
use App\Core\Session;
use App\Core\View;

$isAuthenticated = Session::isAuthenticated();
$isAdmin = Session::isAdmin();
$currentUser = Session::user();

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$isActivePath = static function (string $targetPath, bool $prefix = false) use ($requestPath): bool {
    $resolved = parse_url(View::url($targetPath), PHP_URL_PATH) ?: $targetPath;
    $cleanReq = rtrim($requestPath, '/') ?: '/';
    $cleanTarget = rtrim($resolved, '/') ?: '/';
    if ($prefix && $cleanTarget !== '/') {
        return $cleanReq === $cleanTarget || strpos($cleanReq, $cleanTarget . '/') === 0;
    }
    return $cleanReq === $cleanTarget;
};

$navConfigPath = defined('ROOT_PATH')
    ? ROOT_PATH . '/config/navigation.php'
    : dirname(__DIR__, 2) . '/config/navigation.php';
$studentNavItems = is_file($navConfigPath) ? require $navConfigPath : [];
if (!is_array($studentNavItems)) {
    $studentNavItems = [];
}
?>
<header class="fp-header">
    <div class="fp-container">
        <nav class="fp-nav" aria-label="Navegación principal">
            <a class="fp-brand" href="<?= View::e(View::url('/')) ?>">
                <span class="fp-brand-mark" aria-hidden="true">FP</span>
                <span>Fluent Pace</span>
                <span class="fp-badge fp-badge-accent" style="font-size: 0.72rem; margin-left: 0.25rem;">Beta 1.0.1.2</span>
            </a>

            <button
                type="button"
                class="fp-nav-toggle"
                data-nav-toggle
                aria-expanded="false"
                aria-controls="main-nav-menu"
            >
                Menú
            </button>

            <div class="fp-nav-menu" id="main-nav-menu" data-nav-menu>
                <a class="fp-nav-link <?= $isActivePath('/') ? 'is-active' : '' ?>" href="<?= View::e(View::url('/')) ?>">Inicio</a>

                <?php if ($isAuthenticated): ?>
                    <?php
                    $primaryNavItems = [];
                    $moreNavItems = [];
                    $moreHasActive = false;

                    foreach ($studentNavItems as $navItem) {
                        $navFlag = $navItem['flag'] ?? null;
                        if (is_string($navFlag) && $navFlag !== '' && !Feature::enabled($navFlag)) {
                            continue;
                        }
                        if (in_array($navFlag, ['ai_writing_tutor', 'ai_roleplay'], true) && !AiAccess::canCurrentUserUseAi()) {
                            continue;
                        }
                        $navPath = (string) ($navItem['path'] ?? '/');
                        $navLabel = (string) ($navItem['label'] ?? '');
                        $navPrefix = (($navItem['match'] ?? 'exact') === 'prefix');
                        $navIsActive = $isActivePath($navPath, $navPrefix);
                        if (!$navIsActive && !empty($navItem['active_prefixes']) && is_array($navItem['active_prefixes'])) {
                            foreach ($navItem['active_prefixes'] as $extraPrefix) {
                                if ($isActivePath((string) $extraPrefix, true)) {
                                    $navIsActive = true;
                                    break;
                                }
                            }
                        }
                        $prepared = [
                            'path' => $navPath,
                            'label' => $navLabel,
                            'active' => $navIsActive,
                        ];
                        if ($navFlag === null || $navFlag === '') {
                            $primaryNavItems[] = $prepared;
                        } else {
                            $moreNavItems[] = $prepared;
                            if ($navIsActive) {
                                $moreHasActive = true;
                            }
                        }
                    }
                    ?>
                    <?php foreach ($primaryNavItems as $item): ?>
                        <a class="fp-nav-link <?= $item['active'] ? 'is-active' : '' ?>" href="<?= View::e(View::url($item['path'])) ?>">
                            <?= View::e($item['label']) ?>
                        </a>
                    <?php endforeach; ?>
                    <?php if ($moreNavItems !== []): ?>
                        <details class="fp-nav-dropdown">
                            <summary class="fp-nav-link fp-nav-dropdown-trigger <?= $moreHasActive ? 'is-active' : '' ?>">
                                Practicar
                            </summary>
                            <div class="fp-nav-dropdown-panel">
                                <?php foreach ($moreNavItems as $item): ?>
                                    <a class="fp-nav-link <?= $item['active'] ? 'is-active' : '' ?>" href="<?= View::e(View::url($item['path'])) ?>">
                                        <?= View::e($item['label']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endif; ?>
                    <button type="button" class="fp-btn fp-btn-secondary fp-btn-sm" data-open-dictionary>Diccionario</button>
                    <a class="fp-nav-link <?= $isActivePath('/profile') ? 'is-active' : '' ?>" href="<?= View::e(View::url('/profile')) ?>">
                        <?= View::e($currentUser['display_name'] ?? 'Perfil') ?>
                    </a>
                    <span class="fp-badge fp-badge-streak" data-navbar-streak>
                        Racha: <?= View::e((int) Session::get('_user_streak', 0)) ?>d
                    </span>
                    <?php if ($isAdmin): ?>
                        <a class="fp-nav-link <?= $isActivePath('/admin', true) ? 'is-active' : '' ?>" href="<?= View::e(View::url('/admin')) ?>">Admin</a>
                    <?php endif; ?>
                    <form class="fp-nav-form" method="post" action="<?= View::e(View::url('/logout')) ?>">
                        <?= Csrf::field() ?>
                        <button type="submit" class="fp-btn fp-btn-secondary fp-btn-sm">Salir</button>
                    </form>
                <?php else: ?>
                    <a class="fp-nav-link <?= $isActivePath('/login') ? 'is-active' : '' ?>" href="<?= View::e(View::url('/login')) ?>">Iniciar sesión</a>
                    <a class="fp-btn fp-btn-primary fp-btn-sm" href="<?= View::e(View::url('/register')) ?>">Crear cuenta gratis</a>
                <?php endif; ?>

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
            </div>
        </nav>
    </div>
</header>
