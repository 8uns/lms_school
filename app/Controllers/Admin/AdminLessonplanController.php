<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Models\LessonPlanModel;
use App\Models\SubjectModel;
use App\Services\FileUploadService;
use App\Services\PaginationHelper;
use Config\Sidebar;

class AdminLessonplanController extends Controller
{
    private LessonPlanModel $lessonPlanModel;
    private SubjectModel $subjectModel;
    private AcademicyearsModel $academicYearsModel;
    private AccessLogModel $accessLogModel;
    private FileUploadService $fileUploadService;

    public function __construct()
    {
        parent::__construct();
        $this->lessonPlanModel = new LessonPlanModel();
        $this->subjectModel = new SubjectModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->accessLogModel = new AccessLogModel();
        $this->fileUploadService = new FileUploadService();
    }

    public function index(): void
    {
        $role = (string) Session::get('role', '');
        $academicYears = $this->academicYearsModel->getAcademicYears();
        $activeYear = $this->academicYearsModel->getActiveAcademicYears();
        $activeYearId = is_array($activeYear) ? (int) $activeYear['id'] : 0;

        $rawAy = $this->request->get('ay', 0);
        $selectedAyId = (is_numeric($rawAy) && (int) $rawAy > 0) ? (int) $rawAy : $activeYearId;
        $isActiveSemester = ($selectedAyId === $activeYearId && $activeYearId > 0);

        $rawSubject = $this->request->get('subject_id', 0);
        $subjectId = (is_numeric($rawSubject) && (int) $rawSubject > 0) ? (int) $rawSubject : 0;
        $search = trim((string) $this->request->get('q', ''));

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $total = $selectedAyId > 0 ? $this->lessonPlanModel->countFiltered($selectedAyId, $subjectId, $search) : 0;
        $queryPersist = [
            'q' => $search,
            'subject_id' => $subjectId > 0 ? (string) $subjectId : '',
        ];
        if ($selectedAyId > 0 && (!$isActiveSemester || $this->request->get('ay') !== null)) {
            $queryPersist['ay'] = (string) $selectedAyId;
        }
        $pagination = PaginationHelper::build($total, $page, 15, '/admin/kurikulum-rpp', $queryPersist);

        $data = [
            'page' => 'Kurikulum / RPP',
            'subpage' => false,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'activeYear' => is_array($activeYear) ? $activeYear : null,
            'academicYears' => $academicYears,
            'selectedAyId' => $selectedAyId,
            'isActiveSemester' => $isActiveSemester,
            'subjects' => $this->subjectModel->getSubjects(),
            'subjectId' => $subjectId,
            'search' => $search,
            'stats' => $selectedAyId > 0
                ? $this->lessonPlanModel->getStatsByAcademicYear($selectedAyId)
                : ['total' => 0, 'subjects' => 0],
            'lessonPlans' => $selectedAyId > 0
                ? $this->lessonPlanModel->getPaginated($selectedAyId, $pagination['per_page'], $pagination['offset'], $subjectId, $search)
                : [],
            'pagination' => $pagination,
        ];

        $this->renderDashboard('admin/kurikulum-rpp', $data);
    }

    public function store(): void
    {
        $adminId = (int) Session::get('user_id', 0);
        $subjectId = (int) $this->request->post('subject_id', 0);
        $academicYearId = (int) $this->request->post('academic_year_id', 0);

        if ($subjectId <= 0 || $academicYearId <= 0) {
            Session::setFlash('error_message', 'Mata pelajaran dan semester wajib dipilih.');
            $this->redirect('/admin/kurikulum-rpp');
        }

        if (!isset($_FILES['rpp_file']) || !is_array($_FILES['rpp_file'])) {
            Session::setFlash('error_message', 'Dokumen RPP wajib diunggah.');
            $this->redirect('/admin/kurikulum-rpp');
        }

        $upload = $this->fileUploadService->store($_FILES['rpp_file'], 'lesson_plans', ['pdf', 'doc', 'docx']);
        if (!$upload['ok']) {
            Session::setFlash('error_message', $upload['message']);
            $this->redirect('/admin/kurikulum-rpp');
        }

        $filePath = (string) ($upload['path'] ?? '');
        $newId = $this->lessonPlanModel->create($subjectId, $adminId, $filePath, $academicYearId);
        if ($newId <= 0) {
            $this->fileUploadService->deleteFile($filePath);
            Session::setFlash('error_message', 'Gagal menyimpan dokumen RPP ke database.');
            $this->redirect('/admin/kurikulum-rpp');
        }

        $this->accessLogModel->record($adminId, "Mengunggah dokumen RPP #{$newId} (mapel #{$subjectId}, semester #{$academicYearId})");
        Session::setFlash('success_message', 'Dokumen RPP berhasil diunggah.');
        $this->redirect('/admin/kurikulum-rpp?ay=' . $academicYearId);
    }

    public function download(string $id): void
    {
        $planId = (int) $id;
        $plan = $this->lessonPlanModel->getById($planId);
        if (!$plan) {
            Session::setFlash('error_message', 'Dokumen RPP tidak ditemukan.');
            $this->redirect('/admin/kurikulum-rpp');
        }

        $baseName = 'RPP-' . (string) ($plan['subject_name'] ?? 'Mapel') . '-' . (string) ($plan['semester'] ?? '');
        $ok = $this->fileUploadService->streamDownload((string) ($plan['file_path'] ?? ''), $baseName);
        if (!$ok) {
            Session::setFlash('error_message', 'File fisik dokumen RPP tidak ditemukan di server.');
            $this->redirect('/admin/kurikulum-rpp');
        }
    }

    public function delete(string $id): void
    {
        $adminId = (int) Session::get('user_id', 0);
        $planId = (int) $id;
        $plan = $this->lessonPlanModel->getById($planId);
        if (!$plan) {
            Session::setFlash('error_message', 'Dokumen RPP tidak ditemukan.');
            $this->redirect('/admin/kurikulum-rpp');
        }

        if ($this->lessonPlanModel->delete($planId)) {
            $this->fileUploadService->deleteFile((string) ($plan['file_path'] ?? ''));
            $this->accessLogModel->record($adminId, "Menghapus dokumen RPP #{$planId} (" . (string) ($plan['subject_name'] ?? '') . ')');
            Session::setFlash('success_message', 'Dokumen RPP berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus dokumen RPP.');
        }

        $this->redirect('/admin/kurikulum-rpp');
    }
}
