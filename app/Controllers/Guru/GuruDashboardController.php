<?php

declare(strict_types=1);

namespace App\Controllers\Guru;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\AssessmentsModel;
use App\Models\AssessmentSubmissionModel;
use App\Models\QuestionBankModel;
use Config\Sidebar;

class GuruDashboardController extends Controller
{
    private AcademicyearsModel $academicYearsModel;
    private AssessmentsModel $assessmentsModel;
    private QuestionBankModel $questionBankModel;
    private AssessmentSubmissionModel $submissionModel;

    public function __construct()
    {
        parent::__construct();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->assessmentsModel = new AssessmentsModel();
        $this->questionBankModel = new QuestionBankModel();
        $this->submissionModel = new AssessmentSubmissionModel();
    }

    private function baseViewData(string $page): array
    {
        $role = (string) Session::get('role', '');
        return [
            'page' => $page,
            'subpage' => false,
            'full_name' => (string) Session::get('full_name', ''),
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'activeYear' => $this->academicYearsModel->getActiveAcademicYears(),
        ];
    }

    public function index(): void
    {
        $teacherId = (int) Session::get('user_id', 0);
        $data = $this->baseViewData('Dashboard');
        $activeYearId = is_array($data['activeYear']) ? (int) $data['activeYear']['id'] : 0;

        $assignedList = $this->assessmentsModel->getTeacherAssignmentsForTeacher($teacherId, $activeYearId);
        $data['teacherName'] = $data['full_name'];
        $data['assignedList'] = $assignedList;
        $data['totalAssignedClasses'] = count($assignedList);
        $data['totalQuestions'] = $this->questionBankModel->countByTeacher($teacherId, $activeYearId);
        $data['totalTeachingMaterials'] = 0;
        $data['totalPendingGrading'] = $this->submissionModel->countPendingGradingForTeacher($teacherId);

        $this->renderDashboard('guru/dashboard', $data);
    }

    public function bahanAjar(): void
    {
        $this->renderDashboard('guru/bahan-ajar', $this->baseViewData('Bahan Ajar'));
    }

    public function diskusiMateri(): void
    {
        $this->renderDashboard('guru/diskusi-materi', $this->baseViewData('Diskusi Materi'));
    }

    public function aksesPerencanaan(): void
    {
        $this->renderDashboard('guru/akses-perencanaan', $this->baseViewData('Akses Perencanaan'));
    }
}
