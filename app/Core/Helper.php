<?php

declare(strict_types=1);

namespace App\Core;

use Config\App;

class Helper
{
    /**
     * Menghasilkan base URL aplikasi dengan validasi host dan deteksi HTTPS di balik reverse proxy.
     */
    public static function baseUrl(string $path = ''): string
    {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        );
        $protocol = $isHttps ? 'https' : 'http';

        $rawHost = $_SERVER['HTTP_HOST'] ?? '';
        if (is_string($rawHost) && preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $rawHost)) {
            $host = $rawHost;
            $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $baseUrl = $protocol . '://' . $host . ($script === '/' ? '' : rtrim($script, '/'));
        } else {
            $configured = (string) (App::get()['base_url'] ?? '');
            $baseUrl = rtrim($configured, '/');
        }

        if ($path === '') {
            return rtrim($baseUrl, '/');
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    public static function formatRupiah(int $angka): string
    {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }

    public static function redirect(string $url): never
    {
        // Cegah open redirect ke domain eksternal
        if (preg_match('#^https?://#i', $url) || str_starts_with($url, '//')) {
            $url = '/';
        }
        header('Location: ' . self::baseUrl($url));
        exit;
    }

    public static function jsonFormat(mixed $data, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
