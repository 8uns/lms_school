<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Models\ClassroomModel;
use App\Models\SubjectModel;
use App\Models\TeacherassignmentsModel;
use App\Models\UserModel;
use App\Services\PaginationHelper;
use Config\Sidebar;

class AdminTeacherassignmentsController extends Controller
{
    private TeacherassignmentsModel $teacherassignmentsModel;
    private ClassroomModel $classroomModel;
    private AcademicyearsModel $academicYearsModel;
    private SubjectModel $subjectModel;
    private UserModel $userModel;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->teacherassignmentsModel = new TeacherassignmentsModel();
        $this->classroomModel = new ClassroomModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->subjectModel = new SubjectModel();
        $this->userModel = new UserModel();
        $this->accessLogModel = new AccessLogModel();
    }

    public function index(mixed $academic_year_id = 0): void
    {
        $resolvedAyId = (int) $academic_year_id;
        if ($resolvedAyId <= 0) {
            $resolvedAyId = $this->academicYearsModel->getActiveId();
        }

        $search = trim((string) ($this->request->get('q', '')));
        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $basePath = $resolvedAyId > 0 ? '/admin/penugasan-guru/' . $resolvedAyId : '/admin/penugasan-guru';
        $totalFiltered = $this->teacherassignmentsModel->countByAcademicYearFiltered($resolvedAyId, $search);
        $pagination = PaginationHelper::build($totalFiltered, $page, 15, $basePath, ['q' => $search]);

        $role = (string) Session::get('role', '');
        $data['page'] = 'Penugasan Guru';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['teacher_assignments'] = $this->teacherassignmentsModel->getPaginatedByAcademicYear(
            $resolvedAyId,
            $pagination['per_page'],
            $pagination['offset'],
            $search
        );
        $data['assignment_stats'] = $this->teacherassignmentsModel->getStatsByAcademicYear($resolvedAyId);
        $data['classrooms'] = $this->classroomModel->getClass();
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['subject'] = $this->subjectModel->getSubjects();
        $data['guru'] = $this->userModel->getGuru();
        $data['academic_year_id'] = $resolvedAyId;
        $data['search'] = $search;
        $data['pagination'] = $pagination;

        $this->renderDashboard('admin/penugasan-guru', $data);
    }

    public function createPenugasanGuru(): void
    {
        $payload = [
            'teacher_id' => $this->request->postInt('teacher_id'),
            'subject_id' => $this->request->postInt('subject_id'),
            'classroom_id' => $this->request->postInt('classroom_id'),
            'academic_year_id' => $this->request->postInt('academic_year_id'),
        ];

        if ($this->teacherassignmentsModel->create($payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menambah penugasan guru ID #' . $payload['teacher_id']);
            Session::setFlash('success_message', 'Penugasan guru berhasil ditambahkan.');
        } else {
            Session::setFlash('error_message', 'Gagal menambahkan penugasan guru (mungkin kombinasi sudah terdaftar).');
        }
        $this->redirect('/admin/penugasan-guru');
    }

    public function updatePenugasanGuru(string $id): void
    {
        $targetId = (int) $id;
        $payload = [
            'teacher_id' => $this->request->postInt('teacher_id'),
            'subject_id' => $this->request->postInt('subject_id'),
            'classroom_id' => $this->request->postInt('classroom_id'),
            'academic_year_id' => $this->request->postInt('academic_year_id'),
        ];

        if ($targetId > 0 && $this->teacherassignmentsModel->update($targetId, $payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengubah penugasan guru ID #' . $targetId);
            Session::setFlash('success_message', 'Penugasan guru berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui penugasan guru (mungkin kombinasi sudah terdaftar).');
        }
        $this->redirect('/admin/penugasan-guru');
    }

    public function deletePenugasanGuru(string $id): void
    {
        $targetId = (int) $id;
        if ($targetId > 0 && $this->teacherassignmentsModel->delete($targetId)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menghapus penugasan guru ID #' . $targetId);
            Session::setFlash('success_message', 'Penugasan guru berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus penugasan guru (mungkin sudah dipakai di materi atau asesmen).');
        }
        $this->redirect('/admin/penugasan-guru');
    }

    public function duplicatePenugasan(): void
    {
        $sourceAyId = $this->request->postInt('source_academic_year_id');
        $targetAyId = $this->request->postInt('target_academic_year_id');

        if ($sourceAyId <= 0 || $targetAyId <= 0 || $sourceAyId === $targetAyId) {
            Session::setFlash('error_message', 'Pilih periode semester sumber dan tujuan yang berbeda.');
            $this->redirect('/admin/penugasan-guru' . ($targetAyId > 0 ? '/' . $targetAyId : ''));
        }

        $copied = $this->teacherassignmentsModel->duplicateFromAcademicYear($sourceAyId, $targetAyId);
        if ($copied > 0) {
            $this->accessLogModel->record(
                (int) Session::get('user_id'),
                "Menduplikasi {$copied} penugasan guru dari TA #{$sourceAyId} ke TA #{$targetAyId}"
            );
            Session::setFlash('success_message', "Berhasil menduplikasi {$copied} penugasan guru ke semester tujuan (duplikat otomatis dilewati).");
        } else {
            Session::setFlash('error_message', 'Tidak ada penugasan baru yang disalin (semester sumber kosong atau seluruh penugasan sudah ada di semester tujuan).');
        }

        $this->redirect('/admin/penugasan-guru/' . $targetAyId);
    }
}
