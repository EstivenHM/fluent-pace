<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AiAccess;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\UserRepository;
use Throwable;

final class AdminUserController
{
    private UserRepository $users;

    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    public function index(Request $request): void
    {
        $search = trim((string) $request->query('q', ''));
        $migrationMissing = false;
        $rows = [];

        try {
            $rows = $this->users->findAllForAdmin($search !== '' ? $search : null);
        } catch (Throwable $exception) {
            $migrationMissing = true;
        }

        $enabledCount = 0;
        foreach ($rows as $row) {
            if ((int) ($row['ai_access_enabled'] ?? 0) === 1) {
                $enabledCount++;
            }
        }

        View::render('admin/users_index', [
            'pageTitle' => 'Usuarios y acceso IA',
            'users' => $rows,
            'search' => $search,
            'enabledCount' => $enabledCount,
            'totalCount' => count($rows),
            'proxyConfigured' => AiAccess::isProxyConfigured(),
            'proxyUrl' => AiAccess::proxyUrl(),
            'migrationMissing' => $migrationMissing,
        ], 'layouts/admin');
    }

    public function toggleAi(Request $request, string $id): void
    {
        if (!ctype_digit($id) || (int) $id <= 0) {
            Session::flash('error', 'Usuario inválido.');
            Response::redirect(View::url('/admin/users'));
        }

        $userId = (int) $id;
        $user = $this->users->findById($userId);
        if ($user === null) {
            Session::flash('error', 'Usuario no encontrado.');
            Response::redirect(View::url('/admin/users'));
        }

        $currentlyEnabled = $this->users->hasAiAccess($userId);
        $nextState = !$currentlyEnabled;

        try {
            $this->users->setAiAccess($userId, $nextState);
            $name = (string) ($user['display_name'] ?? 'El usuario');
            Session::flash(
                'success',
                $nextState
                    ? 'Acceso IA activado para ' . $name . '.'
                    : 'Acceso IA desactivado para ' . $name . '.'
            );
        } catch (Throwable $exception) {
            Session::flash('error', 'No se pudo actualizar el acceso IA. Verifica haber importado database/migrations/009_users_ai_access.sql.');
        }

        $search = trim((string) $request->input('q', ''));
        $redirect = '/admin/users' . ($search !== '' ? ('?q=' . rawurlencode($search)) : '');
        Response::redirect(View::url($redirect));
    }
}
