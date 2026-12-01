<?php

namespace App\Controllers\Guru;

use App\Core\Controller;
use Config\Sidebar;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Services\StudentclassesService;
use App\Services\QuestionBankService;

class GuruBanksoalController extends Controller
{
    private QuestionBankService $question_bank_service;
    private AcademicyearsModel $academicYearsModel;
    private StudentclassesService $studentclassesService;

    public function __construct()
    {
        parent::__construct();
        $this->question_bank_service = new QuestionBankService;
        $this->academicYearsModel = new AcademicyearsModel();
        $this->studentclassesService = new StudentclassesService();

    }
    public function index($academic_year_id = NULL): void
    {
        $data['page'] = 'Bank Soal';
        $data['subpage'] = false;
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];

        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['academic_year_id'] = $this->studentclassesService->getAcademicyearId($academic_year_id);

        $data['question_subject'] = $this->question_bank_service->getTeacherQuestionStats($academic_year_id);

        $this->renderDashboard('/guru/bank-soal', $data);
    }

    public function getQuestionsBySubjectClassAcademicYear(int $subject_id, int $classroom_id, int $academic_year_id): void
    {
        $data['page'] = 'Bank Soal';
        $data['subpage'] = 'Kelola Soal';
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['academic_year_id'] = $academic_year_id;
        $data['subject_id'] = $subject_id;
        $data['classroom_id'] = $classroom_id;
        $data['questions'] = $this->question_bank_service->getQuestionsBySubjectClassAcademicYear($subject_id, $classroom_id, $academic_year_id);

        $ay_label = '';
        if (!empty($data['academic_years'])) {
            foreach ($data['academic_years'] as $ay) {
                if ((int)$ay['id'] === (int)$academic_year_id) {
                    $ay_label = $ay['year_name'] . ' - ' . $ay['semester'];
                    break;
                }
            }
        }
        $data['ay_label'] = $ay_label;

        $this->renderDashboard('/guru/bank-soal-detail', $data);
    }

}
