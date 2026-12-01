<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\StudentclassesModel;
use App\Models\ClassroomModel;
use App\Models\AcademicyearsModel;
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
        $data['page'] = 'ComingSoon';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = $_SESSION['role'];
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        
        $this->renderDashboard('/layouts/comingsoon', $data);
    }

    public function kurikulum(): void
    {
        $data['page'] = 'Kurikulum/RPP';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = $_SESSION['role'];
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['classrooms'] = $this->classroomModel->getClass();
        $data['subjects'] = $this->subjectModel->getSubjects();
        $data['teachers'] = $this->userModel->getGuru();
        $data['academic_year_id'] = $this->academicYearsModel->getActiveId();

        $this->renderDashboard('admin/kurikulum-rpp', $data);
    }

    public function rekap(): void
    {
        $data['page'] = 'Rekapitulasi Data';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = $_SESSION['role'];
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['classrooms'] = $this->classroomModel->getClass();
        $data['subjects'] = $this->subjectModel->getSubjects();
        $data['teachers'] = $this->userModel->getGuru();
        $data['students'] = $this->studentclassesModel->getStudentsByAcademicYear($this->academicYearsModel->getActiveId());
        $data['activeYear'] = $this->academicYearsModel->getActiveAcademicYears();
        $data['totalStudents'] = $this->studentclassesModel->getStudentCountByAcademicYear($this->academicYearsModel->getActiveId());
        $data['totalTeachers'] = count($this->userModel->getGuru());
        $data['totalClassrooms'] = $this->classroomModel->countClassrooms();
        $data['totalSubjects'] = $this->subjectModel->countSubjects();
        $data['classVII'] = $this->studentclassesModel->getActiveStudentsByGrade('VII', $this->academicYearsModel->getActiveId());
        $data['classVIII'] = $this->studentclassesModel->getActiveStudentsByGrade('VIII', $this->academicYearsModel->getActiveId());
        $data['classIX'] = $this->studentclassesModel->getActiveStudentsByGrade('IX', $this->academicYearsModel->getActiveId());

        $this->renderDashboard('admin/rekap-data', $data);
    }

    
}
