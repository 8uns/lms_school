<?php

declare(strict_types=1);

namespace App\Controllers\Siswa;

use App\Core\Controller;
use App\Core\Session;
use App\Core\View;
use App\Models\AcademicyearsModel;
use App\Models\MaterialDiscussionModel;
use App\Models\StudentclassesModel;
use App\Models\TeachingMaterialModel;
use App\Services\FileUploadService;
use App\Services\PaginationHelper;
use Config\Sidebar;

class SiswaMaterialController extends Controller
{
    private TeachingMaterialModel $materialModel;
    private MaterialDiscussionModel $discussionModel;
    private AcademicyearsModel $academicYearsModel;
    private StudentclassesModel $studentclassesModel;
    private FileUploadService $fileUploadService;

    public function __construct()
    {
        parent::__construct();
        $this->materialModel = new TeachingMaterialModel();
        $this->discussionModel = new MaterialDiscussionModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->studentclassesModel = new StudentclassesModel();
        $this->fileUploadService = new FileUploadService();
    }

    private function baseData(string $page, string|false $subpage = false): array
    {
        $role = (string) Session::get('role', '');
        $activeYear = $this->academicYearsModel->getActiveAcademicYears();
        return [
            'page' => $page,
            'subpage' => $subpage,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'activeYear' => is_array($activeYear) ? $activeYear : null,
        ];
    }

    public function index(): void
    {
        $studentId = (int) Session::get('user_id', 0);
        $data = $this->baseData('Materi Pembelajaran');
        $activeYearId = is_array($data['activeYear']) ? (int) $data['activeYear']['id'] : 0;

        $classroom = ($studentId > 0 && $activeYearId > 0)
            ? $this->studentclassesModel->getStudentClassroom($studentId, $activeYearId)
            : false;

        $search = trim((string) $this->request->get('q', ''));
        $rawSubject = $this->request->get('subject_id', 0);
        $subjectId = (is_numeric($rawSubject) && (int) $rawSubject > 0) ? (int) $rawSubject : 0;

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalFiltered = $this->materialModel->countForStudentFiltered($studentId, $activeYearId, $search, $subjectId);
        $queryPersist = [
            'q' => $search,
            'subject_id' => $subjectId > 0 ? (string) $subjectId : '',
        ];
        $pagination = PaginationHelper::build($totalFiltered, $page, 12, '/siswa/materi', $queryPersist);

        $data['classroom'] = is_array($classroom) ? $classroom : null;
        $data['search'] = $search;
        $data['subjectId'] = $subjectId;
        $data['subjects'] = $this->materialModel->getSubjectsForStudent($studentId, $activeYearId);
        $data['totalAllMaterials'] = $this->materialModel->countForStudentFiltered($studentId, $activeYearId);
        $data['viewedCount'] = $this->materialModel->countViewedByStudent($studentId, $activeYearId);
        $data['materials'] = $this->materialModel->getForStudentPaginated(
            $studentId,
            $activeYearId,
            $pagination['per_page'],
            $pagination['offset'],
            $search,
            $subjectId
        );
        $data['pagination'] = $pagination;

        $this->renderDashboard('siswa/materi', $data);
    }

    public function detail(string $id): void
    {
        $studentId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $material = $this->materialModel->getByIdForStudent($materialId, $studentId);
        if (!$material) {
            http_response_code(403);
            View::render('errors/403');
            return;
        }

        // Catat jejak baca secara idempoten (1 baris per siswa per materi)
        $this->materialModel->recordViewOnce($materialId, $studentId);

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalComments = $this->discussionModel->countByMaterial($materialId);
        $pagination = PaginationHelper::build($totalComments, $page, 15, '/siswa/materi/' . $materialId);

        $data = $this->baseData('Materi Pembelajaran', 'Detail Materi');
        $data['material'] = $material;
        $data['discussions'] = $this->discussionModel->getByMaterialPaginated(
            $materialId,
            $pagination['per_page'],
            $pagination['offset']
        );
        $data['pagination'] = $pagination;
        $data['currentUserId'] = $studentId;

        $this->renderDashboard('siswa/materi-detail', $data);
    }

    public function download(string $id): void
    {
        $studentId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $material = $this->materialModel->getByIdForStudent($materialId, $studentId);
        if (!$material) {
            http_response_code(403);
            View::render('errors/403');
            return;
        }

        $this->materialModel->recordViewOnce($materialId, $studentId);

        $ok = $this->fileUploadService->streamDownload(
            (string) ($material['file_path'] ?? ''),
            (string) ($material['title'] ?? 'materi-' . $materialId)
        );
        if (!$ok) {
            Session::setFlash('error_message', 'File lampiran tidak tersedia di server.');
            $this->redirect('/siswa/materi/' . $materialId);
        }
    }

    public function postComment(string $id): void
    {
        $studentId = (int) Session::get('user_id', 0);
        $materialId = (int) $id;
        $material = $this->materialModel->getByIdForStudent($materialId, $studentId);
        if (!$material) {
            Session::setFlash('error_message', 'Materi tidak ditemukan atau tidak tersedia untuk kelas Anda.');
            $this->redirect('/siswa/materi');
        }

        $comment = trim((string) $this->request->post('comment', ''));
        if ($comment === '' || mb_strlen($comment, 'UTF-8') > 2000) {
            Session::setFlash('error_message', 'Komentar tidak boleh kosong dan maksimal 2.000 karakter.');
            $this->redirect('/siswa/materi/' . $materialId . '#diskusi');
        }

        if ($this->discussionModel->create($materialId, $studentId, $comment)) {
            Session::setFlash('success_message', 'Komentar berhasil dikirim.');
        } else {
            Session::setFlash('error_message', 'Gagal mengirim komentar.');
        }

        $this->redirect('/siswa/materi/' . $materialId . '#diskusi');
    }

    public function deleteComment(string $commentId): void
    {
        $studentId = (int) Session::get('user_id', 0);
        $id = (int) $commentId;

        if ($this->discussionModel->deleteOwnComment($id, $studentId)) {
            Session::setFlash('success_message', 'Komentar Anda berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Komentar tidak ditemukan atau bukan milik Anda.');
        }

        $materialId = (int) $this->request->post('material_id', 0);
        $fromFeed = (string) $this->request->post('from_feed', '') === '1';
        if ($fromFeed || $materialId <= 0) {
            $this->redirect('/siswa/diskusi');
        }
        $this->redirect('/siswa/materi/' . $materialId . '#diskusi');
    }

    public function discussions(): void
    {
        $studentId = (int) Session::get('user_id', 0);
        $data = $this->baseData('Diskusi Saya');
        $activeYearId = is_array($data['activeYear']) ? (int) $data['activeYear']['id'] : 0;

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $total = $this->discussionModel->countRecentForStudent($studentId, $activeYearId);
        $pagination = PaginationHelper::build($total, $page, 15, '/siswa/diskusi');

        $data['discussions'] = $this->discussionModel->getRecentForStudentPaginated(
            $studentId,
            $activeYearId,
            $pagination['per_page'],
            $pagination['offset']
        );
        $data['pagination'] = $pagination;
        $data['currentUserId'] = $studentId;

        $this->renderDashboard('siswa/diskusi', $data);
    }
}
