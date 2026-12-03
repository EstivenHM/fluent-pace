<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\UserRepository;
use Throwable;

final class AiAccess
{
    /** @var ?array<string, mixed> */
    private static ?array $appConfig = null;

    /** @var array<int, bool> */
    private static array $userCache = [];

    public static function proxyUrl(): string
    {
        $cfg = self::loadAppConfig();
        $url = trim((string) ($cfg['ai_proxy_url'] ?? ''));
        if ($url === '') {
            return '';
        }

        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        return rtrim($url, '/');
    }

    public static function proxySecret(): string
    {
        $cfg = self::loadAppConfig();

        return trim((string) ($cfg['ai_proxy_secret'] ?? ''));
    }

    public static function isProxyConfigured(): bool
    {
        return self::proxyUrl() !== '';
    }

    public static function canUserUseAi(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        // Student self-supplied key mode still works if explicitly enabled
        if (Feature::enabled('student_ai')) {
            return true;
        }

        if (!self::isProxyConfigured()) {
            return false;
        }

        if (!array_key_exists($userId, self::$userCache)) {
            try {
                $repo = new UserRepository();
                self::$userCache[$userId] = $repo->hasAiAccess($userId);
            } catch (Throwable $exception) {
                self::$userCache[$userId] = false;
            }
        }

        return self::$userCache[$userId];
    }

    public static function canCurrentUserUseAi(): bool
    {
        if (!Session::isAuthenticated()) {
            return false;
        }

        return self::canUserUseAi((int) Session::userId());
    }

    public static function issueToken(int $userId, int $ttlSeconds = 3600): string
    {
        $secret = self::proxySecret();
        if ($secret === '' || $userId <= 0) {
            return '';
        }

        $payloadJson = json_encode([
            'uid' => $userId,
            'exp' => time() + max(60, $ttlSeconds),
        ], JSON_UNESCAPED_SLASHES);

        if (!is_string($payloadJson)) {
            return '';
        }

        $payloadB64 = self::base64UrlEncode($payloadJson);
        $sigRaw = hash_hmac('sha256', $payloadB64, $secret, true);
        $sigB64 = self::base64UrlEncode($sigRaw);

        return $payloadB64 . '.' . $sigB64;
    }

    /**
     * @return ?array{proxyUrl: string, token: string}
     */
    public static function currentClientConfig(): ?array
    {
        if (!Session::isAuthenticated() || !self::isProxyConfigured()) {
            return null;
        }

        $userId = (int) Session::userId();
        if (!self::canUserUseAi($userId)) {
            return null;
        }

        return [
            'proxyUrl' => self::proxyUrl(),
            'token' => self::issueToken($userId),
        ];
    }

    public static function reset(): void
    {
        self::$appConfig = null;
        self::$userCache = [];
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadAppConfig(): array
    {
        if (self::$appConfig !== null) {
            return self::$appConfig;
        }

        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        $localPath = $root . '/config/app.php';
        $examplePath = $root . '/config/app.example.php';

        $loaded = [];
        if (is_file($localPath)) {
            $data = require $localPath;
            if (is_array($data)) {
                $loaded = $data;
            }
        } elseif (is_file($examplePath)) {
            $data = require $examplePath;
            if (is_array($data)) {
                $loaded = $data;
            }
        }

        self::$appConfig = $loaded;

        return self::$appConfig;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
