<?php

declare(strict_types=1);

use App\Core\Helper;
use App\Core\Session;

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        return Helper::baseUrl($path);
    }
}

if (!function_exists('get_flash')) {
    function get_flash(string $key = ''): ?string
    {
        return Session::getFlash($key);
    }
}

if (!function_exists('e')) {
    /**
     * Escape output HTML secara aman sesuai standar UTF-8.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('js_attr')) {
    /**
     * Encode nilai PHP ke literal JSON yang aman dipakai di dalam atribut HTML bertanda kutip ganda (Alpine.js).
     */
    function js_attr(mixed $value): string
    {
        $json = json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
        );
        return htmlspecialchars($json !== false ? $json : 'null', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(Session::csrfToken()) . '">';
    }
}

if (!function_exists('app_name')) {
    function app_name(): string
    {
        return (string) (\Config\App::get()['name'] ?? 'LMS Sekolah');
    }
}

if (!function_exists('school_name')) {
    function school_name(): string
    {
        return (string) (\Config\App::get()['school_name'] ?? 'Sekolah');
    }
}

if (!function_exists('school_short_name')) {
    function school_short_name(): string
    {
        return (string) (\Config\App::get()['short_name'] ?? 'Sekolah');
    }
}

if (!function_exists('dd')) {
    function dd(mixed $data): void
    {
        if (($_ENV['APP_ENV'] ?? 'production') === 'production') {
            return;
        }
        echo "<pre style='background: #222; color: #5ef764; padding: 20px; border-radius: 5px;'>";
        var_dump($data);
        echo "</pre>";
        die();
    }
}
