<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use App\Models\StudentclassesModel;
use App\Models\UserModel;
use App\Services\AuthService;
use Config\Sidebar;

class ProfileController extends Controller
{
    private UserModel $userModel;
    private AuthService $authService;
    private AccessLogModel $accessLogModel;
    private AcademicyearsModel $academicYearsModel;
    private StudentclassesModel $studentclassesModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
        $this->authService = new AuthService();
        $this->accessLogModel = new AccessLogModel();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->studentclassesModel = new StudentclassesModel();
    }

    public function index(): void
    {
        $userId = (int) Session::get('user_id', 0);
        $role = (string) Session::get('role', '');
        $user = $this->userModel->getById($userId);

        if (!$user) {
            Session::destroy();
            $this->redirect('/login');
        }

        $classroomName = null;
        if ($role === 'Siswa') {
            $activeYearId = $this->academicYearsModel->getActiveId();
            if ($activeYearId > 0) {
                $cls = $this->studentclassesModel->getStudentClassroom($userId, $activeYearId);
                if (is_array($cls) && !empty($cls['class_name'])) {
                    $classroomName = (string) $cls['class_name'];
                }
            }
        }

        $data = [
            'page' => 'Edit Profil',
            'subpage' => false,
            'full_name' => (string) $user['full_name'],
            'role' => $role,
            'sidebar' => Sidebar::get()[$role] ?? [],
            'user' => $user,
            'classroomName' => $classroomName,
        ];

        $this->renderDashboard('layouts/profil', $data);
    }

    public function updateProfile(): void
    {
        $userId = (int) Session::get('user_id', 0);
        $fullName = trim($this->request->postString('full_name'));

        if (mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 100) {
            Session::setFlash('error_message', 'Nama lengkap harus antara 2 sampai 100 karakter.');
            $this->redirect('/profil');
        }

        if ($this->userModel->updateOwnFullName($userId, $fullName)) {
            Session::set('full_name', $fullName);
            $this->accessLogModel->record($userId, 'Memperbarui nama profil sendiri');
            Session::setFlash('success_message', 'Profil berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui profil. Silakan coba lagi.');
        }

        $this->redirect('/profil');
    }

    public function updatePassword(): void
    {
        $userId = (int) Session::get('user_id', 0);
        $currentPassword = (string) ($this->request->post('current_password') ?? '');
        $newPassword = (string) ($this->request->post('new_password') ?? '');
        $confirmPassword = (string) ($this->request->post('confirm_password') ?? '');

        $res = $this->authService->changeOwnPassword($userId, $currentPassword, $newPassword, $confirmPassword);
        if ($res['success']) {
            Session::setFlash('success_message', 'Password berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', implode(' · ', $res['errors']));
        }

        $this->redirect('/profil');
    }
}
