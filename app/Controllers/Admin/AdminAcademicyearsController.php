<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AcademicyearsModel;
use App\Models\AccessLogModel;
use Config\Sidebar;

class AdminAcademicyearsController extends Controller
{
    private AcademicyearsModel $academicYearsModel;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->academicYearsModel = new AcademicyearsModel();
        $this->accessLogModel = new AccessLogModel();
    }

    public function index(): void
    {
        $role = (string) Session::get('role', '');
        $data['page'] = 'Tahun Ajaran';
        $data['subpage'] = false;
        $data['full_name'] = (string) Session::get('full_name', '');
        $data['role'] = $role;
        $data['sidebar'] = Sidebar::get()[$role] ?? [];
        $data['academic_years'] = $this->academicYearsModel->getAcademicYears();
        $this->renderDashboard('admin/tahun-ajaran', $data);
    }

    public function createTahunAjaran(): void
    {
        $payload = [
            'year_name' => $this->request->postString('year_name'),
            'semester' => $this->request->postString('semester'),
        ];

        if ($this->academicYearsModel->create($payload)) {
            $this->accessLogModel->record(
                (int) Session::get('user_id'),
                'Menambah & mengaktifkan tahun ajaran: ' . $payload['year_name'] . ' ' . $payload['semester']
            );
            Session::setFlash('success_message', 'Tahun ajaran baru berhasil ditambahkan dan diaktifkan.');
        } else {
            Session::setFlash('error_message', 'Gagal menambahkan tahun ajaran. Periksa kembali isian Anda.');
        }
        $this->redirect('/admin/tahun-ajaran');
    }

    public function updateTahunAjaran(string $id): void
    {
        $targetId = (int) $id;
        $payload = [
            'year_name' => $this->request->postString('year_name'),
            'semester' => $this->request->postString('semester'),
        ];

        if ($targetId > 0 && $this->academicYearsModel->update($targetId, $payload)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Mengubah tahun ajaran ID #' . $targetId);
            Session::setFlash('success_message', 'Data tahun ajaran berhasil diperbarui.');
        } else {
            Session::setFlash('error_message', 'Gagal memperbarui data tahun ajaran.');
        }
        $this->redirect('/admin/tahun-ajaran');
    }

    public function deleteTahunAjaran(string $id): void
    {
        $targetId = (int) $id;
        if ($targetId > 0 && $this->academicYearsModel->delete($targetId)) {
            $this->accessLogModel->record((int) Session::get('user_id'), 'Menghapus tahun ajaran ID #' . $targetId);
            Session::setFlash('success_message', 'Tahun ajaran berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'Gagal menghapus tahun ajaran (tahun ajaran aktif tidak dapat dihapus).');
        }
        $this->redirect('/admin/tahun-ajaran');
    }
}
