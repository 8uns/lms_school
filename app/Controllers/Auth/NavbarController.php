<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\NavbarModel;
use Config\Sidebar;

class NavbarController extends Controller
{
    private NavbarModel $navbarModel;
    private AcademicyearsModel $academicYearsModel;

    public function __construct()
    {
        parent::__construct();
        $this->navbarModel = new NavbarModel();
        $this->academicYearsModel = new AcademicyearsModel();
    }

    /**
     * Endpoint JSON ringan untuk dropdown Notifikasi pada header navbar (lazy-load).
     */
    public function notifications(): void
    {
        $role = (string) Session::get('role', '');
        $userId = (int) Session::get('user_id', 0);
        // Lepas kunci sesi segera agar tidak menghambat request paralel pengguna
        Session::writeClose();

        $activeYearId = $this->academicYearsModel->getActiveId();
        $rawItems = $this->navbarModel->getNotificationsForRole($role, $userId, $activeYearId);
        $items = array_map(static function (array $it): array {
            return [
                'title' => (string) $it['title'],
                'subtitle' => (string) $it['subtitle'],
                'url' => base_url((string) $it['url']),
                'icon' => (string) $it['icon'],
                'tone' => (string) $it['tone'],
            ];
        }, $rawItems);

        Response::json([
            'status' => 'ok',
            'count' => count($items),
            'items' => $items,
        ]);
    }

    /**
     * Halaman hasil pencarian cepat lintas modul sesuai hak akses role.
     */
    public function search(): void
    {
        $role = (string) Session::get('role', '');
        $userId = (int) Session::get('user_id', 0);
        $query = trim((string) $this->request->get('q', ''));
        $activeYearId = $this->academicYearsModel->getActiveId();

        // Filter juga menu sidebar milik role agar bisa langsung lompat ke halaman
        $sidebarMenus = Sidebar::get()[$role] ?? [];
        $matchedMenus = [];
        if ($query !== '') {
            $qLower = mb_strtolower($query, 'UTF-8');
            foreach ($sidebarMenus as $item) {
                if (!isset($item['label'], $item['url'])) {
                    continue;
                }
                if (str_contains(mb_strtolower((string) $item['label'], 'UTF-8'), $qLower)) {
                    $matchedMenus[] = [
                        'label' => (string) $item['label'],
                        'url' => (string) $item['url'],
                        'icon' => (string) ($item['icon'] ?? 'ri-arrow-right-line'),
                    ];
                }
            }
        }

        $data = [
            'page' => 'Pencarian',
            'subpage' => false,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => $sidebarMenus,
            'query' => $query,
            'matchedMenus' => $matchedMenus,
            'groups' => $this->navbarModel->searchForRole($role, $userId, $activeYearId, $query),
        ];

        $this->renderDashboard('layouts/pencarian', $data);
    }
}
