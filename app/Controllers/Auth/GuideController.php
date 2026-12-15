<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Controller;
use App\Core\Session;
use App\Core\View;
use Config\Sidebar;

class GuideController extends Controller
{
    private const ALLOWED_ROLES = ['Admin', 'Guru', 'Siswa'];

    public function index(): void
    {
        $role = (string) Session::get('role', '');
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            http_response_code(403);
            View::renderPage('errors/403');
            exit;
        }

        $jsonPath = dirname(__DIR__, 3) . '/config/guides.json';
        $payload = [];
        if (is_file($jsonPath)) {
            $raw = file_get_contents($jsonPath);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $payload = $decoded;
                }
            }
        }

        $roleGuide = is_array($payload['roles'][$role] ?? null)
            ? $payload['roles'][$role]
            : ['title' => 'Panduan Penggunaan', 'subtitle' => '', 'icon' => 'ri-book-open-line', 'sections' => [], 'faq' => []];
        $commonGuide = is_array($payload['common'] ?? null)
            ? $payload['common']
            : ['title' => 'Panduan Umum', 'subtitle' => '', 'sections' => []];

        $data = [
            'page' => 'Panduan Penggunaan',
            'subpage' => false,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'updated_at' => (string) ($payload['updated_at'] ?? '-'),
            'timezone_note' => (string) ($payload['timezone_note'] ?? ''),
            'role_guide' => $roleGuide,
            'common_guide' => $commonGuide,
        ];

        $this->renderDashboard('layouts/panduan', $data);
    }
}
