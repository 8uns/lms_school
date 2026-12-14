<?php

declare(strict_types=1);

namespace Config;

class App
{
    public static function get(): array
    {
        return [
            'name' => $_ENV['APP_NAME'] ?? 'LMS SMP N 1 Halbar',
            'base_url' => $_ENV['APP_URL'] ?? '',
            'env' => $_ENV['APP_ENV'] ?? 'production',
            'timezone' => 'Asia/Jayapura',
        ];
    }
}
