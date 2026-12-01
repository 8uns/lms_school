<?php

namespace App\Controllers\Guru;

use App\Core\Controller;
use App\Models\UserModel;
use Config\Sidebar;
use App\Core\Session;


class GuruDashboardController extends Controller
{
    private UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
    }
     public function index(): void
    {
        $data['page'] = 'Dashboard';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderDashboard('/guru/dashboard', $data);
    }

    // Evaluasi & Asesmen
    public function asesmen(): void
    {
        $data['page'] = 'Daftar Asesmen';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderDashboard('/guru/daftar-asesmen', $data);
    }

    public function monitoring(): void
    {
        $data['page'] = 'Monitoring Ujian';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderDashboard('/guru/monitoring-ujian', $data);
    }

    public function koreksi(): void
    {
        $data['page'] = 'Koreksi Manual';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderDashboard('/guru/koreksi-manual', $data);
    }

    public function nilai(): void
    {
        $data['page'] = 'Daftar Nilai';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderDashboard('/guru/daftar-nilai', $data);
    }

    // Materi Belajar
    public function bahanAjar(): void
    {
        $data['page'] = 'Bahan Ajar';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderDashboard('/guru/bahan-ajar', $data);
    }

    public function diskusiMateri(): void
    {
        $data['page'] = 'Diskusi Materi';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderDashboard('/guru/diskusi-materi', $data);
    }

    public function aksesPerencanaan(): void
    {
        $data['page'] = 'Akses Perencanaan';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderDashboard('/guru/akses-perencanaan', $data);
    }
}
