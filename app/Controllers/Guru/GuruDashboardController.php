<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use Config\Sidebar;

class GuruDashboardController extends Controller
{
    private AcademicyearsModel $academicYearsModel;

    public function __construct()
    {
        parent::__construct();
        $this->academicYearsModel = new AcademicyearsModel();
    }

    private function baseViewData(string $page): array
    {
        $role = (string) Session::get('role', '');
        return [
            'page' => $page,
            'subpage' => false,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'activeYear' => $this->academicYearsModel->getActiveAcademicYears(),
        ];
    }

    public function index(): void
    {
        $this->renderDashboard('guru/dashboard', $this->baseViewData('Dashboard'));
    }

    public function asesmen(): void
    {
        $this->renderDashboard('guru/daftar-asesmen', $this->baseViewData('Daftar Asesmen'));
    }

    public function monitoring(): void
    {
        $this->renderDashboard('guru/monitoring-ujian', $this->baseViewData('Monitoring Ujian'));
    }

    public function koreksi(): void
    {
        $this->renderDashboard('guru/koreksi-manual', $this->baseViewData('Koreksi Manual'));
    }

    public function nilai(): void
    {
        $this->renderDashboard('guru/daftar-nilai', $this->baseViewData('Daftar Nilai'));
    }

    public function bahanAjar(): void
    {
        $this->renderDashboard('guru/bahan-ajar', $this->baseViewData('Bahan Ajar'));
    }

    public function diskusiMateri(): void
    {
        $this->renderDashboard('guru/diskusi-materi', $this->baseViewData('Diskusi Materi'));
    }

    public function aksesPerencanaan(): void
    {
        $this->renderDashboard('guru/akses-perencanaan', $this->baseViewData('Akses Perencanaan'));
    }
}
