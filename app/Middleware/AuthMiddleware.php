<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware
{
    public function handle(Request $request): bool
    {
        if (Session::isAuthenticated()) {
            return true;
        }

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => 'Debes iniciar sesión para continuar.',
            ], 401);
            return false;
        }

        Session::flash('info', 'Inicia sesión para acceder a esa sección.');
        Response::redirect('/login');

        return false;
    }
}
