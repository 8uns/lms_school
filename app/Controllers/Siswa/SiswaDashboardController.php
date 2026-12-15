<?php

declare(strict_types=1);

namespace App\Controllers\Siswa;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\MaterialDiscussionModel;
use App\Models\StudentclassesModel;
use App\Models\TeachingMaterialModel;
use App\Services\ExamService;
use Config\Sidebar;

class SiswaDashboardController extends Controller
{
    private StudentclassesModel $studentclassesModel;
    private AcademicyearsModel $academicYearsModel;
    private ExamService $examService;
    private TeachingMaterialModel $materialModel;
    private MaterialDiscussionModel $discussionModel;

    public function __construct()
    {
        parent::__construct();
        $this->studentclassesModel = new StudentclassesModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->examService = new ExamService();
        $this->materialModel = new TeachingMaterialModel();
        $this->discussionModel = new MaterialDiscussionModel();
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
        $data = $this->baseViewData('Dashboard');
        $studentId = (int) Session::get('user_id', 0);
        $activeYearId = is_array($data['activeYear']) ? (int) $data['activeYear']['id'] : 0;

        $classroom = ($studentId > 0 && $activeYearId > 0)
            ? $this->studentclassesModel->getStudentClassroom($studentId, $activeYearId)
            : false;

        $assessments = $this->examService->getAvailableAssessmentsForStudent($studentId, $activeYearId);
        $history = $this->examService->getStudentHistoryWithVisibility($studentId);
        $visibleGrades = array_values(array_filter(
            $history,
            static fn (array $row): bool => !empty($row['can_view_result']) && $row['total_score'] !== null
        ));

        $data['student_classes'] = is_array($classroom) ? [$classroom] : [];
        $data['materialsViewedCount'] = $this->materialModel->countViewedByStudent($studentId, $activeYearId);
        $data['assessments'] = $assessments;
        $data['grades'] = $visibleGrades;
        $data['discussionsCount'] = $this->discussionModel->countRecentForStudent($studentId, $activeYearId);

        $this->renderDashboard('siswa/dashboard', $data);
    }
}
