<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\UserRepository;

final class AuthService
{
    public const ALLOWED_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    private UserRepository $users;

    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    /**
     * @return array{ok: bool, error?: string, user?: array<string, mixed>}
     */
    public function register(
        string $displayName,
        string $email,
        string $password,
        string $passwordConfirm,
        string $currentLevel = 'A1'
    ): array {
        $cleanName = trim($displayName);
        $cleanEmail = strtolower(trim($email));
        $level = strtoupper(trim($currentLevel));

        if (!in_array($level, self::ALLOWED_LEVELS, true)) {
            $level = 'A1';
        }

        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 80) {
            return ['ok' => false, 'error' => 'El nombre debe tener entre 2 y 80 caracteres.'];
        }

        if ($cleanEmail === '' || mb_strlen($cleanEmail) > 191 || filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'error' => 'Ingresa un correo electrónico válido.'];
        }

        if (strlen($password) < 8 || strlen($password) > 128) {
            return ['ok' => false, 'error' => 'La contraseña debe tener entre 8 y 128 caracteres.'];
        }

        if (!hash_equals($password, $passwordConfirm)) {
            return ['ok' => false, 'error' => 'Las contraseñas no coinciden.'];
        }

        if ($this->users->findByEmail($cleanEmail) !== null) {
            return ['ok' => false, 'error' => 'Ya existe una cuenta registrada con ese correo electrónico.'];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $userId = $this->users->createWithInitialStreak($cleanName, $cleanEmail, $passwordHash, $level);

        $sessionUser = [
            'id' => $userId,
            'display_name' => $cleanName,
            'email' => $cleanEmail,
            'role' => 'student',
            'current_level' => $level,
        ];

        Session::regenerate();
        Session::setUser($sessionUser);

        return ['ok' => true, 'user' => $sessionUser];
    }

    /**
     * @return array{ok: bool, error?: string, user?: array<string, mixed>}
     */
    public function login(string $email, string $password): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '' || $password === '') {
            return ['ok' => false, 'error' => 'Correo electrónico o contraseña incorrectos.'];
        }

        $user = $this->users->findByEmail($cleanEmail);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Correo electrónico o contraseña incorrectos.'];
        }

        $userId = (int) $user['id'];

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash($userId, password_hash($password, PASSWORD_DEFAULT));
        }

        $this->users->updateLastLogin($userId);

        $sessionUser = [
            'id' => $userId,
            'display_name' => (string) $user['display_name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'current_level' => (string) $user['current_level'],
        ];

        Session::regenerate();
        Session::setUser($sessionUser);

        return ['ok' => true, 'user' => $sessionUser];
    }

    public function logout(): void
    {
        Session::destroy();
    }
}
