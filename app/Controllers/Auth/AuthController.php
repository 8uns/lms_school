<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Core\Controller;
use App\Core\Session;
use App\Services\AuthService;
use Config\Sidebar;

class AuthController extends Controller
{
    private AuthService $authService;
    private array $data = [];

    public function __construct()
    {
        parent::__construct();
        $this->authService = new AuthService();
    }

    private function redirectByRole(?string $role): never
    {
        switch ($role) {
            case 'SuperAdmin':
                $this->redirect('/administrator/dashboard');
            case 'Admin':
                $this->redirect('/admin/dashboard');
            case 'Guru':
                $this->redirect('/guru/dashboard');
            case 'Siswa':
                $this->redirect('/siswa/dashboard');
            default:
                $this->redirect('/login');
        }
    }

    public function index(): void
    {
        $role = Session::get('role');
        if (Session::get('user_id') && is_string($role)) {
            $this->redirectByRole($role);
        }
        $this->redirect('/login');
    }

    public function coomingSoon(): void
    {
        $this->view('layouts/cooming-soon');
    }

    public function login(): void
    {
        if (Session::get('user_id')) {
            if ((int) Session::get('must_reset_password', 0) === 1) {
                $this->redirect('/reset-password');
            }
            $this->redirectByRole((string) Session::get('role'));
        }

        $this->view('layouts/header');
        $errorMessage = Session::getFlash('error_message');
        $successMessage = Session::getFlash('success_message');
        if ($errorMessage !== null) {
            $this->view('layouts/banner', ['error_message' => $errorMessage]);
        } elseif ($successMessage !== null) {
            $this->view('layouts/banner', ['success_message' => $successMessage]);
        }
        $this->view('auth/login');
        $this->view('layouts/footer');
    }

    public function postLogin(): void
    {
        $username = $this->request->postString('username');
        $password = (string) ($this->request->post('password') ?? '');

        $result = $this->authService->login($username, $password);

        if ($result['success']) {
            if ((int) Session::get('must_reset_password', 0) === 1) {
                $this->redirect('/reset-password');
            }

            $this->redirectByRole((string) Session::get('role'));
        }

        Session::setFlash('error_message', $result['message']);
        $this->redirect('/login');
    }

    public function resetPassword(): void
    {
        $userId = (int) Session::get('user_id', 0);
        if ($userId <= 0) {
            $this->redirect('/login');
        }

        $user = $this->authService->getUserById($userId);

        // Hanya akun dengan must_reset_password = 1 yang boleh mengakses halaman ini
        if (!$user || (int) $user['must_reset_password'] !== 1) {
            Session::set('must_reset_password', 0);
            $this->redirectByRole((string) Session::get('role'));
        }

        $role = (string) Session::get('role', '');
        $this->data['page'] = 'Reset Password';
        $this->data['subpage'] = false;
        $this->data['full_name'] = (string) Session::get('full_name', '');
        $this->data['role'] = $role;
        $this->data['sidebar'] = Sidebar::get()[$role] ?? [];
        $this->renderPage('auth/reset-password', $this->data);
    }

    public function processResetPassword(): void
    {
        $userId = (int) Session::get('user_id', 0);
        if ($userId <= 0) {
            $this->redirect('/login');
        }

        $user = $this->authService->getUserById($userId);
        if (!$user || (int) $user['must_reset_password'] !== 1) {
            Session::set('must_reset_password', 0);
            $this->redirectByRole((string) Session::get('role'));
        }

        $password = (string) ($this->request->post('password') ?? '');
        $confirm = (string) ($this->request->post('confirm_password') ?? '');

        $result = $this->authService->resetPassword($userId, $password, $confirm);

        if ($result['success']) {
            // Hapus sesi lama terlebih dahulu agar flash message tidak ikut terhapus
            $this->authService->logout();
            Session::setFlash('success_message', 'Password berhasil diperbarui. Silakan login kembali.');
            $this->redirect('/login');
        }

        // Jangan pernah memantulkan kembali password plaintext ke view
        $this->data['errors'] = $result['errors'];
        $this->resetPassword();
    }

    public function logout(): void
    {
        $this->authService->logout();
        $this->redirect('/login');
    }

    public function notfound(): void
    {
        http_response_code(404);
        $this->renderPage('errors/404');
    }
}
