<?php

declare(strict_types=1);

namespace App\Core;

class Request
{
    /**
     * Mengambil data $_POST apa adanya (escaping dilakukan saat output di View, bukan saat input).
     */
    public function post(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $_POST;
        }
        return $_POST[$key] ?? $default;
    }

    public function postString(string $key, string $default = ''): string
    {
        $val = $_POST[$key] ?? $default;
        return is_string($val) ? trim($val) : $default;
    }

    public function postInt(string $key, int $default = 0): int
    {
        $val = $_POST[$key] ?? null;
        return is_numeric($val) ? (int) $val : $default;
    }

    public function get(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $_GET;
        }
        return $_GET[$key] ?? $default;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$key]) && is_string($_SERVER[$key]) ? $_SERVER[$key] : null;
    }

    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public function isAjax(): bool
    {
        $requestedWith = $this->header('X-Requested-With');
        $accept = $this->header('Accept') ?? '';
        return (is_string($requestedWith) && strtolower($requestedWith) === 'xmlhttprequest')
            || str_contains($accept, 'application/json');
    }
}
