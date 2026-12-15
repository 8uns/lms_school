<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Controller;
use App\Core\Session;
use App\Core\View;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Models\AssessmentItemModel;
use App\Models\AssessmentsModel;
use App\Models\AssessmentSubmissionModel;
use App\Models\QuestionBankModel;
use App\Models\StudentAnswerModel;
use App\Services\AssessmentService;
use App\Services\ExamService;
use App\Services\ExcelExportService;
use App\Services\PaginationHelper;
use Config\Sidebar;

class GuruAssessmentController extends Controller
{
    private AssessmentsModel $assessmentsModel;
    private AssessmentItemModel $itemModel;
    private AssessmentSubmissionModel $submissionModel;
    private StudentAnswerModel $answerModel;
    private QuestionBankModel $questionBankModel;
    private AcademicyearsModel $academicYearsModel;
    private AssessmentService $assessmentService;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->assessmentsModel = new AssessmentsModel();
        $this->itemModel = new AssessmentItemModel();
        $this->submissionModel = new AssessmentSubmissionModel();
        $this->answerModel = new StudentAnswerModel();
        $this->questionBankModel = new QuestionBankModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->assessmentService = new AssessmentService();
        $this->accessLogModel = new AccessLogModel();
    }

    private function baseData(string $page, string|false $subpage = false): array
    {
        $role = (string) Session::get('role', '');
        return [
            'page' => $page,
            'subpage' => $subpage,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'activeYear' => $this->academicYearsModel->getActiveAcademicYears(),
        ];
    }

    public function index(): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $academicYears = $this->academicYearsModel->getAcademicYears();
        $activeYearId = $this->academicYearsModel->getActiveId();

        $rawAy = $this->request->get('ay', 0);
        $selectedAyId = (is_numeric($rawAy) && (int) $rawAy > 0) ? (int) $rawAy : $activeYearId;
        $isActiveSemester = ($selectedAyId === $activeYearId && $activeYearId > 0);

        $scope = strtolower(trim((string) ($this->request->get('scope', 'all'))));
        if (!in_array($scope, ['all', 'ongoing', 'today', 'upcoming', 'past'], true)) {
            $scope = 'all';
        }

        $search = trim((string) ($this->request->get('q', '')));
        $filterStatus = trim((string) ($this->request->get('status', '')));
        if (!in_array($filterStatus, ['', 'Draft', 'Publish'], true)) {
            $filterStatus = '';
        }

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalFiltered = $this->assessmentsModel->countByTeacherFiltered(
            $teacherId,
            $search,
            $filterStatus,
            $selectedAyId,
            $scope
        );
        $queryPersist = [
            'q' => $search,
            'status' => $filterStatus,
            'scope' => $scope !== 'all' ? $scope : '',
        ];
        if ($selectedAyId > 0 && !$isActiveSemester) {
            $queryPersist['ay'] = (string) $selectedAyId;
        } elseif ($selectedAyId > 0 && $this->request->get('ay') !== null) {
            $queryPersist['ay'] = (string) $selectedAyId;
        }
        $pagination = PaginationHelper::build($totalFiltered, $page, 12, '/guru/daftar-asesmen', $queryPersist);

        $data = $this->baseData('Daftar Asesmen');
        $data['academic_years'] = $academicYears;
        $data['active_year_id'] = $activeYearId;
        $data['selected_ay_id'] = $selectedAyId;
        $data['is_active_semester'] = $isActiveSemester;
        $data['scope'] = $scope;
        $data['assessments'] = $this->assessmentsModel->getByTeacherPaginated(
            $teacherId,
            $pagination['per_page'],
            $pagination['offset'],
            $search,
            $filterStatus,
            $selectedAyId,
            $scope
        );
        $data['assessment_stats'] = $this->assessmentsModel->getStatsByTeacher($teacherId, $selectedAyId);
        // Modal Buat Asesmen selalu menawarkan penugasan pada semester aktif
        $data['assignments'] = $this->assessmentsModel->getTeacherAssignmentsForTeacher($teacherId, $activeYearId);
        $data['search'] = $search;
        $data['filter_status'] = $filterStatus;
        $data['pagination'] = $pagination;

        $this->renderDashboard('guru/daftar-asesmen', $data);
    }

    public function store(): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $result = $this->assessmentService->createAssessment($teacherId, [
            'teacher_assignment_id' => $this->request->postInt('teacher_assignment_id'),
            'title' => $this->request->postString('title'),
            'assessment_type' => $this->request->postString('assessment_type'),
            'category' => $this->request->postString('category'),
            'start_time' => $this->request->postString('start_time'),
            'duration_minutes' => $this->request->postInt('duration_minutes'),
        ]);

        if ($result['success']) {
            Session::setFlash('success_message', $result['message']);
            $this->redirect('/guru/daftar-asesmen/soal/' . (int) $result['id']);
        }

        Session::setFlash('error_message', $result['message']);
        $this->redirect('/guru/daftar-asesmen');
    }

    public function update(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $assessmentId = (int) $id;

        $result = $this->assessmentService->updateAssessment($teacherId, $assessmentId, [
            'title' => $this->request->postString('title'),
            'assessment_type' => $this->request->postString('assessment_type'),
            'start_time' => $this->request->postString('start_time'),
            'duration_minutes' => $this->request->postInt('duration_minutes'),
        ]);

        Session::setFlash($result['success'] ? 'success_message' : 'error_message', $result['message']);
        $this->redirect('/guru/daftar-asesmen');
    }

    public function publish(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $assessmentId = (int) $id;

        $result = $this->assessmentService->publishAssessment($teacherId, $assessmentId);
        Session::setFlash($result['success'] ? 'success_message' : 'error_message', $result['message']);
        $this->redirect('/guru/daftar-asesmen/soal/' . $assessmentId);
    }

    public function delete(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $assessmentId = (int) $id;

        $result = $this->assessmentService->deleteDraftAssessment($teacherId, $assessmentId);
        Session::setFlash($result['success'] ? 'success_message' : 'error_message', $result['message']);
        $this->redirect('/guru/daftar-asesmen');
    }

    public function manageItems(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $assessmentId = (int) $id;

        $assessment = $this->assessmentsModel->getByIdForTeacher($assessmentId, $teacherId);
        if (!$assessment) {
            http_response_code(403);
            View::renderPage('errors/403');
            exit;
        }

        $data = $this->baseData('Daftar Asesmen', 'Kelola Soal Asesmen');
        $data['assessment'] = $assessment;
        $data['items'] = $this->itemModel->getByAssessment($assessmentId);
        $data['available_questions'] = $assessment['status'] === 'Draft'
            ? $this->questionBankModel->getAvailableForAssessment(
                $teacherId,
                (int) $assessment['subject_id'],
                (int) $assessment['classroom_id'],
                (int) $assessment['academic_year_id'],
                (string) $assessment['category'],
                $assessmentId
            )
            : [];

        $this->renderDashboard('guru/asesmen-soal', $data);
    }

    public function addItem(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $assessmentId = (int) $id;
        $points = (float) ($this->request->post('points', 1.0));
        $questionIds = $this->request->post('question_ids', []);

        if (!is_array($questionIds) || empty($questionIds)) {
            $singleId = $this->request->postInt('question_id');
            if ($singleId > 0) {
                $questionIds = [$singleId];
            }
        }

        if (empty($questionIds)) {
            Session::setFlash('error_message', 'Pilih minimal satu soal dari bank soal.');
            $this->redirect('/guru/daftar-asesmen/soal/' . $assessmentId);
        }

        $added = 0;
        $lastError = '';
        foreach ($questionIds as $qid) {
            $res = $this->assessmentService->addQuestionToAssessment($teacherId, $assessmentId, (int) $qid, $points);
            if ($res['success']) {
                $added++;
            } else {
                $lastError = $res['message'];
            }
        }

        if ($added > 0) {
            Session::setFlash('success_message', "Berhasil menambahkan {$added} soal ke asesmen.");
        } else {
            Session::setFlash('error_message', $lastError !== '' ? $lastError : 'Gagal menambahkan soal.');
        }

        $this->redirect('/guru/daftar-asesmen/soal/' . $assessmentId);
    }

    public function updateItemPoints(string $id, string $itemId): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $assessmentId = (int) $id;
        $points = (float) ($this->request->post('points', 1.0));

        $res = $this->assessmentService->updateItemPoints($teacherId, $assessmentId, (int) $itemId, $points);
        Session::setFlash($res['success'] ? 'success_message' : 'error_message', $res['message']);
        $this->redirect('/guru/daftar-asesmen/soal/' . $assessmentId);
    }

    public function removeItem(string $id, string $itemId): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $assessmentId = (int) $id;

        $res = $this->assessmentService->removeItemFromAssessment($teacherId, $assessmentId, (int) $itemId);
        Session::setFlash($res['success'] ? 'success_message' : 'error_message', $res['message']);
        $this->redirect('/guru/daftar-asesmen/soal/' . $assessmentId);
    }

    public function monitoring(mixed $assessmentId = 0): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $selectedId = (int) $assessmentId;
        $selectedAssessment = null;

        if ($selectedId > 0) {
            $selectedAssessment = $this->assessmentsModel->getByIdForTeacher($selectedId, $teacherId);
            if (!$selectedAssessment) {
                http_response_code(403);
                View::renderPage('errors/403');
                exit;
            }
        }

        // Tutup otomatis submission siswa offline yang sudah lewat waktu + toleransi
        $this->assessmentService->closeExpiredSubmissionsForTeacher($teacherId, $selectedId);

        $academicYears = $this->academicYearsModel->getAcademicYears();
        $activeYearId = $this->academicYearsModel->getActiveId();

        if (is_array($selectedAssessment)) {
            $selectedAyId = (int) $selectedAssessment['academic_year_id'];
        } else {
            $rawAy = $this->request->get('ay', 0);
            $selectedAyId = (is_numeric($rawAy) && (int) $rawAy > 0) ? (int) $rawAy : $activeYearId;
        }
        $isActiveSemester = ($selectedAyId === $activeYearId && $activeYearId > 0);

        $rawScope = strtolower(trim((string) ($this->request->get('scope', ''))));
        if (!in_array($rawScope, ['priority', 'ongoing', 'today', 'all'], true)) {
            $scope = ($isActiveSemester && $selectedId === 0) ? 'priority' : 'all';
        } else {
            $scope = $rawScope;
        }

        $data = $this->baseData('Monitoring Ujian');
        $publishedAssessments = array_values(array_filter(
            $this->assessmentsModel->getByTeacher($teacherId, $selectedAyId),
            static fn ($a) => $a['status'] === 'Publish'
        ));

        $scopeCounts = [
            'priority' => 0,
            'ongoing' => 0,
            'today' => 0,
            'all' => count($publishedAssessments),
        ];
        foreach ($publishedAssessments as $a) {
            $ongoing = !empty($a['is_ongoing']);
            $today = !empty($a['is_today']);
            if ($ongoing) {
                $scopeCounts['ongoing']++;
            }
            if ($today) {
                $scopeCounts['today']++;
            }
            if ($ongoing || $today) {
                $scopeCounts['priority']++;
            }
        }

        if ($selectedId > 0) {
            $visibleAssessments = array_values(array_filter(
                $publishedAssessments,
                static fn ($a) => (int) $a['id'] === $selectedId
            ));
        } else {
            $visibleAssessments = array_values(array_filter($publishedAssessments, static function (array $a) use ($scope): bool {
                $ongoing = !empty($a['is_ongoing']);
                $today = !empty($a['is_today']);
                return match ($scope) {
                    'ongoing' => $ongoing,
                    'today' => $today,
                    'priority' => $ongoing || $today,
                    default => true,
                };
            }));
            usort($visibleAssessments, static function (array $a, array $b): int {
                $pA = !empty($a['is_ongoing']) ? 0 : (!empty($a['is_today']) ? 1 : 2);
                $pB = !empty($b['is_ongoing']) ? 0 : (!empty($b['is_today']) ? 1 : 2);
                if ($pA !== $pB) {
                    return $pA <=> $pB;
                }
                return strcmp((string) ($b['start_time'] ?? ''), (string) ($a['start_time'] ?? ''));
            });
        }

        $data['academic_years'] = $academicYears;
        $data['active_year_id'] = $activeYearId;
        $data['selected_ay_id'] = $selectedAyId;
        $data['is_active_semester'] = $isActiveSemester;
        $data['scope'] = $scope;
        $data['scope_counts'] = $scopeCounts;
        $data['assessments'] = $publishedAssessments;
        $data['visible_assessments'] = array_slice($visibleAssessments, 0, 9);
        $data['visible_assessments_total'] = count($visibleAssessments);
        $data['server_unix_now'] = !empty($publishedAssessments)
            ? (int) ($publishedAssessments[0]['server_unix_now'] ?? time())
            : $this->assessmentsModel->getServerUnixNow();
        $data['tolerance_minutes'] = AssessmentsModel::EXAM_TOLERANCE_MINUTES;
        $data['selected_assessment_id'] = $selectedId;

        $search = trim((string) ($this->request->get('q', '')));
        $filterStatus = trim((string) ($this->request->get('status', '')));
        if (!in_array($filterStatus, ['', 'Sedang Mengerjakan', 'Selesai', 'Sudah Dinilai', 'Belum Dikerjakan'], true)) {
            $filterStatus = '';
        }

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $basePath = $selectedId > 0 ? '/guru/monitoring-ujian/' . $selectedId : '/guru/monitoring-ujian';
        $queryPersist = [
            'q' => $search,
            'status' => $filterStatus,
        ];
        if ($selectedId === 0) {
            if ($selectedAyId > 0) {
                $queryPersist['ay'] = (string) $selectedAyId;
            }
            $queryPersist['scope'] = $scope;
        }

        $totalFiltered = $this->submissionModel->countMonitoringFiltered(
            $teacherId,
            $selectedId,
            $search,
            $filterStatus,
            $selectedAyId,
            $scope
        );
        $pagination = PaginationHelper::build($totalFiltered, $page, 15, $basePath, $queryPersist);

        $monitoringRows = $this->submissionModel->getMonitoringListPaginated(
            $teacherId,
            $selectedId,
            $pagination['per_page'],
            $pagination['offset'],
            $search,
            $filterStatus,
            $selectedAyId,
            $scope
        );
        $studentIds = array_map(static fn ($r) => (int) ($r['student_id'] ?? 0), $monitoringRows);
        $data['monitoring_rows'] = $monitoringRows;
        $data['monitoring_stats'] = $this->submissionModel->getMonitoringStats($teacherId, $selectedId, $selectedAyId, $scope);
        $data['violation_map'] = $this->accessLogModel->getExamViolationMapForStudents($studentIds);
        $data['max_warnings'] = ExamService::MAX_VIOLATION_WARNINGS;
        $data['search'] = $search;
        $data['filter_status'] = $filterStatus;
        $data['pagination'] = $pagination;

        $this->renderDashboard('guru/monitoring-ujian', $data);
    }

    public function koreksi(mixed $submissionId = 0): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $this->assessmentService->closeExpiredSubmissionsForTeacher($teacherId);

        $selectedId = (int) $submissionId;
        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalQueue = $this->submissionModel->countManualGradingQueue($teacherId);
        $basePath = $selectedId > 0 ? '/guru/koreksi-manual/' . $selectedId : '/guru/koreksi-manual';
        $pagination = PaginationHelper::build($totalQueue, $page, 12, $basePath);

        $queue = $this->submissionModel->getManualGradingQueuePaginated(
            $teacherId,
            $pagination['per_page'],
            $pagination['offset']
        );
        $selectedSubmission = null;
        $answers = [];

        if ($selectedId > 0) {
            $selectedSubmission = $this->submissionModel->getByIdForTeacher($selectedId, $teacherId);
            if (!$selectedSubmission) {
                http_response_code(403);
                View::renderPage('errors/403');
                exit;
            }
            $answers = $this->answerModel->getDetailedAnswersForReview(
                $selectedId,
                (int) $selectedSubmission['assessment_id']
            );
        } elseif (!empty($queue)) {
            $firstId = (int) $queue[0]['submission_id'];
            $selectedSubmission = $this->submissionModel->getByIdForTeacher($firstId, $teacherId);
            if ($selectedSubmission) {
                $answers = $this->answerModel->getDetailedAnswersForReview(
                    $firstId,
                    (int) $selectedSubmission['assessment_id']
                );
            }
        }

        $data = $this->baseData('Koreksi Manual');
        $data['queue'] = $queue;
        $data['total_queue'] = $totalQueue;
        $data['pagination'] = $pagination;
        $data['selected_submission'] = $selectedSubmission;
        $data['answers'] = $answers;

        $this->renderDashboard('guru/koreksi-manual', $data);
    }

    public function saveKoreksi(string $submissionId): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $subId = (int) $submissionId;
        $points = $this->request->post('points', []);
        $feedback = $this->request->post('feedback', []);

        $res = $this->assessmentService->saveManualGrading(
            $teacherId,
            $subId,
            is_array($points) ? $points : [],
            is_array($feedback) ? $feedback : []
        );

        Session::setFlash($res['success'] ? 'success_message' : 'error_message', $res['message']);
        $this->redirect('/guru/koreksi-manual/' . $subId);
    }

    public function nilai(mixed $assessmentId = 0): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $selectedId = (int) $assessmentId;

        if ($selectedId > 0 && !$this->assessmentsModel->getByIdForTeacher($selectedId, $teacherId)) {
            http_response_code(403);
            View::renderPage('errors/403');
            exit;
        }

        $this->assessmentService->closeExpiredSubmissionsForTeacher($teacherId, $selectedId);

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $data = $this->baseData('Daftar Nilai');
        $data['selected_assessment_id'] = $selectedId;

        if ($selectedId > 0) {
            $totalStudents = $this->submissionModel->countStudentScoresForAssessment($selectedId, $teacherId);
            $pagination = PaginationHelper::build($totalStudents, $page, 15, '/guru/daftar-nilai/' . $selectedId);
            $data['grade_summaries'] = [];
            $data['selected_assessment'] = $this->assessmentsModel->getByIdForTeacher($selectedId, $teacherId);
            $data['student_scores'] = $this->submissionModel->getStudentScoresPaginated(
                $selectedId,
                $teacherId,
                $pagination['per_page'],
                $pagination['offset']
            );
            $data['pagination'] = $pagination;
        } else {
            $totalSummaries = $this->submissionModel->countGradeSummaryByTeacher($teacherId);
            $pagination = PaginationHelper::build($totalSummaries, $page, 15, '/guru/daftar-nilai');
            $data['grade_summaries'] = $this->submissionModel->getGradeSummaryPaginated(
                $teacherId,
                $pagination['per_page'],
                $pagination['offset']
            );
            $data['selected_assessment'] = null;
            $data['student_scores'] = [];
            $data['pagination'] = $pagination;
        }

        $this->renderDashboard('guru/daftar-nilai', $data);
    }

    public function exportNilai(string $assessmentId): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $selectedId = (int) $assessmentId;
        $assessment = $this->assessmentsModel->getByIdForTeacher($selectedId, $teacherId);
        if (!$assessment) {
            http_response_code(403);
            View::renderPage('errors/403');
            exit;
        }

        $this->assessmentService->closeExpiredSubmissionsForTeacher($teacherId, $selectedId);
        $scores = $this->submissionModel->getStudentScoresPaginated($selectedId, $teacherId, 500, 0);

        $headers = ['No', 'NISN', 'Nama Siswa', 'Status', 'Waktu Mulai', 'Waktu Kumpul', 'Nilai Akhir (0-100)'];
        $rows = [];
        $no = 1;
        foreach ($scores as $s) {
            $rows[] = [
                $no++,
                (string) ($s['nisn'] ?? '-'),
                (string) ($s['student_name'] ?? '-'),
                (string) ($s['status'] ?? 'Belum Dikerjakan'),
                (string) ($s['started_at'] ?? '-'),
                (string) ($s['submitted_at'] ?? '-'),
                $s['total_score'] !== null ? round((float) $s['total_score'], 2) : '-',
            ];
        }

        $this->accessLogModel->record($teacherId, "Mengekspor nilai Excel asesmen #{$selectedId} (" . count($rows) . ' siswa)');
        $exporter = new ExcelExportService();
        $baseName = 'Nilai-' . (string) ($assessment['class_name'] ?? 'Kelas') . '-' . (string) ($assessment['title'] ?? 'Asesmen');
        $exporter->downloadXlsx(
            $baseName,
            'Daftar Nilai',
            $headers,
            $rows,
            [
                'DAFTAR NILAI ASESMEN — ' . mb_strtoupper(school_name(), 'UTF-8'),
                'Asesmen: ' . (string) ($assessment['title'] ?? '-') . ' (' . (string) ($assessment['assessment_type'] ?? '-') . ' · ' . (string) ($assessment['category'] ?? '-') . ')',
                'Mapel & Kelas: ' . (string) ($assessment['subject_name'] ?? '-') . ' · Kelas ' . (string) ($assessment['class_name'] ?? '-') . ' · ' . (string) ($assessment['year_name'] ?? '-') . ' (' . (string) ($assessment['semester'] ?? '-') . ')',
                'Dicetak pada: ' . date('d/m/Y H:i') . ' WIT',
            ]
        );
    }

    public function studentAnswerDetail(string $submissionId): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $subId = (int) $submissionId;

        $submission = $this->submissionModel->getByIdForTeacher($subId, $teacherId);
        if (!$submission) {
            http_response_code(403);
            View::renderPage('errors/403');
            exit;
        }

        // Pastikan status & nilai mutakhir bila waktu ujian + toleransi sudah lewat
        $this->assessmentService->closeExpiredSubmissionsForTeacher($teacherId, (int) $submission['assessment_id']);
        $freshSubmission = $this->submissionModel->getByIdForTeacher($subId, $teacherId);
        if (is_array($freshSubmission)) {
            $submission = $freshSubmission;
        }

        $items = $this->answerModel->getDetailedAnswersForReview($subId, (int) $submission['assessment_id']);

        $answeredCount = 0;
        $correctCount = 0;
        $totalPoints = 0.0;
        $earnedPoints = 0.0;
        $isPg = ($submission['category'] ?? '') === 'Pilihan Ganda';

        foreach ($items as $item) {
            $maxPts = (float) ($item['points'] ?? 0);
            $totalPoints += $maxPts;
            $earned = (float) ($item['points_earned'] ?? 0);
            $earnedPoints += $earned;

            $ansText = trim((string) ($item['answer_text'] ?? ''));
            if ($ansText !== '') {
                $answeredCount++;
            }
            if ($isPg) {
                $key = strtoupper(trim((string) ($item['correct_answer'] ?? '')));
                if ($key !== '' && strtoupper($ansText) === $key) {
                    $correctCount++;
                }
            }
        }

        $data = $this->baseData('Daftar Nilai', 'Detail Jawaban Siswa');
        $data['submission'] = $submission;
        $data['items'] = $items;
        $data['summary'] = [
            'total_items' => count($items),
            'answered_count' => $answeredCount,
            'correct_count' => $correctCount,
            'wrong_count' => max(0, count($items) - $correctCount),
            'total_points' => $totalPoints,
            'earned_points' => $earnedPoints,
        ];

        $this->renderDashboard('guru/jawaban-siswa', $data);
    }
}
