<?php

declare(strict_types=1);

namespace App\Controllers\Siswa;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\StudentclassesModel;
use Config\Sidebar;

class SiswaDashboardController extends Controller
{
    private StudentclassesModel $studentclassesModel;
    private AcademicyearsModel $academicYearsModel;

    public function __construct()
    {
        parent::__construct();
        $this->studentclassesModel = new StudentclassesModel();
        $this->academicYearsModel = new AcademicyearsModel();
    }

    private function baseViewData(string $page): array
    {
        $role = (string) Session::get('role', '');
        $activeYear = $this->academicYearsModel->getActiveAcademicYears();
        return [
            'page' => $page,
            'subpage' => false,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'activeYear' => is_array($activeYear) ? $activeYear : null,
        ];
    }

    public function index(): void
    {
        $data = $this->baseViewData('Dashboard');
        $studentId = (int) Session::get('user_id', 0);
        $activeYearId = is_array($data['activeYear']) ? (int) $data['activeYear']['id'] : 0;

        $classroom = ($studentId > 0 && $activeYearId > 0)
            ? $this->studentclassesModel->getStudentClassroom($studentId, $activeYearId)
            : false;

        $data['student_classes'] = is_array($classroom) ? [$classroom] : [];
        $data['materials'] = [];
        $data['assessments'] = [];
        $data['grades'] = [];
        $data['discussions'] = [];

        $this->renderDashboard('siswa/dashboard', $data);
    }

    public function materi(): void
    {
        $data = $this->baseViewData('Materi Pembelajaran');
        $data['materials'] = [];
        $this->renderDashboard('siswa/materi', $data);
    }

    public function diskusi(): void
    {
        $data = $this->baseViewData('Diskusi Saya');
        $data['discussions'] = [];
        $this->renderDashboard('siswa/diskusi', $data);
    }

    public function assessment(): void
    {
        $data = $this->baseViewData('Daftar Ujian Aktif');
        $data['assessments'] = [];
        $this->renderDashboard('siswa/assessment', $data);
    }

    public function riwayat(): void
    {
        $data = $this->baseViewData('Riwayat Ujian');
        $data['history'] = [];
        $this->renderDashboard('siswa/riwayat', $data);
    }

    public function nilai(): void
    {
        $data = $this->baseViewData('Lihat Nilai');
        $data['grades'] = [];
        $this->renderDashboard('siswa/nilai', $data);
    }
}
