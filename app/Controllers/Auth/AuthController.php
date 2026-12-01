<?php

namespace App\Controllers\Auth;

use App\Core\Controller;
use App\Core\Session;
use App\Services\AuthService;
use Config\Sidebar;

class AuthController extends Controller
{
    private AuthService $authService;
    private $data;

    public function __construct()
    {
        parent::__construct();
        $this->authService = new AuthService();
    }

    public function index()
    {
        // $this->redirect('/login');
        // $this->redirect('/cooming-soon');
    }

    function coomingSoon()
    {
        $this->view('layouts/cooming-soon');
    }

    public function login()
    {
        if (Session::get('user_id')) {
            if (Session::get('role') == 'SuperAdmin') {
                $this->redirect('/administrator/dashboard');
            } elseif (Session::get('role') == 'Admin') {
                $this->redirect('/admin/dashboard');
            } elseif (Session::get('role') == 'Guru') {
                $this->redirect('/guru/dashboard');
            } elseif (Session::get('role') == 'Siswa') {
                $this->redirect('/siswa/dashboard');
            } 
        }
        $this->view('layouts/header');
        if ($this->data['error_message'] = Session::getFlash('error_message')) {
            $this->view('layouts/banner', $this->data);
        }
        $this->view('auth/login');
        $this->view('layouts/footer');

    }

    public function postLogin()
    {
        $username = $this->request->post('username');
        $password = $this->request->post('password');

        if ($this->authService->login($username, $password)) {
            // Ambil role yang baru disimpan di session oleh AuthService
            $role = Session::get('role');

            // Cek apakah akun memerlukan reset password
            $user_id = Session::get('user_id');
            $user = $this->authService->getUserById($user_id);

            if ($user && $user['must_reset_password'] == 1) {
                $this->redirect('/reset-password');
            }

            // Lakukan redirect sesuai role
            switch ($role) {
                case 'SuperAdmin':
                    $this->redirect('/administrator/dashboard'); // Sesuaikan rute Anda
                    break;
                case 'Admin':
                    $this->redirect('/admin/dashboard'); // Sesuaikan rute Anda
                    break;
                case 'Guru':
                    $this->redirect('/guru/dashboard');
                    break;
                case 'Siswa':
                    $this->redirect('/siswa/dashboard');
                    break;
                default:
                    $this->redirect('/');
            }
        } else {
            Session::setFlash('error_message', 'Username atau Password salah!');
            $this->redirect('/login');
        }
    }

    public function resetPassword()
    {
        $user_id = Session::get('user_id');
        $user = $this->authService->getUserById($user_id);

        // Hanya akun yang must_reset_password = 1 yang dapat mengakses halaman ini
        if (!$user || $user['must_reset_password'] != 1) {
            $role = Session::get('role');
            switch ($role) {
                case 'SuperAdmin':
                    $this->redirect('/administrator/dashboard');
                    break;
                case 'Admin':
                    $this->redirect('/admin/dashboard');
                    break;
                case 'Guru':
                    $this->redirect('/guru/dashboard');
                    break;
                case 'Siswa':
                    $this->redirect('/siswa/dashboard');
                    break;
                default:
                    $this->redirect('/login');
            }
        }

        $this->data['page'] = 'Reset Password';
        $this->data['subpage'] = false;
        $this->data['full_name'] = Session::get('full_name');
        $this->data['role'] = Session::get('role');
        $this->data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        $this->renderPage('/auth/reset-password', $this->data);
    }

    public function processResetPassword()
    {
        $user_id = Session::get('user_id');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $result = $this->authService->resetPassword($user_id, $password, $confirm);

        if ($result['success']) {
            Session::setFlash('success_message', 'Password berhasil diperbarui. Silakan login kembali.');
            $this->redirect('/logout');
        } else {
            $this->data['errors'] = $result['errors'];
            $this->data['password'] = $password;
            $this->data['confirm_password'] = $confirm;
            $this->resetPassword();
        }
    }

    public function logout()
    {
        $this->authService->logout();
        $this->redirect('/login');
    }

    public function notfound()
    {
        $this->view('notfound');
    }
}
