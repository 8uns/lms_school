<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\ClassroomModel;
use App\Models\StudentclassesModel;
use App\Models\SubjectModel;
use App\Models\UserModel;
use Config\Sidebar;

class ComingSoonController extends Controller
{
    private StudentclassesModel $studentclassesModel;
    private ClassroomModel $classroomModel;
    private AcademicyearsModel $academicYearsModel;
    private SubjectModel $subjectModel;
    private UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->studentclassesModel = new StudentclassesModel();
        $this->classroomModel = new ClassroomModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->subjectModel = new SubjectModel();
        $this->userModel = new UserModel();
    }

    public function index(): void
    {
        $role = (string) Session::get('role', '');
        $data['page'] = 'ComingSoon';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];

        $this->renderDashboard('layouts/comingsoon', $data);
    }

    public function kurikulum(): void
    {
        $role = (string) Session::get('role', '');
        $activeYear = $this->academicYearsModel->getActiveAcademicYears();

        $data['page'] = 'Kurikulum/RPP';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['classrooms'] = $this->classroomModel->getClass();
        $data['subjects'] = $this->subjectModel->getSubjects();
        $data['teachers'] = $this->userModel->getGuru();
        $data['academic_year_id'] = is_array($activeYear) ? (int) $activeYear['id'] : 0;
        $data['ay_label'] = is_array($activeYear) ? ($activeYear['year_name'] . ' - ' . $activeYear['semester']) : '';
        $data['rpps'] = [];

        $this->renderDashboard('admin/kurikulum-rpp', $data);
    }

    public function rekap(): void
    {
        $role = (string) Session::get('role', '');
        $activeYear = $this->academicYearsModel->getActiveAcademicYears();
        $activeYearId = is_array($activeYear) ? (int) $activeYear['id'] : 0;

        $data['page'] = 'Rekapitulasi Data';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['classrooms'] = $this->classroomModel->getClass();
        $data['subjects'] = $this->subjectModel->getSubjects();
        $data['teachers'] = $this->userModel->getGuru();
        $data['activeYear'] = $activeYear;
        $data['students'] = $activeYearId > 0 ? $this->studentclassesModel->getStudentsByAcademicYear($activeYearId) : [];
        $data['totalStudents'] = $activeYearId > 0 ? $this->studentclassesModel->getStudentCountByAcademicYear($activeYearId) : 0;
        $data['totalTeachers'] = $this->userModel->countUsersByRole('Guru');
        $data['totalClassrooms'] = $this->classroomModel->countClassrooms();
        $data['totalSubjects'] = $this->subjectModel->countSubjects();
        $data['classVII'] = $activeYearId > 0 ? $this->studentclassesModel->getActiveStudentsByGrade('VII', $activeYearId) : 0;
        $data['classVIII'] = $activeYearId > 0 ? $this->studentclassesModel->getActiveStudentsByGrade('VIII', $activeYearId) : 0;
        $data['classIX'] = $activeYearId > 0 ? $this->studentclassesModel->getActiveStudentsByGrade('IX', $activeYearId) : 0;

        $this->renderDashboard('admin/rekap-data', $data);
    }
}
