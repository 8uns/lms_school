<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Controller;
use App\Core\Session;
use App\Core\View;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Models\AssessmentsModel;
use App\Models\LessonPlanModel;
use App\Models\MaterialDiscussionModel;
use App\Models\TeachingMaterialModel;
use App\Services\FileUploadService;
use App\Services\PaginationHelper;
use Config\Sidebar;

class GuruMaterialController extends Controller
{
    private TeachingMaterialModel $materialModel;
    private MaterialDiscussionModel $discussionModel;
    private LessonPlanModel $lessonPlanModel;
    private AssessmentsModel $assessmentsModel;
    private AcademicyearsModel $academicYearsModel;
    private AccessLogModel $accessLogModel;
    private FileUploadService $fileUploadService;

    public function __construct()
    {
        parent::__construct();
        $this->materialModel = new TeachingMaterialModel();
        $this->discussionModel = new MaterialDiscussionModel();
        $this->lessonPlanModel = new LessonPlanModel();
        $this->assessmentsModel = new AssessmentsModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->accessLogModel = new AccessLogModel();
        $this->fileUploadService = new FileUploadService();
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

        $search = trim((string) $this->request->get('q', ''));
        $filterStatus = trim((string) $this->request->get('status', ''));
        if (!in_array($filterStatus, ['', 'Draft', 'Publish'], true)) {
            $filterStatus = '';
        }

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalFiltered = $this->materialModel->countByTeacherFiltered($teacherId, $search, $filterStatus, $selectedAyId);

        $queryPersist = [
            'q' => $search,
            'status' => $filterStatus,
        ];
        if ($selectedAyId > 0 && (!$isActiveSemester || $this->request->get('ay') !== null)) {
            $queryPersist['ay'] = (string) $selectedAyId;
        }
        $pagination = PaginationHelper::build($totalFiltered, $page, 12, '/guru/bahan-ajar', $queryPersist);

        $data = $this->baseData('Bahan Ajar');
        $data['academicYears'] = $academicYears;
        $data['selectedAyId'] = $selectedAyId;
        $data['isActiveSemester'] = $isActiveSemester;
        $data['search'] = $search;
        $data['filterStatus'] = $filterStatus;
        $data['stats'] = $this->materialModel->getStatsByTeacher($teacherId, $selectedAyId);
        $data['materials'] = $this->materialModel->getByTeacherPaginated(
            $teacherId,
            $pagination['per_page'],
            $pagination['offset'],
            $search,
            $filterStatus,
            $selectedAyId
        );
        $data['assignments'] = $this->assessmentsModel->getTeacherAssignmentsForTeacher($teacherId, $activeYearId);
        $data['pagination'] = $pagination;

        $this->renderDashboard('guru/bahan-ajar', $data);
    }

    public function store(): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $assignmentId = (int) $this->request->post('teacher_assignment_id', 0);
        $title = trim((string) $this->request->post('title', ''));
        $content = trim((string) $this->request->post('content', ''));
        $status = (string) $this->request->post('status', 'Draft') === 'Publish' ? 'Publish' : 'Draft';

        if ($assignmentId <= 0 || !$this->assessmentsModel->teacherOwnsAssignmentId($teacherId, $assignmentId)) {
            Session::setFlash('error_message', 'Penugasan kelas/mapel tidak valid atau bukan milik Anda.');
            $this->redirect('/guru/bahan-ajar');
        }

        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            Session::setFlash('error_message', 'Judul materi wajib diisi (maksimal 200 karakter).');
            $this->redirect('/guru/bahan-ajar');
        }

        $hasUpload = isset($_FILES['attachment'])
            && is_array($_FILES['attachment'])
            && ((int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE)) !== UPLOAD_ERR_NO_FILE;

        if ($content === '' && !$hasUpload) {
            Session::setFlash('error_message', 'Isi ringkasan materi atau unggah file lampiran terlebih dahulu.');
            $this->redirect('/guru/bahan-ajar');
        }

        $filePath = '';
        if ($hasUpload) {
            $upload = $this->fileUploadService->store($_FILES['attachment'], 'materials');
            if (!$upload['ok']) {
                Session::setFlash('error_message', $upload['message']);
                $this->redirect('/guru/bahan-ajar');
            }
            $filePath = (string) ($upload['path'] ?? '');
        }

        $newId = $this->materialModel->create([
            'teacher_assignment_id' => $assignmentId,
            'title' => $title,
            'content' => $content,
            'file_path' => $filePath,
            'status' => $status,
        ]);

        if ($newId <= 0) {
            if ($filePath !== '') {
                $this->fileUploadService->deleteFile($filePath);
            }
            Session::setFlash('error_message', 'Gagal menyimpan bahan ajar. Silakan coba lagi.');
            $this->redirect('/guru/bahan-ajar');
        }

        $this->accessLogModel->record($teacherId, "Membuat bahan ajar #{$newId} ({$status}): {$title}");
        Session::setFlash('success_message', 'Bahan ajar berhasil ditambahkan.');
        $this->redirect('/guru/bahan-ajar');
    }

    public function update(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $existing = $this->materialModel->getByIdForTeacher($materialId, $teacherId);
        if (!$existing) {
            Session::setFlash('error_message', 'Bahan ajar tidak ditemukan atau bukan milik Anda.');
            $this->redirect('/guru/bahan-ajar');
        }

        $title = trim((string) $this->request->post('title', ''));
        $content = trim((string) $this->request->post('content', ''));
        $status = (string) $this->request->post('status', 'Draft') === 'Publish' ? 'Publish' : 'Draft';
        $removeFile = (string) $this->request->post('remove_file', '') === '1';

        if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
            Session::setFlash('error_message', 'Judul materi wajib diisi (maksimal 200 karakter).');
            $this->redirect('/guru/bahan-ajar');
        }

        $hasUpload = isset($_FILES['attachment'])
            && is_array($_FILES['attachment'])
            && ((int) ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE)) !== UPLOAD_ERR_NO_FILE;

        $oldPath = (string) ($existing['file_path'] ?? '');
        $payload = [
            'title' => $title,
            'content' => $content,
            'status' => $status,
        ];
        $newUploadedPath = '';

        if ($hasUpload) {
            $upload = $this->fileUploadService->store($_FILES['attachment'], 'materials');
            if (!$upload['ok']) {
                Session::setFlash('error_message', $upload['message']);
                $this->redirect('/guru/bahan-ajar');
            }
            $newUploadedPath = (string) ($upload['path'] ?? '');
            $payload['file_path'] = $newUploadedPath;
        } elseif ($removeFile) {
            $payload['file_path'] = '';
        }

        $finalHasFile = $newUploadedPath !== '' || (!$removeFile && $oldPath !== '');
        if ($content === '' && !$finalHasFile) {
            if ($newUploadedPath !== '') {
                $this->fileUploadService->deleteFile($newUploadedPath);
            }
            Session::setFlash('error_message', 'Materi harus memiliki teks isi atau file lampiran.');
            $this->redirect('/guru/bahan-ajar');
        }

        $ok = $this->materialModel->update($materialId, $teacherId, $payload);
        if (!$ok) {
            if ($newUploadedPath !== '') {
                $this->fileUploadService->deleteFile($newUploadedPath);
            }
            Session::setFlash('error_message', 'Gagal memperbarui bahan ajar.');
            $this->redirect('/guru/bahan-ajar');
        }

        if ($oldPath !== '' && ($newUploadedPath !== '' || $removeFile)) {
            $this->fileUploadService->deleteFile($oldPath);
        }

        $this->accessLogModel->record($teacherId, "Memperbarui bahan ajar #{$materialId} ({$status})");
        Session::setFlash('success_message', 'Bahan ajar berhasil diperbarui.');
        $this->redirect('/guru/bahan-ajar');
    }

    public function toggleStatus(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $existing = $this->materialModel->getByIdForTeacher($materialId, $teacherId);
        if (!$existing) {
            Session::setFlash('error_message', 'Bahan ajar tidak ditemukan atau bukan milik Anda.');
            $this->redirect('/guru/bahan-ajar');
        }

        $newStatus = ($existing['status'] ?? 'Draft') === 'Publish' ? 'Draft' : 'Publish';
        if ($this->materialModel->toggleStatus($materialId, $teacherId, $newStatus)) {
            $this->accessLogModel->record($teacherId, "Mengubah status bahan ajar #{$materialId} menjadi {$newStatus}");
            Session::setFlash('success_message', $newStatus === 'Publish'
                ? 'Bahan ajar dipublikasikan ke siswa.'
                : 'Bahan ajar dikembalikan ke status Draft.');
        } else {
            Session::setFlash('error_message', 'Gagal mengubah status bahan ajar.');
        }

        $fromDetail = (string) $this->request->post('from_detail', '') === '1';
        $this->redirect($fromDetail ? '/guru/bahan-ajar/' . $materialId : '/guru/bahan-ajar');
    }

    public function delete(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $existing = $this->materialModel->getByIdForTeacher($materialId, $teacherId);
        if (!$existing) {
            Session::setFlash('error_message', 'Bahan ajar tidak ditemukan atau bukan milik Anda.');
            $this->redirect('/guru/bahan-ajar');
        }

        $oldPath = (string) ($existing['file_path'] ?? '');
        if ($this->materialModel->delete($materialId, $teacherId)) {
            if ($oldPath !== '') {
                $this->fileUploadService->deleteFile($oldPath);
            }
            $this->accessLogModel->record($teacherId, "Menghapus bahan ajar #{$materialId}: " . (string) ($existing['title'] ?? ''));
            Session::setFlash('success_message', 'Bahan ajar beserta diskusi terkait berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus bahan ajar.');
        }

        $this->redirect('/guru/bahan-ajar');
    }

    public function detail(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $material = $this->materialModel->getByIdForTeacher($materialId, $teacherId);
        if (!$material) {
            http_response_code(403);
            View::render('errors/403');
            return;
        }

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalComments = $this->discussionModel->countByMaterial($materialId);
        $pagination = PaginationHelper::build($totalComments, $page, 15, '/guru/bahan-ajar/' . $materialId);

        $data = $this->baseData('Bahan Ajar', 'Detail Materi');
        $data['material'] = $material;
        $data['viewers'] = $this->materialModel->getViewersForMaterial($materialId, 100);
        $data['discussions'] = $this->discussionModel->getByMaterialPaginated(
            $materialId,
            $pagination['per_page'],
            $pagination['offset']
        );
        $data['pagination'] = $pagination;
        $data['currentUserId'] = $teacherId;

        $this->renderDashboard('guru/bahan-ajar-detail', $data);
    }

    public function download(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $material = $this->materialModel->getByIdForTeacher($materialId, $teacherId);
        if (!$material) {
            http_response_code(403);
            View::render('errors/403');
            return;
        }

        $ok = $this->fileUploadService->streamDownload(
            (string) ($material['file_path'] ?? ''),
            (string) ($material['title'] ?? 'materi-' . $materialId)
        );
        if (!$ok) {
            Session::setFlash('error_message', 'File lampiran tidak ditemukan di server.');
            $this->redirect('/guru/bahan-ajar/' . $materialId);
        }
    }

    public function postComment(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $material = $this->materialModel->getByIdForTeacher($materialId, $teacherId);
        if (!$material) {
            Session::setFlash('error_message', 'Materi tidak ditemukan atau bukan milik Anda.');
            $this->redirect('/guru/bahan-ajar');
        }

        $comment = trim((string) $this->request->post('comment', ''));
        if ($comment === '' || mb_strlen($comment, 'UTF-8') > 2000) {
            Session::setFlash('error_message', 'Komentar tidak boleh kosong dan maksimal 2.000 karakter.');
            $this->redirect('/guru/bahan-ajar/' . $materialId . '#diskusi');
        }

        if ($this->discussionModel->create($materialId, $teacherId, $comment)) {
            Session::setFlash('success_message', 'Tanggapan berhasil dikirim.');
        } else {
            Session::setFlash('error_message', 'Gagal mengirim tanggapan.');
        }

        $this->redirect('/guru/bahan-ajar/' . $materialId . '#diskusi');
    }

    public function deleteComment(string $commentId): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $id = (int) $commentId;
        if ($this->discussionModel->deleteForTeacher($id, $teacherId)) {
            $this->accessLogModel->record($teacherId, "Menghapus komentar diskusi #{$id}");
            Session::setFlash('success_message', 'Komentar berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Komentar tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $materialId = (int) $this->request->post('material_id', 0);
        $fromFeed = (string) $this->request->post('from_feed', '') === '1';
        if ($fromFeed || $materialId <= 0) {
            $this->redirect('/guru/diskusi-materi');
        }
        $this->redirect('/guru/bahan-ajar/' . $materialId . '#diskusi');
    }

    public function discussions(): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $academicYears = $this->academicYearsModel->getAcademicYears();
        $activeYearId = $this->academicYearsModel->getActiveId();

        $rawAy = $this->request->get('ay', 0);
        $selectedAyId = (is_numeric($rawAy) && (int) $rawAy > 0) ? (int) $rawAy : $activeYearId;
        $isActiveSemester = ($selectedAyId === $activeYearId && $activeYearId > 0);

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $total = $this->discussionModel->countRecentForTeacher($teacherId, $selectedAyId);
        $queryPersist = [];
        if ($selectedAyId > 0 && (!$isActiveSemester || $this->request->get('ay') !== null)) {
            $queryPersist['ay'] = (string) $selectedAyId;
        }
        $pagination = PaginationHelper::build($total, $page, 15, '/guru/diskusi-materi', $queryPersist);

        $data = $this->baseData('Diskusi Materi');
        $data['academicYears'] = $academicYears;
        $data['selectedAyId'] = $selectedAyId;
        $data['isActiveSemester'] = $isActiveSemester;
        $data['discussions'] = $this->discussionModel->getRecentForTeacherPaginated(
            $teacherId,
            $pagination['per_page'],
            $pagination['offset'],
            $selectedAyId
        );
        $data['pagination'] = $pagination;

        $this->renderDashboard('guru/diskusi-materi', $data);
    }

    public function lessonPlans(): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $academicYears = $this->academicYearsModel->getAcademicYears();
        $activeYearId = $this->academicYearsModel->getActiveId();

        $rawAy = $this->request->get('ay', 0);
        $selectedAyId = (is_numeric($rawAy) && (int) $rawAy > 0) ? (int) $rawAy : $activeYearId;
        $isActiveSemester = ($selectedAyId === $activeYearId && $activeYearId > 0);
        $search = trim((string) $this->request->get('q', ''));

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $total = $selectedAyId > 0 ? $this->lessonPlanModel->countForTeacher($teacherId, $selectedAyId, $search) : 0;
        $queryPersist = ['q' => $search];
        if ($selectedAyId > 0 && (!$isActiveSemester || $this->request->get('ay') !== null)) {
            $queryPersist['ay'] = (string) $selectedAyId;
        }
        $pagination = PaginationHelper::build($total, $page, 12, '/guru/akses-perencanaan', $queryPersist);

        $data = $this->baseData('Akses Perencanaan');
        $data['academicYears'] = $academicYears;
        $data['selectedAyId'] = $selectedAyId;
        $data['isActiveSemester'] = $isActiveSemester;
        $data['search'] = $search;
        $data['lessonPlans'] = $selectedAyId > 0
            ? $this->lessonPlanModel->getForTeacherPaginated($teacherId, $selectedAyId, $pagination['per_page'], $pagination['offset'], $search)
            : [];
        $data['pagination'] = $pagination;

        $this->renderDashboard('guru/akses-perencanaan', $data);
    }

    public function downloadLessonPlan(string $id): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $planId = (int) $id;
        $plan = $this->lessonPlanModel->getByIdForTeacher($planId, $teacherId);
        if (!$plan) {
            http_response_code(403);
            View::render('errors/403');
            return;
        }

        $baseName = 'RPP-' . (string) ($plan['subject_name'] ?? 'Mapel') . '-' . (string) ($plan['semester'] ?? '');
        $ok = $this->fileUploadService->streamDownload((string) ($plan['file_path'] ?? ''), $baseName);
        if (!$ok) {
            Session::setFlash('error_message', 'Dokumen RPP tidak ditemukan di server.');
            $this->redirect('/guru/akses-perencanaan');
        }
    }
}
