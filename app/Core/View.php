<?php

declare(strict_types=1);

namespace App\Core;

class View
{
    public static function render(string $view, array $data = []): void
    {
        $normalizedView = ltrim($view, '/');
        $viewFile = __DIR__ . '/../View/' . $normalizedView . '.php';

        if (!is_file($viewFile)) {
            throw new \RuntimeException("File view tidak ditemukan: {$normalizedView}");
        }

        extract($data, EXTR_SKIP);
        require $viewFile;
    }

    public static function renderPage(string $view, array $data = []): void
    {
        self::render('layouts/header');
        self::render($view, $data);
        self::render('layouts/footer');
    }
}
