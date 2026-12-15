<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Controller;
use App\Core\Session;
use App\Core\View;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Services\PaginationHelper;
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

        if (!$this->questionBankService->teacherOwnsAssignment($teacherId, $subjectId, $classroomId, $academicYearId)) {
            http_response_code(403);
            View::renderPage('errors/403');
            exit;
        }

        $role = (string) Session::get('role', '');
        $search = trim((string) ($this->request->get('q', '')));
        $filterType = trim((string) ($this->request->get('type', '')));
        if (!in_array($filterType, ['', 'Pilihan Ganda', 'Esai', 'Portofolio', 'Proyek'], true)) {
            $filterType = '';
        }

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $basePath = "/guru/bank-soal/subject/{$subjectId}/class/{$classroomId}/ay/{$academicYearId}";
        $totalFiltered = $this->questionBankService->countQuestionsFiltered(
            $subjectId,
            $classroomId,
            $academicYearId,
            $teacherId,
            $search,
            $filterType
        );
        $pagination = PaginationHelper::build($totalFiltered, $page, 12, $basePath, [
            'q' => $search,
            'type' => $filterType,
        ]);

        $data['page'] = 'Bank Soal';
        $data['subpage'] = 'Kelola Soal';
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['academic_year_id'] = $academicYearId;
        $data['subject_id'] = $subjectId;
        $data['classroom_id'] = $classroomId;
        $data['stats'] = $this->questionBankService->getStatsForSubjectClass($subjectId, $classroomId, $academicYearId, $teacherId);
        $data['questions'] = $this->questionBankService->getQuestionsPaginated(
            $subjectId,
            $classroomId,
            $academicYearId,
            $teacherId,
            $pagination['per_page'],
            $pagination['offset'],
            $search,
            $filterType
        );
        $data['search'] = $search;
        $data['filter_type'] = $filterType;
        $data['pagination'] = $pagination;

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

    private function redirectToDetail(int $subjectId, int $classroomId, int $academicYearId): never
    {
        if ($subjectId > 0 && $classroomId > 0 && $academicYearId > 0) {
            $this->redirect("/guru/bank-soal/subject/{$subjectId}/class/{$classroomId}/ay/{$academicYearId}");
        }
        $this->redirect('/guru/bank-soal');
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

        $this->redirectToDetail($subjectId, $classroomId, $academicYearId);
    }

    public function update(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $questionId = (int) $id;

        $result = $this->questionBankService->updateQuestion($teacherId, $questionId, [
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
            $this->accessLogModel->record($teacherId, "Mengubah butir soal ID #{$questionId}");
            Session::setFlash('success_message', $result['message']);
        } else {
            Session::setFlash('error_message', $result['message']);
        }

        $q = $result['question'];
        $this->redirectToDetail(
            (int) ($q['subject_id'] ?? $this->request->postInt('subject_id')),
            (int) ($q['classroom_id'] ?? $this->request->postInt('class_id')),
            (int) ($q['academic_year_id'] ?? $this->request->postInt('academic_year_id'))
        );
    }

    public function duplicate(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $questionId = (int) $id;

        $result = $this->questionBankService->duplicateQuestion($teacherId, $questionId);
        if ($result['success']) {
            $this->accessLogModel->record($teacherId, "Menyalin butir soal ID #{$questionId}");
            Session::setFlash('success_message', $result['message']);
        } else {
            Session::setFlash('error_message', $result['message']);
        }

        $q = $result['question'];
        $this->redirectToDetail(
            (int) ($q['subject_id'] ?? 0),
            (int) ($q['classroom_id'] ?? 0),
            (int) ($q['academic_year_id'] ?? 0)
        );
    }

    public function delete(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $questionId = (int) $id;

        $result = $this->questionBankService->deleteQuestion($teacherId, $questionId);
        if ($result['success']) {
            $this->accessLogModel->record($teacherId, "Menghapus butir soal ID #{$questionId}");
            Session::setFlash('success_message', $result['message']);
        } else {
            Session::setFlash('error_message', $result['message']);
        }

        $q = $result['question'];
        $this->redirectToDetail(
            (int) ($q['subject_id'] ?? 0),
            (int) ($q['classroom_id'] ?? 0),
            (int) ($q['academic_year_id'] ?? 0)
        );
    }
}
