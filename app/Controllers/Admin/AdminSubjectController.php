<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AccessLogModel;
use App\Models\SubjectModel;
use Config\Sidebar;

class AdminSubjectController extends Controller
{
    private SubjectModel $subjectModel;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->subjectModel = new SubjectModel();
        $this->accessLogModel = new AccessLogModel();
    }

    public function index(): void
    {
        $role = (string) Session::get('role', '');
        $data['page'] = 'Mata Pelajaran';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['subjects'] = $this->subjectModel->getSubjects();
        $this->renderDashboard('admin/mata-pelajaran', $data);
    }

    public function createMataPelajaran(): void
    {
        $payload = ['subject_name' => $this->request->postString('subject_name')];
        if ($this->subjectModel->create($payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menambah mata pelajaran: ' . $payload['subject_name']);
            Session::setFlash('success_message', 'Mata pelajaran berhasil ditambahkan.');
        } else {
            Session::setFlash('error_message', 'Gagal menambahkan mata pelajaran.');
        }
        $this->redirect('/admin/mata-pelajaran');
    }

    public function updateMataPelajaran(string $id): void
    {
        $targetId = (int) $id;
        $payload = ['subject_name' => $this->request->postString('subject_name')];
        if ($targetId > 0 && $this->subjectModel->update($targetId, $payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengubah mata pelajaran ID #' . $targetId);
            Session::setFlash('success_message', 'Mata pelajaran berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui mata pelajaran.');
        }
        $this->redirect('/admin/mata-pelajaran');
    }

    public function deleteMataPelajaran(string $id): void
    {
        $targetId = (int) $id;
        if ($targetId > 0 && $this->subjectModel->delete($targetId)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menghapus mata pelajaran ID #' . $targetId);
            Session::setFlash('success_message', 'Mata pelajaran berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus mata pelajaran.');
        }
        $this->redirect('/admin/mata-pelajaran');
    }
}
