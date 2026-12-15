<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Models\ClassroomModel;
use App\Models\StudentclassesModel;
use App\Models\SubjectModel;
use App\Models\UserModel;
use App\Services\ExcelExportService;
use App\Services\PaginationHelper;
use Config\Sidebar;

class AdminRecapController extends Controller
{
    private StudentclassesModel $studentclassesModel;
    private ClassroomModel $classroomModel;
    private AcademicyearsModel $academicYearsModel;
    private SubjectModel $subjectModel;
    private UserModel $userModel;
    private AccessLogModel $accessLogModel;
    private ExcelExportService $excelExportService;

    public function __construct()
    {
        parent::__construct();
        $this->studentclassesModel = new StudentclassesModel();
        $this->classroomModel = new ClassroomModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->subjectModel = new SubjectModel();
        $this->userModel = new UserModel();
        $this->accessLogModel = new AccessLogModel();
        $this->excelExportService = new ExcelExportService();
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

        $selectedAyObj = $activeYear;
        foreach ($academicYears as $ay) {
            if ((int) $ay['id'] === $selectedAyId) {
                $selectedAyObj = $ay;
                break;
            }
        }

        $rawClass = $this->request->get('classroom_id', 0);
        $classroomId = (is_numeric($rawClass) && (int) $rawClass > 0) ? (int) $rawClass : 0;
        $search = trim((string) $this->request->get('q', ''));

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalFiltered = $this->studentclassesModel->countRecapStudentsFiltered($selectedAyId, $classroomId, $search);
        $queryPersist = [
            'q' => $search,
            'classroom_id' => $classroomId > 0 ? (string) $classroomId : '',
        ];
        if ($selectedAyId > 0 && (!$isActiveSemester || $this->request->get('ay') !== null)) {
            $queryPersist['ay'] = (string) $selectedAyId;
        }
        $pagination = PaginationHelper::build($totalFiltered, $page, 15, '/admin/rekap-data', $queryPersist);

        $data = [
            'page' => 'Rekapitulasi Data',
            'subpage' => false,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'academic_years' => $academicYears,
            'selectedAyId' => $selectedAyId,
            'isActiveSemester' => $isActiveSemester,
            'selectedAy' => is_array($selectedAyObj) ? $selectedAyObj : null,
            'classrooms' => $this->classroomModel->getClass(),
            'classroomId' => $classroomId,
            'search' => $search,
            'totalStudents' => $selectedAyId > 0 ? $this->studentclassesModel->getStudentCountByAcademicYear($selectedAyId) : 0,
            'totalTeachers' => $this->userModel->countUsersByRole('Guru'),
            'totalClassrooms' => $this->classroomModel->countClassrooms(),
            'totalSubjects' => $this->subjectModel->countSubjects(),
            'classVII' => $selectedAyId > 0 ? $this->studentclassesModel->getActiveStudentsByGrade('VII', $selectedAyId) : 0,
            'classVIII' => $selectedAyId > 0 ? $this->studentclassesModel->getActiveStudentsByGrade('VIII', $selectedAyId) : 0,
            'classIX' => $selectedAyId > 0 ? $this->studentclassesModel->getActiveStudentsByGrade('IX', $selectedAyId) : 0,
            'classDistribution' => $selectedAyId > 0 ? $this->studentclassesModel->getStudentCountPerClasssYearId($selectedAyId) : [],
            'students' => $this->studentclassesModel->getRecapStudentsPaginated(
                $selectedAyId,
                $pagination['per_page'],
                $pagination['offset'],
                $classroomId,
                $search
            ),
            'pagination' => $pagination,
        ];

        $this->renderDashboard('admin/rekap-data', $data);
    }

    public function export(): void
    {
        $academicYears = $this->academicYearsModel->getAcademicYears();
        $activeYearId = $this->academicYearsModel->getActiveId();

        $rawAy = $this->request->get('ay', 0);
        $selectedAyId = (is_numeric($rawAy) && (int) $rawAy > 0) ? (int) $rawAy : $activeYearId;
        $rawClass = $this->request->get('classroom_id', 0);
        $classroomId = (is_numeric($rawClass) && (int) $rawClass > 0) ? (int) $rawClass : 0;
        $search = trim((string) $this->request->get('q', ''));
        $format = strtolower(trim((string) $this->request->get('format', 'xlsx')));

        $ayLabel = 'Periode';
        foreach ($academicYears as $ay) {
            if ((int) $ay['id'] === $selectedAyId) {
                $ayLabel = (string) $ay['year_name'] . ' ' . (string) $ay['semester'];
                break;
            }
        }

        $records = $this->studentclassesModel->getRecapStudentsPaginated($selectedAyId, 2000, 0, $classroomId, $search);
        $headers = ['No', 'NISN', 'Nama Lengkap Siswa', 'Kelas', 'Tahun Ajaran', 'Semester'];
        $rows = [];
        $no = 1;
        foreach ($records as $r) {
            $rows[] = [
                $no++,
                (string) ($r['nisn'] ?? '-'),
                (string) ($r['full_name'] ?? '-'),
                (string) ($r['class_name'] ?? '-'),
                (string) ($r['year_name'] ?? '-'),
                (string) ($r['semester'] ?? '-'),
            ];
        }

        $this->accessLogModel->record(
            (int) Session::get('user_id'),
            "Mengekspor rekapitulasi siswa ({$format}) TA #{$selectedAyId} (" . count($rows) . ' baris)'
        );

        $fileName = 'Rekap-Siswa-' . preg_replace('/[^a-zA-Z0-9]+/', '-', $ayLabel) . '-' . date('Ymd');
        if ($format === 'csv') {
            $this->excelExportService->downloadCsv($fileName, $headers, $rows);
        }

        $this->excelExportService->downloadXlsx(
            $fileName,
            'Rekap Siswa',
            $headers,
            $rows,
            [
                'REKAPITULASI DATA SISWA — ' . mb_strtoupper(school_name(), 'UTF-8'),
                'Semester / Tahun Ajaran: ' . $ayLabel,
                'Dicetak pada: ' . date('d/m/Y H:i') . ' WIT · Total: ' . count($rows) . ' siswa',
            ]
        );
    }
}
