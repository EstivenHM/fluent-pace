<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\UserRepository;

final class AdminMiddleware
{
    public function handle(Request $request): bool
    {
        if (!Session::isAuthenticated()) {
            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => 'Debes iniciar sesión para continuar.',
                ], 401);
                return false;
            }

            Session::flash('info', 'Inicia sesión para acceder al panel de administración.');
            Response::redirect('/login');
            return false;
        }

        $userId = (int) Session::userId();
        $user = (new UserRepository())->findById($userId);

        if ($user === null) {
            Session::destroy();
            if ($request->wantsJson()) {
                Response::json(['ok' => false, 'error' => 'Sesión no válida.'], 401);
                return false;
            }
            Response::redirect('/login');
            return false;
        }

        Session::setUser([
            'id' => (int) $user['id'],
            'display_name' => (string) $user['display_name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'current_level' => (string) $user['current_level'],
        ]);

        if ((string) $user['role'] !== 'admin') {
            if ($request->wantsJson()) {
                Response::json([
                    'ok' => false,
                    'error' => 'Acceso restringido a administradores.',
                ], 403);
                return false;
            }

            View::render('errors/403', [
                'pageTitle' => 'Acceso denegado',
                'errorMessage' => 'Esta sección es exclusiva para administradores.',
            ], 'layouts/main', 403);

            return false;
        }

        return true;
    }
}
