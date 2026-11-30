<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class GuestMiddleware
{
    public function handle(Request $request): bool
    {
        if (!Session::isAuthenticated()) {
            return true;
        }

        Response::redirect('/dashboard');

        return false;
    }
}
