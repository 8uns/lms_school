<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AccessLogModel;
use App\Models\ClassroomModel;
use Config\Sidebar;

class AdminClassroomController extends Controller
{
    private ClassroomModel $classroomModel;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->classroomModel = new ClassroomModel();
        $this->accessLogModel = new AccessLogModel();
    }

    public function index(): void
    {
        $role = (string) Session::get('role', '');
        $data['page'] = 'Kelas';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['kelas'] = $this->classroomModel->getClass();
        $this->renderDashboard('admin/kelas', $data);
    }

    public function createKelas(): void
    {
        $payload = ['class_name' => $this->request->postString('class_name')];
        if ($this->classroomModel->create($payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menambah kelas: ' . $payload['class_name']);
            Session::setFlash('success_message', 'Data kelas berhasil ditambahkan.');
        } else {
            Session::setFlash('error_message', 'Gagal menambahkan kelas. Pastikan nama kelas valid.');
        }
        $this->redirect('/admin/kelas');
    }

    public function updateKelas(string $id): void
    {
        $targetId = (int) $id;
        $payload = ['class_name' => $this->request->postString('class_name')];
        if ($targetId > 0 && $this->classroomModel->update($targetId, $payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengubah kelas ID #' . $targetId);
            Session::setFlash('success_message', 'Data kelas berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui data kelas.');
        }
        $this->redirect('/admin/kelas');
    }

    public function deleteKelas(string $id): void
    {
        $targetId = (int) $id;
        if ($targetId > 0 && $this->classroomModel->delete($targetId)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menghapus kelas ID #' . $targetId);
            Session::setFlash('success_message', 'Data kelas berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus data kelas.');
        }
        $this->redirect('/admin/kelas');
    }
}
