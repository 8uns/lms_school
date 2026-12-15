<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AccessLogModel;
use App\Models\UserModel;
use App\Services\PaginationHelper;
use Config\Sidebar;

class AdminGuruController extends Controller
{
    private UserModel $userModel;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
        $this->accessLogModel = new AccessLogModel();
    }

    public function index(): void
    {
        $role = (string) Session::get('role', '');
        $search = trim((string) ($this->request->get('q', '')));
        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $totalFiltered = $this->userModel->countByRolesFiltered(['Guru'], $search);
        $pagination = PaginationHelper::build($totalFiltered, $page, 15, '/admin/guru', ['q' => $search]);

        $data['page'] = 'Akun Guru';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['user'] = $this->userModel->getPaginatedByRoles(['Guru'], $pagination['per_page'], $pagination['offset'], $search);
        $data['total_teachers'] = $this->userModel->countUsersByRole('Guru');
        $data['search'] = $search;
        $data['pagination'] = $pagination;
        $this->renderDashboard('admin/guru', $data);
    }

    public function createGuru(): void
    {
        $payload = [
            'username' => $this->request->postString('username'),
            'full_name' => $this->request->postString('full_name'),
            'password' => (string) ($this->request->post('password') ?? ''),
        ];

        if ($this->userModel->createGuru($payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menambah akun guru: ' . $payload['username']);
            Session::setFlash('success_message', 'Akun guru berhasil ditambahkan.');
        } else {
            Session::setFlash('error_message', 'Gagal menambahkan akun guru. Pastikan data valid dan username belum dipakai.');
        }
        $this->redirect('/admin/guru');
    }

    public function updateGuru(string $id): void
    {
        $targetId = (int) $id;
        $payload = [
            'username' => $this->request->postString('username'),
            'full_name' => $this->request->postString('full_name'),
        ];

        if ($targetId > 0 && $this->userModel->updateGuru($targetId, $payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengubah akun guru ID #' . $targetId);
            Session::setFlash('success_message', 'Data guru berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui data guru.');
        }
        $this->redirect('/admin/guru');
    }

    public function deleteGuru(string $id): void
    {
        $targetId = (int) $id;
        if ($targetId > 0 && $this->userModel->deleteByRole($targetId, ['Guru'])) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menghapus akun guru ID #' . $targetId);
            Session::setFlash('success_message', 'Akun guru berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus akun guru.');
        }
        $this->redirect('/admin/guru');
    }

    public function resetPassword(string $id): void
    {
        $targetId = (int) $id;
        if ($targetId > 0 && $this->userModel->resetPasswordToDefault($targetId, ['Guru'])) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Reset password guru ID #' . $targetId);
            Session::setFlash('success_message', 'Password guru berhasil direset ke username default.');
        } else {
            Session::setFlash('error_message', 'Gagal mereset password guru.');
        }
        $this->redirect('/admin/guru');
    }
}
