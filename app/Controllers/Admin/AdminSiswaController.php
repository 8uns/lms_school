<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AccessLogModel;
use App\Models\UserModel;
use App\Services\PaginationHelper;
use App\Services\UserService;
use Config\Sidebar;

class AdminSiswaController extends Controller
{
    private UserModel $userModel;
    private UserService $userService;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
        $this->userService = new UserService();
        $this->accessLogModel = new AccessLogModel();
    }

    public function index(): void
    {
        $role = (string) Session::get('role', '');
        $search = trim((string) ($this->request->get('q', '')));
        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalFiltered = $this->userModel->countByRolesFiltered(['Siswa'], $search);
        $pagination = PaginationHelper::build($totalFiltered, $page, 15, '/admin/siswa', ['q' => $search]);

        $data['page'] = 'Akun Siswa';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['user'] = $this->userModel->getPaginatedByRoles(['Siswa'], $pagination['per_page'], $pagination['offset'], $search);
        $data['total_students'] = $this->userModel->countUsersByRole('Siswa');
        $data['search'] = $search;
        $data['pagination'] = $pagination;
        $this->renderDashboard('admin/siswa', $data);
    }

    public function createSiswa(): void
    {
        $payload = [
            'username' => $this->request->postString('username'),
            'full_name' => $this->request->postString('full_name'),
            'password' => (string) ($this->request->post('password') ?? ''),
        ];

        if ($this->userModel->createSiswa($payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menambah akun siswa: ' . $payload['username']);
            Session::setFlash('success_message', 'Akun siswa berhasil ditambahkan.');
        } else {
            Session::setFlash('error_message', 'Gagal menambahkan akun siswa. Pastikan data valid dan NISN belum dipakai.');
        }
        $this->redirect('/admin/siswa');
    }

    public function updateSiswa(string $id): void
    {
        $targetId = (int) $id;
        $payload = [
            'username' => $this->request->postString('username'),
            'full_name' => $this->request->postString('full_name'),
        ];

        if ($targetId > 0 && $this->userModel->updateSiswa($targetId, $payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengubah akun siswa ID #' . $targetId);
            Session::setFlash('success_message', 'Data siswa berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui data siswa.');
        }
        $this->redirect('/admin/siswa');
    }

    public function deleteSiswa(string $id): void
    {
        $targetId = (int) $id;
        if ($targetId > 0 && $this->userModel->deleteByRole($targetId, ['Siswa'])) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menghapus akun siswa ID #' . $targetId);
            Session::setFlash('success_message', 'Akun siswa berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus akun siswa.');
        }
        $this->redirect('/admin/siswa');
    }

    public function importStudents(): void
    {
        $result = $this->userService->importStudents($_FILES);
        if ($result['success']) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Impor siswa Excel (' . $result['imported'] . ' berhasil)');
            Session::setFlash('success_message', $result['message']);
        } else {
            Session::setFlash('error_message', $result['message']);
        }
        $this->redirect('/admin/siswa');
    }
}
