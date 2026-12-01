<?php

namespace App\Controllers\Siswa;

use App\Core\Controller;
use App\Core\Session;
use App\Models\StudentclassesModel;
use App\Models\AcademicyearsModel;
use App\Models\UserModel;
use Config\Sidebar;

class SiswaDashboardController extends Controller
{
    private StudentclassesModel $studentclassesModel;
    private AcademicyearsModel $academicYearsModel;
    private UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->studentclassesModel = new StudentclassesModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->userModel = new UserModel();
    }

    public function index(): void
    {
        $data['page'] = 'Dashboard';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['activeYear'] = $this->academicYearsModel->getActiveAcademicYears();
        $data['student_classes'] = $this->studentclassesModel->getStudentInClassroom(0, 0);
        $this->renderDashboard('/siswa/dashboard', $data);
    }

    public function materi(): void
    {
        $data['page'] = 'Materi Pembelajaran';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['activeYear'] = $this->academicYearsModel->getActiveAcademicYears();
        $data['materials'] = [];
        $this->renderDashboard('/siswa/materi', $data);
    }

    public function diskusi(): void
    {
        $data['page'] = 'Diskusi Saya';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['activeYear'] = $this->academicYearsModel->getActiveAcademicYears();
        $data['discussions'] = [];
        $this->renderDashboard('/siswa/diskusi', $data);
    }

    public function assessment(): void
    {
        $data['page'] = 'Daftar Ujian Aktif';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['activeYear'] = $this->academicYearsModel->getActiveAcademicYears();
        $data['assessments'] = [];
        $this->renderDashboard('/siswa/assessment', $data);
    }

    public function riwayat(): void
    {
        $data['page'] = 'Riwayat Ujian';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['activeYear'] = $this->academicYearsModel->getActiveAcademicYears();
        $data['history'] = [];
        $this->renderDashboard('/siswa/riwayat', $data);
    }

    public function nilai(): void
    {
        $data['page'] = 'Lihat Nilai';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['activeYear'] = $this->academicYearsModel->getActiveAcademicYears();
        $data['grades'] = [];
        $this->renderDashboard('/siswa/nilai', $data);
    }
}
