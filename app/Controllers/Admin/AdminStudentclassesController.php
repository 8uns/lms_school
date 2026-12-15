<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Models\ClassroomModel;
use App\Models\StudentclassesModel;
use App\Services\PaginationHelper;
use App\Services\StudentclassesService;
use Config\Sidebar;

class AdminStudentclassesController extends Controller
{
    private StudentclassesModel $studentclassesModel;
    private ClassroomModel $classroomModel;
    private AcademicyearsModel $academicYearsModel;
    private StudentclassesService $studentclassesService;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->studentclassesModel = new StudentclassesModel();
        $this->classroomModel = new ClassroomModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->studentclassesService = new StudentclassesService();
        $this->accessLogModel = new AccessLogModel();
    }

    public function index(mixed $academic_year_id = null): void
    {
        $role = (string) Session::get('role', '');
        $resolvedAyId = $this->studentclassesService->getAcademicyearId($academic_year_id);

        $data['page'] = 'Rombel Siswa';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['studentclasses'] = $this->studentclassesService->getStudentCountPerClasss($resolvedAyId);
        $data['classrooms'] = $this->classroomModel->getClass();
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['academic_year_id'] = $resolvedAyId;

        $this->renderDashboard('admin/rombel-siswa', $data);
    }

    public function studentByClass(string $classroom_id, mixed $academic_year_id = null): void
    {
        $classroomId = (int) $classroom_id;
        $classroom = $this->classroomModel->getById($classroomId);
        if (!$classroom) {
            Session::setFlash('error_message', 'Data kelas tidak ditemukan.');
            $this->redirect('/admin/rombel-siswa');
        }

        $resolvedAyId = $this->studentclassesService->getAcademicyearId($academic_year_id);
        $role = (string) Session::get('role', '');
        $search = trim((string) ($this->request->get('q', '')));
        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $basePath = "/admin/rombel-siswa/class/{$classroomId}/ay/{$resolvedAyId}";
        $totalInClassAll = $this->studentclassesModel->countStudentInClassroomFiltered($classroomId, $resolvedAyId, '');
        $totalFiltered = $search === ''
            ? $totalInClassAll
            : $this->studentclassesModel->countStudentInClassroomFiltered($classroomId, $resolvedAyId, $search);
        $pagination = PaginationHelper::build($totalFiltered, $page, 15, $basePath, ['q' => $search]);

        $data['page'] = 'Rombel Siswa';
        $data['classrooms'] = $classroom;
        $data['subpage'] = 'Siswa Kelas ' . $classroom['class_name'];
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['academic_year_id'] = $resolvedAyId;
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $data['studentInClass'] = $this->studentclassesModel->getStudentInClassroomPaginated(
            $classroomId,
            $resolvedAyId,
            $pagination['per_page'],
            $pagination['offset'],
            $search
        );
        $data['total_in_class'] = $totalInClassAll;
        $data['students'] = $this->studentclassesModel->getStudentDontHaveClassroom($resolvedAyId);
        $data['search'] = $search;
        $data['pagination'] = $pagination;

        $this->renderDashboard('admin/rombel-siswa-kelas', $data);
    }

    public function createRombelSiswa(): void
    {
        $classroomId = $this->request->postInt('classroom_id');
        $academicYearId = $this->request->postInt('academic_year_id');
        $studentIds = $this->request->post('student_id', []);

        $inserted = $this->studentclassesService->create([
            'student_id' => $studentIds,
            'classroom_id' => $classroomId,
            'academic_year_id' => $academicYearId,
        ]);

        if ($inserted > 0) {
            $this->accessLogModel->record(
                (int) Session::get('user_id'),
                "Menambahkan {$inserted} siswa ke kelas ID #{$classroomId} (TA #{$academicYearId})"
            );
            Session::setFlash('success_message', "Berhasil menambahkan {$inserted} siswa ke rombel.");
        } else {
            Session::setFlash('error_message', 'Tidak ada siswa yang ditambahkan. Pilih minimal satu siswa.');
        }

        if ($classroomId > 0 && $academicYearId > 0) {
            $this->redirect('/admin/rombel-siswa/class/' . $classroomId . '/ay/' . $academicYearId);
        }
        $this->redirect('/admin/rombel-siswa');
    }

    public function deleteRombelSiswa(string $id, string $classroom_id, string $academic_year_id): void
    {
        $targetId = (int) $id;
        $classroomId = (int) $classroom_id;
        $academicYearId = (int) $academic_year_id;

        if ($targetId > 0 && $this->studentclassesModel->delete($targetId)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengeluarkan siswa dari rombel ID #' . $targetId);
            Session::setFlash('success_message', 'Siswa berhasil dikeluarkan dari kelas.');
        } else {
            Session::setFlash('error_message', 'Gagal mengeluarkan siswa dari kelas.');
        }

        if ($classroomId > 0 && $academicYearId > 0) {
            $this->redirect('/admin/rombel-siswa/class/' . $classroomId . '/ay/' . $academicYearId);
        }
        $this->redirect('/admin/rombel-siswa');
    }

    public function duplicateRombel(): void
    {
        $sourceAyId = $this->request->postInt('source_academic_year_id');
        $targetAyId = $this->request->postInt('target_academic_year_id');

        if ($sourceAyId <= 0 || $targetAyId <= 0 || $sourceAyId === $targetAyId) {
            Session::setFlash('error_message', 'Pilih periode semester sumber dan tujuan yang berbeda.');
            $this->redirect('/admin/rombel-siswa' . ($targetAyId > 0 ? '/' . $targetAyId : ''));
        }

        $copied = $this->studentclassesModel->duplicateFromAcademicYear($sourceAyId, $targetAyId);
        if ($copied > 0) {
            $this->accessLogModel->record(
                (int) Session::get('user_id'),
                "Menduplikasi {$copied} rombel siswa dari TA #{$sourceAyId} ke TA #{$targetAyId}"
            );
            Session::setFlash('success_message', "Berhasil menduplikasi {$copied} data rombel siswa ke semester tujuan (siswa yang sudah terdaftar otomatis dilewati).");
        } else {
            Session::setFlash('error_message', 'Tidak ada data rombel baru yang disalin (semester sumber kosong atau seluruh siswa sudah terdaftar di semester tujuan).');
        }

        $this->redirect('/admin/rombel-siswa/' . $targetAyId);
    }
}
