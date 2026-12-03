<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\View;

$rows = is_array($users ?? null) ? $users : [];
$searchValue = (string) ($search ?? '');
$isProxyConfigured = !empty($proxyConfigured);
$isMigrationMissing = !empty($migrationMissing);
?>
<section class="fp-section">
    <div class="fp-dashboard-header">
        <div>
            <h1 class="fp-page-title">Usuarios y acceso a herramientas IA</h1>
            <p class="fp-page-subtitle">
                Elige exactamente qué estudiantes pueden ver y usar Tutor de escritura, Roleplay y «Explícamelo de otra forma» mediante tu puente Cloudflare Worker (sin que ingresen API keys).
            </p>
        </div>
        <div class="fp-actions">
            <span class="fp-badge fp-badge-accent">
                IA activa: <?= View::e((int) ($enabledCount ?? 0)) ?> / <?= View::e((int) ($totalCount ?? 0)) ?>
            </span>
        </div>
    </div>

    <?php if ($isMigrationMissing): ?>
        <div class="fp-alert fp-alert-error" style="margin-bottom: 1rem;">
            Falta importar la migración <code>database/migrations/009_users_ai_access.sql</code> en phpMyAdmin para activar el control por usuario.
        </div>
    <?php endif; ?>

    <?php if (!$isProxyConfigured): ?>
        <div class="fp-alert fp-alert-warning" style="margin-bottom: 1rem;">
            <strong>Puente IA aún no configurado:</strong> agrega <code>'ai_proxy_url'</code> y <code>'ai_proxy_secret'</code> en <code>config/app.php</code> siguiendo <code>cloudflare-worker/README.md</code>. Hasta entonces, ningún estudiante verá las herramientas IA aunque estén marcadas aquí.
        </div>
    <?php else: ?>
        <div class="fp-alert fp-alert-success" style="margin-bottom: 1rem;">
            Puente IA conectado: <code><?= View::e((string) ($proxyUrl ?? '')) ?></code>. Los cambios que hagas abajo se aplican de inmediato.
        </div>
    <?php endif; ?>

    <form method="get" action="<?= View::e(View::url('/admin/users')) ?>" class="fp-actions" style="margin-bottom: 1rem;">
        <input
            type="search"
            name="q"
            class="fp-input"
            style="max-width: 22rem;"
            placeholder="Buscar por nombre o correo..."
            value="<?= View::e($searchValue) ?>"
        >
        <button type="submit" class="fp-btn fp-btn-secondary fp-btn-sm">Buscar</button>
        <?php if ($searchValue !== ''): ?>
            <a class="fp-btn fp-btn-secondary fp-btn-sm" href="<?= View::e(View::url('/admin/users')) ?>">Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if ($rows === []): ?>
        <div class="fp-card">
            <p class="fp-card-text">No se encontraron usuarios<?= $searchValue !== '' ? ' para esa búsqueda' : '' ?>.</p>
        </div>
    <?php else: ?>
        <div class="fp-card" style="overflow-x: auto;">
            <table class="fp-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="text-align: left; padding: 0.65rem;">Usuario</th>
                        <th style="text-align: left; padding: 0.65rem;">Correo</th>
                        <th style="text-align: left; padding: 0.65rem;">Nivel / Rol</th>
                        <th style="text-align: left; padding: 0.65rem;">Acceso IA</th>
                        <th style="text-align: right; padding: 0.65rem;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $uid = (int) ($row['id'] ?? 0);
                        $aiEnabled = (int) ($row['ai_access_enabled'] ?? 0) === 1;
                        ?>
                        <tr style="border-top: 1px solid var(--fp-border);">
                            <td style="padding: 0.65rem;">
                                <strong><?= View::e((string) ($row['display_name'] ?? '')) ?></strong>
                            </td>
                            <td style="padding: 0.65rem;">
                                <?= View::e((string) ($row['email'] ?? '')) ?>
                            </td>
                            <td style="padding: 0.65rem;">
                                <span class="fp-badge"><?= View::e((string) ($row['current_level'] ?? 'A1')) ?></span>
                                <?php if ((string) ($row['role'] ?? 'student') === 'admin'): ?>
                                    <span class="fp-badge fp-badge-accent">Admin</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.65rem;">
                                <?php if ($aiEnabled): ?>
                                    <span class="fp-badge fp-badge-success">IA Activa</span>
                                <?php else: ?>
                                    <span class="fp-badge">Desactivada</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding: 0.65rem; text-align: right;">
                                <form method="post" action="<?= View::e(View::url('/admin/users/' . $uid . '/ai-toggle')) ?>" style="display: inline;">
                                    <?= Csrf::field() ?>
                                    <?php if ($searchValue !== ''): ?>
                                        <input type="hidden" name="q" value="<?= View::e($searchValue) ?>">
                                    <?php endif; ?>
                                    <button
                                        type="submit"
                                        class="fp-btn fp-btn-sm <?= $aiEnabled ? 'fp-btn-secondary' : 'fp-btn-primary' ?>"
                                    >
                                        <?= $aiEnabled ? 'Quitar acceso IA' : 'Permitir acceso IA' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
