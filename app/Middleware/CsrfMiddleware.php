<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

final class CsrfMiddleware
{
    public function handle(Request $request): bool
    {
        $method = $request->method();
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return true;
        }

        if (Csrf::validate($request->csrfToken())) {
            return true;
        }

        if ($request->wantsJson()) {
            Response::json([
                'ok' => false,
                'error' => 'Token CSRF inválido o expirado. Recarga la página e inténtalo de nuevo.',
            ], 403);
            return false;
        }

        View::render('errors/403', [
            'pageTitle' => 'Acceso denegado',
            'errorMessage' => 'Tu sesión de seguridad expiró o el token CSRF no es válido.',
        ], 'layouts/main', 403);

        return false;
    }
}
