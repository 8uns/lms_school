<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

class CsrfMiddleware implements Middleware
{
    public function __construct(array $args = [])
    {
    }

    public function before(): void
    {
        $request = new Request();
        $token = $request->post('_csrf_token') ?? $request->header('X-CSRF-Token');

        if (!Session::verifyCsrf(is_string($token) ? $token : null)) {
            if ($request->isAjax()) {
                Response::json([
                    'status' => 'error',
                    'message' => 'Sesi keamanan (CSRF token) tidak valid atau kedaluwarsa. Muat ulang halaman lalu coba lagi.',
                ], 419);
            }

            http_response_code(419);
            View::renderPage('errors/403');
            exit;
        }
    }
}
