<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Helper;
use App\Core\Middleware;
use App\Core\Router;
use App\Core\Session;

class AuthMiddleware implements Middleware
{
    public function __construct(array $args = [])
    {
    }

    public function before(): void
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            Helper::redirect('/login');
        }

        // Paksa pengguna yang belum mengganti password default agar ke /reset-password
        $mustReset = (int) Session::get('must_reset_password', 0);
        if ($mustReset === 1) {
            $currentPath = Router::currentPath();
            if ($currentPath !== '/reset-password' && $currentPath !== '/logout') {
                Helper::redirect('/reset-password');
            }
        }
    }
}
