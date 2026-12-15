<?php

declare(strict_types=1);

namespace App\Controllers\Siswa;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Services\ExamService;
use App\Services\PaginationHelper;
use Config\Sidebar;

class SiswaExamController extends Controller
{
    private ExamService $examService;
    private AcademicyearsModel $academicYearsModel;

    public function __construct()
    {
        parent::__construct();
        $this->examService = new ExamService();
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
        $data = $this->baseViewData('Daftar Ujian Aktif');
        $studentId = (int) Session::get('user_id', 0);
        $activeYearId = is_array($data['activeYear']) ? (int) $data['activeYear']['id'] : 0;

        $allAssessments = $this->examService->getAvailableAssessmentsForStudent($studentId, $activeYearId);
        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $pagination = PaginationHelper::build(count($allAssessments), $page, 10, '/siswa/assessment');

        $data['assessments'] = array_slice($allAssessments, $pagination['offset'], $pagination['per_page']);
        $data['total_assessments'] = count($allAssessments);
        $data['pagination'] = $pagination;

        $this->renderDashboard('siswa/assessment', $data);
    }

    public function take(string $assessmentId): void
    {
        $studentId = (int) Session::get('user_id', 0);
        $result = $this->examService->openExamForStudent((int) $assessmentId, $studentId);

        if (!$result['ok']) {
            Session::setFlash('error_message', $result['error'] ?? 'Tidak dapat membuka lembar ujian.');
            $this->redirect('/siswa/assessment');
        }

        $data = [
            'full_name' => (string) Session::get('full_name', ''),
            'assessment' => $result['assessment'],
            'submission' => $result['submission'],
            'questions' => $result['questions'],
            'answers' => $result['answers'],
            'violation_count' => (int) ($result['violation_count'] ?? 0),
            'max_warnings' => (int) ($result['max_warnings'] ?? ExamService::MAX_VIOLATION_WARNINGS),
        ];

        $this->renderPage('siswa/kerjakan-ujian', $data);
    }

    public function reportViolation(string $assessmentId): void
    {
        $studentId = (int) Session::get('user_id', 0);
        Session::writeClose();

        $reason = $this->request->postString('reason', '');
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if ($reason === '' && str_contains(strtolower($contentType), 'application/json')) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['reason']) && is_string($decoded['reason'])) {
                    $reason = trim($decoded['reason']);
                }
            }
        }

        $result = $this->examService->recordExamViolation((int) $assessmentId, $studentId, $reason);
        Response::json(
            [
                'ok' => (bool) ($result['ok'] ?? false),
                'count' => (int) ($result['count'] ?? 0),
                'max_warnings' => (int) ($result['max_warnings'] ?? ExamService::MAX_VIOLATION_WARNINGS),
                'force_submitted' => (bool) ($result['force_submitted'] ?? false),
                'reason_label' => (string) ($result['reason_label'] ?? ''),
                'message' => (string) ($result['message'] ?? ''),
                'redirect' => base_url('/siswa/riwayat?auto_finish=violation'),
            ],
            (int) ($result['status'] ?? 200)
        );
    }

    public function saveAnswer(string $assessmentId): void
    {
        $studentId = (int) Session::get('user_id', 0);
        // Tutup kunci sesi secepat mungkin agar request paralel dari siswa yang sama tidak saling mengunci (AGENTS.md §8)
        Session::writeClose();

        $questionId = $this->request->postInt('question_id', 0);
        $answerText = (string) $this->request->post('answer_text', '');

        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if ($questionId <= 0 && str_contains(strtolower($contentType), 'application/json')) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $questionId = isset($decoded['question_id']) && is_numeric($decoded['question_id'])
                        ? (int) $decoded['question_id']
                        : 0;
                    $answerText = isset($decoded['answer_text']) && is_string($decoded['answer_text'])
                        ? $decoded['answer_text']
                        : '';
                }
            }
        }

        $result = $this->examService->saveStudentAnswer(
            (int) $assessmentId,
            $studentId,
            $questionId,
            $answerText
        );

        Response::json(
            [
                'ok' => $result['ok'],
                'message' => $result['message'],
            ],
            (int) ($result['status'] ?? 200)
        );
    }

    public function submit(string $assessmentId): void
    {
        $studentId = (int) Session::get('user_id', 0);

        if ($this->request->isAjax()) {
            Session::writeClose();
            $result = $this->examService->submitExam((int) $assessmentId, $studentId);
            Response::json(
                [
                    'ok' => $result['ok'],
                    'message' => $result['message'],
                    'redirect' => base_url('/siswa/riwayat'),
                ],
                $result['ok'] ? 200 : 400
            );
        }

        $result = $this->examService->submitExam((int) $assessmentId, $studentId);
        Session::setFlash($result['ok'] ? 'success_message' : 'error_message', $result['message']);
        $this->redirect('/siswa/riwayat');
    }

    public function riwayat(): void
    {
        if ($this->request->get('auto_finish') === 'violation') {
            Session::setFlash(
                'error_message',
                'Ujian Anda telah otomatis diakhiri dan dikumpulkan karena melebihi batas ' . ExamService::MAX_VIOLATION_WARNINGS . 'x peringatan keluar layar penuh / pindah tab / pindah aplikasi.'
            );
            $this->redirect('/siswa/riwayat');
        }

        $data = $this->baseViewData('Riwayat Ujian');
        $studentId = (int) Session::get('user_id', 0);

        $allHistory = $this->examService->getStudentHistoryWithVisibility($studentId);
        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $pagination = PaginationHelper::build(count($allHistory), $page, 12, '/siswa/riwayat');

        $data['history'] = array_slice($allHistory, $pagination['offset'], $pagination['per_page']);
        $data['total_history'] = count($allHistory);
        $data['pagination'] = $pagination;

        $this->renderDashboard('siswa/riwayat', $data);
    }

    public function nilai(): void
    {
        $data = $this->baseViewData('Lihat Nilai');
        $studentId = (int) Session::get('user_id', 0);

        $history = $this->examService->getStudentHistoryWithVisibility($studentId);
        $allGrades = array_values(array_filter(
            $history,
            static fn (array $row): bool => !empty($row['can_view_result'])
        ));

        $pgScores = [];
        $nonPgScores = [];
        $allScores = [];
        foreach ($allGrades as $g) {
            if ($g['total_score'] === null) {
                continue;
            }
            $val = (float) $g['total_score'];
            $allScores[] = $val;
            if (($g['category'] ?? '') === 'Pilihan Ganda') {
                $pgScores[] = $val;
            } else {
                $nonPgScores[] = $val;
            }
        }

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $pagination = PaginationHelper::build(count($allGrades), $page, 12, '/siswa/nilai');

        $data['grades'] = array_slice($allGrades, $pagination['offset'], $pagination['per_page']);
        $data['pagination'] = $pagination;
        $data['pgAvg'] = !empty($pgScores) ? round(array_sum($pgScores) / count($pgScores), 2) : null;
        $data['pgCount'] = count($pgScores);
        $data['nonPgAvg'] = !empty($nonPgScores) ? round(array_sum($nonPgScores) / count($nonPgScores), 2) : null;
        $data['nonPgCount'] = count($nonPgScores);
        $data['overallAvg'] = !empty($allScores) ? round(array_sum($allScores) / count($allScores), 2) : null;
        $data['overallCount'] = count($allScores);

        $this->renderDashboard('siswa/nilai', $data);
    }

    public function resultDetail(string $submissionId): void
    {
        $studentId = (int) Session::get('user_id', 0);
        $result = $this->examService->getStudentResultDetail((int) $submissionId, $studentId);

        if (!$result['ok']) {
            Session::setFlash('error_message', $result['error'] ?? 'Hasil ujian belum dapat diakses.');
            $this->redirect('/siswa/riwayat');
        }

        $data = $this->baseViewData('Detail Hasil Ujian');
        $data['submission'] = $result['submission'];
        $data['items'] = $result['items'];

        $this->renderDashboard('siswa/hasil-ujian', $data);
    }
}
