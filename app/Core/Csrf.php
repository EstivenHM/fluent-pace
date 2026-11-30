<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        $existing = Session::get(self::SESSION_KEY);
        if (is_string($existing) && strlen($existing) === 64) {
            return $existing;
        }

        $token = bin2hex(random_bytes(32));
        Session::set(self::SESSION_KEY, $token);

        return $token;
    }

    public static function validate(?string $providedToken): bool
    {
        $storedToken = Session::get(self::SESSION_KEY);
        if (!is_string($storedToken) || !is_string($providedToken) || $providedToken === '') {
            return false;
        }

        return hash_equals($storedToken, $providedToken);
    }

    public static function field(): string
    {
        $token = View::e(self::token());

        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    public static function metaTag(): string
    {
        $token = View::e(self::token());

        return '<meta name="csrf-token" content="' . $token . '">';
    }
}
