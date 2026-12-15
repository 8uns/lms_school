<?php

declare(strict_types=1);

namespace App\Controllers\SuperAdmin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\AccessLogModel;
use App\Models\RestoreDataModel;
use App\Services\DatabaseBackupService;
use App\Services\PaginationHelper;
use App\Services\SessionManagerService;
use Config\Sidebar;

class SuperAdminMaintenanceController extends Controller
{
    private SessionManagerService $sessionManager;
    private RestoreDataModel $restoreModel;
    private DatabaseBackupService $backupService;
    private AccessLogModel $accessLogModel;

    public function __construct()
    {
        parent::__construct();
        $this->sessionManager = new SessionManagerService();
        $this->restoreModel = new RestoreDataModel();
        $this->backupService = new DatabaseBackupService();
        $this->accessLogModel = new AccessLogModel();
    }

    private function baseData(string $page): array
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

    // ===== 1. FORCE LOGOUT USER =====
    public function forceLogoutPage(): void
    {
        Session::start();
        $sessions = $this->sessionManager->listActiveSessions((string) session_id());
        $filterRole = trim((string) $this->request->get('role', ''));
        if (!in_array($filterRole, ['', 'SuperAdmin', 'Admin', 'Guru', 'Siswa'], true)) {
            $filterRole = '';
        }

        $roleCounts = ['SuperAdmin' => 0, 'Admin' => 0, 'Guru' => 0, 'Siswa' => 0];
        foreach ($sessions as $s) {
            $r = $s['role'];
            if (isset($roleCounts[$r])) {
                $roleCounts[$r]++;
            }
        }

        $filtered = $filterRole === ''
            ? $sessions
            : array_values(array_filter($sessions, static fn (array $s): bool => $s['role'] === $filterRole));

        $page = PaginationHelper::resolvePage($this->request->get('page', 1));
        $pagination = PaginationHelper::build(count($filtered), $page, 15, '/administrator/logout-force', ['role' => $filterRole]);
        $pagedSessions = array_slice($filtered, $pagination['offset'], $pagination['per_page']);

        $data = $this->baseData('Force Logout User');
        $data['sessions'] = $pagedSessions;
        $data['totalActive'] = count($sessions);
        $data['roleCounts'] = $roleCounts;
        $data['filterRole'] = $filterRole;
        $data['pagination'] = $pagination;

        $this->renderDashboard('superadmin/force-logout', $data);
    }

    public function runForceLogout(): void
    {
        Session::start();
        $currentUserId = (int) Session::get('user_id', 0);
        $scope = strtolower(trim((string) $this->request->post('scope', '')));
        $targetRole = trim((string) $this->request->post('target_role', ''));
        $targetHash = trim((string) $this->request->post('session_hash', ''));

        if (!in_array($scope, ['all', 'role', 'single'], true)) {
            Session::setFlash('error_message', 'Cakupan Force Logout tidak valid.');
            $this->redirect('/administrator/logout-force');
        }

        $removed = $this->sessionManager->forceLogout((string) session_id(), $scope, $targetRole, $targetHash);
        $desc = match ($scope) {
            'all' => "Force Logout seluruh pengguna lain ({$removed} sesi diakhiri)",
            'role' => "Force Logout role {$targetRole} ({$removed} sesi diakhiri)",
            'single' => "Force Logout 1 sesi pengguna ({$removed} sesi diakhiri)",
        };
        $this->accessLogModel->record($currentUserId, $desc);

        if ($removed > 0) {
            Session::setFlash('success_message', "Berhasil mengakhiri {$removed} sesi pengguna.");
        } else {
            Session::setFlash('error_message', 'Tidak ada sesi lain yang diakhiri.');
        }

        $this->redirect('/administrator/logout-force');
    }

    // ===== 2. RESTORE DELETED DATA =====
    public function restorePage(): void
    {
        $tab = strtolower(trim((string) $this->request->get('tab', 'users')));
        if (!in_array($tab, RestoreDataModel::ALLOWED_ENTITIES, true)) {
            $tab = 'users';
        }
        $search = trim((string) $this->request->get('q', ''));
        $page = PaginationHelper::resolvePage($this->request->get('page', 1));

        $total = $this->restoreModel->countDeleted($tab, $search);
        $pagination = PaginationHelper::build($total, $page, 15, '/administrator/restore', [
            'tab' => $tab,
            'q' => $search,
        ]);

        $data = $this->baseData('Restore Deleted Data');
        $data['tab'] = $tab;
        $data['search'] = $search;
        $data['counts'] = $this->restoreModel->getDeletedCounts();
        $data['records'] = $this->restoreModel->getDeletedPaginated($tab, $pagination['per_page'], $pagination['offset'], $search);
        $data['pagination'] = $pagination;

        $this->renderDashboard('superadmin/restore-data', $data);
    }

    public function runRestore(): void
    {
        $currentUserId = (int) Session::get('user_id', 0);
        $entity = strtolower(trim((string) $this->request->post('entity', '')));
        $id = $this->request->postInt('id');

        $res = $this->restoreModel->restore($entity, $id);
        if ($res['ok']) {
            $this->accessLogModel->record($currentUserId, "Memulihkan data {$entity} ID #{$id}");
            Session::setFlash('success_message', $res['message']);
        } else {
            Session::setFlash('error_message', $res['message']);
        }

        $safeTab = in_array($entity, RestoreDataModel::ALLOWED_ENTITIES, true) ? $entity : 'users';
        $this->redirect('/administrator/restore?tab=' . $safeTab);
    }

    // ===== 3. BACKUP DATABASE =====
    public function backupPage(): void
    {
        $data = $this->baseData('Backup & Restore Database');
        $data['backups'] = $this->backupService->listBackups();
        $this->renderDashboard('superadmin/backup', $data);
    }

    public function createBackup(): void
    {
        $currentUserId = (int) Session::get('user_id', 0);
        $res = $this->backupService->createBackup();

        if ($res['ok']) {
            $this->accessLogModel->record($currentUserId, 'Membuat backup database: ' . (string) ($res['filename'] ?? ''));
            Session::setFlash('success_message', $res['message']);
        } else {
            Session::setFlash('error_message', $res['message']);
        }

        $this->redirect('/administrator/backup');
    }

    public function downloadBackup(): void
    {
        $currentUserId = (int) Session::get('user_id', 0);
        $filename = trim((string) $this->request->post('filename', ''));
        if ($this->backupService->resolveSafeBackupPath($filename) === null) {
            Session::setFlash('error_message', 'File backup tidak ditemukan.');
            $this->redirect('/administrator/backup');
        }

        $this->accessLogModel->record($currentUserId, 'Mengunduh backup database: ' . basename($filename));
        $this->backupService->streamDownload($filename);
        exit;
    }

    public function deleteBackup(): void
    {
        $currentUserId = (int) Session::get('user_id', 0);
        $filename = trim((string) $this->request->post('filename', ''));
        if ($this->backupService->deleteBackup($filename)) {
            $this->accessLogModel->record($currentUserId, 'Menghapus file backup database: ' . basename($filename));
            Session::setFlash('success_message', 'File backup berhasil dihapus.');
        } else {
            Session::setFlash('error_message', 'File backup tidak ditemukan atau gagal dihapus.');
        }

        $this->redirect('/administrator/backup');
    }
}
