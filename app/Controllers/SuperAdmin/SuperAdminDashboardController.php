<?php

declare(strict_types=1);

namespace App\Controllers\SuperAdmin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Models\SubjectModel;
use App\Models\UserModel;
use Config\Sidebar;

class SuperAdminDashboardController extends Controller
{
    private UserModel $userModel;
    private AccessLogModel $accessLogModel;
    private AcademicyearsModel $academicYearsModel;
    private SubjectModel $subjectModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
        $this->accessLogModel = new AccessLogModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->subjectModel = new SubjectModel();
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
        ];
    }

    public function index(): void
    {
        $data = $this->baseViewData('Dashboard');
        $activeYear = $this->academicYearsModel->getActiveAcademicYears();
        $data['active_academic_year'] = is_array($activeYear)
            ? ($activeYear['year_name'] . ' - ' . $activeYear['semester'])
            : 'Belum diatur';
        $data['total_admin'] = $this->userModel->countUsersByRole('Admin') + $this->userModel->countUsersByRole('SuperAdmin');
        $data['total_guru'] = $this->userModel->countUsersByRole('Guru');
        $data['total_siswa'] = $this->userModel->countUsersByRole('Siswa');
        $data['logs_today'] = $this->accessLogModel->countToday();
        $data['deleted_records'] = $this->userModel->countDeletedUsers();
        $data['deleted_subjects_count'] = $this->subjectModel->countDeleted();
        $data['inactive_academic_years_count'] = $this->academicYearsModel->countInactive();
        $data['recent_logs'] = $this->accessLogModel->getLatest(10);

        $this->renderDashboard('superadmin/dashboard', $data);
    }

    public function userAdmin(): void
    {
        $data = $this->baseViewData('Akun Admin');
        $data['user'] = $this->userModel->getUserAdmin();
        $this->renderDashboard('superadmin/user-admin', $data);
    }

    public function logs(): void
    {
        $data = $this->baseViewData('Monitoring Log System');
        $data['logs'] = $this->accessLogModel->getLatest(200);
        $this->renderDashboard('superadmin/logs', $data);
    }

    public function createAdmin(): void
    {
        $role = $this->request->postString('role', 'Admin');
        if (!in_array($role, ['Admin', 'SuperAdmin'], true)) {
            $role = 'Admin';
        }

        $payload = [
            'username' => $this->request->postString('username'),
            'full_name' => $this->request->postString('full_name'),
            'password' => (string) ($this->request->post('password') ?? ''),
            'role' => $role,
        ];

        if ($this->userModel->create($payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), "Menambah akun {$role}: " . $payload['username']);
            Session::setFlash('success_message', 'Akun berhasil ditambahkan.');
        } else {
            Session::setFlash('error_message', 'Gagal menambahkan akun. Pastikan data valid dan username belum digunakan.');
        }
        $this->redirect('/administrator/user/admin');
    }

    public function updateAdmin(string $id): void
    {
        $targetId = (int) $id;
        $role = $this->request->postString('role', 'Admin');
        if (!in_array($role, ['Admin', 'SuperAdmin'], true)) {
            Session::setFlash('error_message', 'Role tidak valid.');
            $this->redirect('/administrator/user/admin');
        }

        $payload = [
            'username' => $this->request->postString('username'),
            'full_name' => $this->request->postString('full_name'),
            'role' => $role,
        ];

        if ($targetId > 0 && $this->userModel->update($targetId, $payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengubah akun admin ID #' . $targetId);
            Session::setFlash('success_message', 'Akun admin berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui akun admin.');
        }
        $this->redirect('/administrator/user/admin');
    }

    public function updatePassword(string $id): void
    {
        $targetId = (int) $id;
        $password = (string) ($this->request->post('password') ?? '');

        if ($targetId > 0 && $password !== '' && $this->userModel->updatePass($targetId, ['password' => $password, 'must_reset_password' => 1], ['Admin', 'SuperAdmin'])) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengubah password akun admin ID #' . $targetId);
            Session::setFlash('success_message', 'Password berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui password.');
        }
        $this->redirect('/administrator/user/admin');
    }

    public function deleteAdmin(string $id): void
    {
        $targetId = (int) $id;
        $currentUserId = (int) Session::get('user_id', 0);

        if ($targetId <= 0 || $targetId === $currentUserId) {
            Session::setFlash('error_message', 'Tidak dapat menghapus akun yang sedang digunakan.');
            $this->redirect('/administrator/user/admin');
        }

        $targetUser = $this->userModel->getById($targetId);
        if (
            $targetUser
            && $targetUser['role'] === 'SuperAdmin'
            && $this->userModel->countUsersByRole('SuperAdmin') <= 1
        ) {
            Session::setFlash('error_message', 'Tidak dapat menghapus satu-satunya akun SuperAdmin aktif.');
            $this->redirect('/administrator/user/admin');
        }

        if ($this->userModel->deleteByRole($targetId, ['Admin', 'SuperAdmin'])) {
            $this->accessLogModel->record($currentUserId, 'Menghapus akun admin ID #' . $targetId);
            Session::setFlash('success_message', 'Akun admin berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus akun admin.');
        }
        $this->redirect('/administrator/user/admin');
    }
}
