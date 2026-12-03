<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $basePath;
    private ?array $jsonBody = null;
    private bool $jsonParsed = false;

    public function __construct(string $configuredBaseUrl = '')
    {
        $this->basePath = $this->resolveBasePath($configuredBaseUrl);
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function method(): string
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if ($method === 'POST') {
            $override = strtoupper((string) ($_POST['_method'] ?? ''));
            if ($override === 'DELETE') {
                return 'DELETE';
            }
        }

        return $method;
    }

    public function path(): string
    {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = (string) parse_url($requestUri, PHP_URL_PATH);

        if ($this->basePath !== '' && str_starts_with($rawPath, $this->basePath)) {
            $rawPath = substr($rawPath, strlen($this->basePath));
        }

        $normalized = '/' . trim($rawPath, '/');

        return $normalized === '//' ? '/' : $normalized;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_POST)) {
            return $_POST[$key];
        }

        $json = $this->json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }

        return $default;
    }

    public function all(): array
    {
        return array_merge($this->json(), $_POST);
    }

    public function json(): array
    {
        if ($this->jsonParsed) {
            return $this->jsonBody ?? [];
        }

        $this->jsonParsed = true;
        $contentType = strtolower((string) $this->header('Content-Type', ''));
        if (!str_contains($contentType, 'application/json')) {
            $this->jsonBody = [];
            return [];
        }

        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            $this->jsonBody = [];
            return [];
        }

        $decoded = json_decode($raw, true);
        $this->jsonBody = is_array($decoded) ? $decoded : [];

        return $this->jsonBody;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $target = strtolower($name);

        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $headerName => $value) {
                if (strtolower((string) $headerName) === $target) {
                    return is_string($value) ? $value : $default;
                }
            }
        }

        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$serverKey])) {
            return (string) $_SERVER[$serverKey];
        }

        if ($target === 'content-type' && isset($_SERVER['CONTENT_TYPE'])) {
            return (string) $_SERVER['CONTENT_TYPE'];
        }

        return $default;
    }

    public function csrfToken(): ?string
    {
        $headerToken = $this->header('X-CSRF-Token');
        if (is_string($headerToken) && $headerToken !== '') {
            return trim($headerToken);
        }

        $inputToken = $this->input('_csrf_token');

        return is_string($inputToken) && $inputToken !== '' ? trim($inputToken) : null;
    }

    public function isApiRequest(): bool
    {
        return str_starts_with($this->path(), '/api/');
    }

    public function wantsJson(): bool
    {
        if ($this->isApiRequest()) {
            return true;
        }

        $accept = strtolower((string) $this->header('Accept', ''));
        $contentType = strtolower((string) $this->header('Content-Type', ''));

        return str_contains($accept, 'application/json') || str_contains($contentType, 'application/json');
    }

    public function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }

        $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        if ($forwardedProto === 'https') {
            return true;
        }

        $cfVisitor = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');
        if ($cfVisitor !== '' && str_contains(strtolower($cfVisitor), '"scheme":"https"')) {
            return true;
        }

        return false;
    }

    public function isLocalHost(): bool
    {
        $rawHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $rawHost) ?? $rawHost;

        return in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true);
    }

    public function httpsUrl(): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
        $host = preg_replace('/[^a-zA-Z0-9\.\-:\[\]]/', '', $host) ?? '';
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        if ($uri === '' || $uri[0] !== '/') {
            $uri = '/' . ltrim($uri, '/');
        }

        return 'https://' . $host . $uri;
    }

    private function resolveBasePath(string $configuredBaseUrl): string
    {
        if ($configuredBaseUrl !== '') {
            $parsedPath = (string) parse_url($configuredBaseUrl, PHP_URL_PATH);
            $trimmed = '/' . trim($parsedPath, '/');
            return $trimmed === '/' ? '' : $trimmed;
        }

        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = str_replace('\\', '/', dirname($scriptName));

        if ($dir === '/' || $dir === '.' || $dir === '') {
            return '';
        }

        return '/' . trim($dir, '/');
    }
}
