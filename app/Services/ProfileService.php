<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\UserRepository;

final class ProfileService
{
    public const ALLOWED_LEVELS = ['A1', 'A2', 'B1', 'B2'];

    private UserRepository $users;

    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    /**
     * @return array{user: array<string, mixed>, stats: array<string, mixed>}|null
     */
    public function getProfileData(int $userId): ?array
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            return null;
        }

        $safeUser = [
            'id' => (int) $user['id'],
            'display_name' => (string) $user['display_name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'current_level' => (string) $user['current_level'],
            'created_at' => (string) $user['created_at'],
        ];

        Session::setUser([
            'id' => $safeUser['id'],
            'display_name' => $safeUser['display_name'],
            'email' => $safeUser['email'],
            'role' => $safeUser['role'],
            'current_level' => $safeUser['current_level'],
        ]);

        return [
            'user' => $safeUser,
            'stats' => $this->users->getProfileStats($userId),
        ];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function updatePreferences(int $userId, string $displayName, string $currentLevel): array
    {
        $cleanName = trim($displayName);
        $level = strtoupper(trim($currentLevel));

        if (mb_strlen($cleanName) < 2 || mb_strlen($cleanName) > 80) {
            return ['ok' => false, 'error' => 'El nombre debe tener entre 2 y 80 caracteres.'];
        }

        if (!in_array($level, self::ALLOWED_LEVELS, true)) {
            return ['ok' => false, 'error' => 'Selecciona un nivel CEFR válido (A1–B2).'];
        }

        $this->users->updateProfilePreferences($userId, $cleanName, $level);

        $sessionUser = Session::user() ?? [];
        $sessionUser['display_name'] = $cleanName;
        $sessionUser['current_level'] = $level;
        Session::setUser($sessionUser);

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $confirmPassword
    ): array {
        $user = $this->users->findById($userId);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Usuario no encontrado.'];
        }

        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'La contraseña actual es incorrecta.'];
        }

        if (strlen($newPassword) < 8 || strlen($newPassword) > 128) {
            return ['ok' => false, 'error' => 'La nueva contraseña debe tener entre 8 y 128 caracteres.'];
        }

        if (!hash_equals($newPassword, $confirmPassword)) {
            return ['ok' => false, 'error' => 'La confirmación de la nueva contraseña no coincide.'];
        }

        if (hash_equals($currentPassword, $newPassword)) {
            return ['ok' => false, 'error' => 'La nueva contraseña debe ser diferente a la actual.'];
        }

        $this->users->updatePasswordHash($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        Session::regenerate();

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function deleteAccount(int $userId, string $currentPassword, string $confirmWord): array
    {
        if (strtoupper(trim($confirmWord)) !== 'ELIMINAR') {
            return ['ok' => false, 'error' => 'Escribe exactamente ELIMINAR para confirmar el borrado permanente.'];
        }

        $user = $this->users->findById($userId);
        if ($user === null) {
            return ['ok' => false, 'error' => 'Usuario no encontrado.'];
        }

        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'La contraseña actual es incorrecta. No se eliminó la cuenta.'];
        }

        if (!$this->users->deleteById($userId)) {
            return ['ok' => false, 'error' => 'No se pudo eliminar la cuenta. Inténtalo de nuevo.'];
        }

        Session::destroy();

        return ['ok' => true];
    }
}
