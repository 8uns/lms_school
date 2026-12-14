<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Middleware;
use App\Core\Session;
use App\Core\View;

class RoleMiddleware implements Middleware
{
    private array $allowedRoles;

    public function __construct(array $roles = [])
    {
        $this->allowedRoles = array_map('trim', $roles);
    }

    public function before(): void
    {
        $userRole = Session::get('role');

        if (!is_string($userRole) || !in_array($userRole, $this->allowedRoles, true)) {
            http_response_code(403);
            View::renderPage('errors/403');
            exit;
        }
    }
}
