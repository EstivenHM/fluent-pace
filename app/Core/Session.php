<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const FLASH_KEY = '_flash_messages';
    private const USER_KEY = '_auth_user';
    private static array $lastConfig = [];

    public static function start(array $config = []): void
    {
        if ($config !== []) {
            self::$lastConfig = $config;
        } else {
            $config = self::$lastConfig;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionName = (string) ($config['name'] ?? 'fluent_pace_session');
        $lifetime = (int) ($config['lifetime'] ?? 7200);
        $sameSite = (string) ($config['samesite'] ?? 'Lax');
        $isHttps = self::isHttpsRequest();

        session_name($sessionName);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);

        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();
    }

    public static function flash(string $type, string $message): void
    {
        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        $messages[] = ['type' => $type, 'message' => $message];
        $_SESSION[self::FLASH_KEY] = $messages;
    }

    /**
     * @return array<int, array{type: string, message: string}>
     */
    public static function consumeFlashes(): array
    {
        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);

        return is_array($messages) ? $messages : [];
    }

    public static function setUser(array $user): void
    {
        $_SESSION[self::USER_KEY] = $user;
    }

    public static function user(): ?array
    {
        $user = $_SESSION[self::USER_KEY] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function userId(): ?int
    {
        $user = self::user();

        return isset($user['id']) ? (int) $user['id'] : null;
    }

    public static function isAuthenticated(): bool
    {
        return self::userId() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();

        return isset($user['role']) && $user['role'] === 'admin';
    }

    private static function isHttpsRequest(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }

        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }

        return isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
    }
}
