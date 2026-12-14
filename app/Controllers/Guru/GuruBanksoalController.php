<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Controller;
use App\Core\Session;
use App\Core\View;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Services\QuestionBankService;
use App\Services\StudentclassesService;
use Config\Sidebar;

class GuruBanksoalController extends Controller
{
    private QuestionBankService $questionBankService;
    private AcademicyearsModel $academicYearsModel;
    private StudentclassesService $studentclassesService;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->questionBankService = new QuestionBankService();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->studentclassesService = new StudentclassesService();
        $this->accessLogModel = new AccessLogModel();
    }

    public function index(mixed $academic_year_id = null): void
    {
        $role = (string) Session::get('role', '');
        $teacherId = (int) Session::get('user_id', 0);
        $resolvedAyId = $this->studentclassesService->getAcademicyearId($academic_year_id);

        $data['page'] = 'Bank Soal';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['academic_year_id'] = $resolvedAyId;
        $data['question_subject'] = $this->questionBankService->getTeacherQuestionStats($resolvedAyId, $teacherId);

        $this->renderDashboard('guru/bank-soal', $data);
    }

    public function getQuestionsBySubjectClassAcademicYear(string $subject_id, string $classroom_id, string $academic_year_id): void
    {
        $subjectId = (int) $subject_id;
        $classroomId = (int) $classroom_id;
        $academicYearId = (int) $academic_year_id;
        $teacherId = (int) Session::get('user_id', 0);

        // Cegah IDOR: pastikan guru memang memiliki penugasan untuk kombinasi mapel/kelas/TA ini
        if (!$this->questionBankService->teacherOwnsAssignment($teacherId, $subjectId, $classroomId, $academicYearId)) {
            http_response_code(403);
            View::renderPage('errors/403');
            exit;
        }

        $role = (string) Session::get('role', '');
        $data['page'] = 'Bank Soal';
        $data['subpage'] = 'Kelola Soal';
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['academic_year_id'] = $academicYearId;
        $data['subject_id'] = $subjectId;
        $data['classroom_id'] = $classroomId;
        $data['questions'] = $this->questionBankService->getQuestionsBySubjectClassAcademicYear(
            $subjectId,
            $classroomId,
            $academicYearId,
            $teacherId
        );

        $ayLabel = '';
        foreach ($data['academic_years'] as $ay) {
            if ((int) $ay['id'] === $academicYearId) {
                $ayLabel = $ay['year_name'] . ' - ' . $ay['semester'];
                break;
            }
        }
        $data['ay_label'] = $ayLabel;

        $this->renderDashboard('guru/bank-soal-detail', $data);
    }

    public function store(): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $subjectId = $this->request->postInt('subject_id');
        $classroomId = $this->request->postInt('class_id');
        $academicYearId = $this->request->postInt('academic_year_id');

        $result = $this->questionBankService->storeQuestion($teacherId, [
            'subject_id' => $subjectId,
            'classroom_id' => $classroomId,
            'academic_year_id' => $academicYearId,
            'question_type' => $this->request->postString('question_type'),
            'question_text' => (string) ($this->request->post('question_text') ?? ''),
            'option_a' => (string) ($this->request->post('option_A') ?? ''),
            'option_b' => (string) ($this->request->post('option_B') ?? ''),
            'option_c' => (string) ($this->request->post('option_C') ?? ''),
            'option_d' => (string) ($this->request->post('option_D') ?? ''),
            'option_e' => (string) ($this->request->post('option_E') ?? ''),
            'correct_answer' => $this->request->postString('correct_answer'),
        ]);

        if ($result['success']) {
            $this->accessLogModel->record(
                $teacherId,
                "Menambah butir soal (Mapel #{$subjectId}, Kelas #{$classroomId}, TA #{$academicYearId})"
            );
            Session::setFlash('success_message', $result['message']);
        } else {
            Session::setFlash('error_message', $result['message']);
        }

        if ($subjectId > 0 && $classroomId > 0 && $academicYearId > 0) {
            $this->redirect("/guru/bank-soal/subject/{$subjectId}/class/{$classroomId}/ay/{$academicYearId}");
        }
        $this->redirect('/guru/bank-soal');
    }
}
