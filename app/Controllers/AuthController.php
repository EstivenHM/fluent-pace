<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Feature;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;

final class AuthController
{
    private const OLD_LOGIN_KEY = '_old_login_email';
    private const OLD_REGISTER_KEY = '_old_register';

    private AuthService $authService;

    public function __construct(?AuthService $authService = null)
    {
        $this->authService = $authService ?? new AuthService();
    }

    public function showLogin(Request $request): void
    {
        $oldEmail = (string) Session::get(self::OLD_LOGIN_KEY, '');
        Session::remove(self::OLD_LOGIN_KEY);

        View::render('auth/login', [
            'pageTitle' => 'Iniciar sesión',
            'oldEmail' => $oldEmail,
        ]);
    }

    public function login(Request $request): void
    {
        $email = (string) $request->input('email', '');
        $password = (string) $request->input('password', '');

        $result = $this->authService->login($email, $password);
        if (!$result['ok']) {
            Session::set(self::OLD_LOGIN_KEY, trim($email));
            Session::flash('error', (string) ($result['error'] ?? 'No se pudo iniciar sesión.'));
            Response::redirect('/login');
            return;
        }

        Session::flash('success', '¡Bienvenido de nuevo!');
        Response::redirect('/dashboard');
    }

    public function showRegister(Request $request): void
    {
        $old = Session::get(self::OLD_REGISTER_KEY, []);
        Session::remove(self::OLD_REGISTER_KEY);

        View::render('auth/register', [
            'pageTitle' => 'Crear cuenta gratis',
            'old' => is_array($old) ? $old : [],
            'levels' => AuthService::ALLOWED_LEVELS,
        ]);
    }

    public function register(Request $request): void
    {
        $displayName = (string) $request->input('display_name', '');
        $email = (string) $request->input('email', '');
        $password = (string) $request->input('password', '');
        $passwordConfirm = (string) $request->input('password_confirm', '');
        $currentLevel = (string) $request->input('current_level', 'A1');

        $result = $this->authService->register(
            $displayName,
            $email,
            $password,
            $passwordConfirm,
            $currentLevel
        );

        if (!$result['ok']) {
            Session::set(self::OLD_REGISTER_KEY, [
                'display_name' => trim($displayName),
                'email' => trim($email),
                'current_level' => strtoupper(trim($currentLevel)),
            ]);
            Session::flash('error', (string) ($result['error'] ?? 'No se pudo crear la cuenta.'));
            Response::redirect('/register');
            return;
        }

        Session::flash('success', '¡Cuenta creada! Bienvenido a Fluent Pace.');
        if (Feature::enabled('placement_test')) {
            Response::redirect('/placement');
            return;
        }
        Response::redirect('/dashboard');
    }

    public function logout(Request $request): void
    {
        $this->authService->logout();
        Session::start();
        Session::flash('info', 'Has cerrado sesión correctamente.');
        Response::redirect('/');
    }
}
