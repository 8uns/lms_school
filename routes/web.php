<?php

declare(strict_types=1);

use App\Core\Router;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\RoleMiddleware;
use App\Controllers\Auth\AuthController;
use App\Controllers\Auth\GuideController;
use App\Controllers\Auth\NavbarController;
use App\Controllers\Auth\ProfileController;
use App\Controllers\SuperAdmin\SuperAdminDashboardController;
use App\Controllers\SuperAdmin\SuperAdminMaintenanceController;
use App\Controllers\Admin\AdminDashboardController;
use App\Controllers\Admin\AdminGuruController;
use App\Controllers\Admin\AdminSiswaController;
use App\Controllers\Admin\AdminClassroomController;
use App\Controllers\Admin\AdminAcademicyearsController;
use App\Controllers\Admin\AdminLessonplanController;
use App\Controllers\Admin\AdminRecapController;
use App\Controllers\Admin\AdminStudentclassesController;
use App\Controllers\Admin\AdminSubjectController;
use App\Controllers\Admin\AdminTeacherassignmentsController;
use App\Controllers\Guru\GuruAssessmentController;
use App\Controllers\Guru\GuruBanksoalController;
use App\Controllers\Guru\GuruDashboardController;
use App\Controllers\Guru\GuruMaterialController;
use App\Controllers\Siswa\SiswaDashboardController;
use App\Controllers\Siswa\SiswaExamController;
use App\Controllers\Siswa\SiswaMaterialController;

$adminRoles = RoleMiddleware::class . ':Admin,SuperAdmin';
$superAdminOnly = RoleMiddleware::class . ':SuperAdmin';
$guruOnly = RoleMiddleware::class . ':Guru';
$siswaOnly = RoleMiddleware::class . ':Siswa';
$allRoles = RoleMiddleware::class . ':Admin,SuperAdmin,Guru,Siswa';
$guideRoles = RoleMiddleware::class . ':Admin,Guru,Siswa';

// ===== Protected Root, Panduan & Coming Soon =====
Router::add('GET', '/', AuthController::class, 'index', [AuthMiddleware::class, $allRoles]);
Router::add('GET', '/cari', NavbarController::class, 'search', [AuthMiddleware::class, $allRoles]);
Router::add('GET', '/notifikasi', NavbarController::class, 'notifications', [AuthMiddleware::class, $allRoles]);
Router::add('GET', '/profil', ProfileController::class, 'index', [AuthMiddleware::class, $allRoles]);
Router::add('POST', '/profil/update', ProfileController::class, 'updateProfile', [AuthMiddleware::class, $allRoles]);
Router::add('POST', '/profil/password', ProfileController::class, 'updatePassword', [AuthMiddleware::class, $allRoles]);
Router::add('GET', '/panduan', GuideController::class, 'index', [AuthMiddleware::class, $guideRoles]);
Router::add('GET', '/cooming-soon', AuthController::class, 'coomingSoon');

// ===== Auth =====
Router::add('GET', '/login', AuthController::class, 'login');
Router::add('POST', '/login', AuthController::class, 'postLogin');
Router::add('GET', '/reset-password', AuthController::class, 'resetPassword', [AuthMiddleware::class]);
Router::add('POST', '/reset-password', AuthController::class, 'processResetPassword', [AuthMiddleware::class]);
Router::add('POST', '/logout', AuthController::class, 'logout', [AuthMiddleware::class]);

// ===== SuperAdmin Dashboard =====
Router::add('GET', '/administrator/dashboard', SuperAdminDashboardController::class, 'index', [AuthMiddleware::class, $superAdminOnly]);
Router::add('GET', '/administrator/user/admin', SuperAdminDashboardController::class, 'userAdmin', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/user/admin', SuperAdminDashboardController::class, 'createAdmin', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/user/admin/([0-9]+)', SuperAdminDashboardController::class, 'updateAdmin', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/user/admin/uppas/([0-9]+)', SuperAdminDashboardController::class, 'updatePassword', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/user/admin/del/([0-9]+)', SuperAdminDashboardController::class, 'deleteAdmin', [AuthMiddleware::class, $superAdminOnly]);
Router::add('GET', '/administrator/logs', SuperAdminDashboardController::class, 'logs', [AuthMiddleware::class, $superAdminOnly]);
Router::add('GET', '/administrator/logout-force', SuperAdminMaintenanceController::class, 'forceLogoutPage', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/logout-force/run', SuperAdminMaintenanceController::class, 'runForceLogout', [AuthMiddleware::class, $superAdminOnly]);
Router::add('GET', '/administrator/restore', SuperAdminMaintenanceController::class, 'restorePage', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/restore/run', SuperAdminMaintenanceController::class, 'runRestore', [AuthMiddleware::class, $superAdminOnly]);
Router::add('GET', '/administrator/backup', SuperAdminMaintenanceController::class, 'backupPage', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/backup/create', SuperAdminMaintenanceController::class, 'createBackup', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/backup/download', SuperAdminMaintenanceController::class, 'downloadBackup', [AuthMiddleware::class, $superAdminOnly]);
Router::add('POST', '/administrator/backup/delete', SuperAdminMaintenanceController::class, 'deleteBackup', [AuthMiddleware::class, $superAdminOnly]);

// ===== Admin Dashboard (Admin & SuperAdmin) =====
Router::add('GET', '/admin/dashboard', AdminDashboardController::class, 'index', [AuthMiddleware::class, $adminRoles]);

// Guru management
Router::add('GET', '/admin/guru', AdminGuruController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/guru', AdminGuruController::class, 'createGuru', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/guru/([0-9]+)', AdminGuruController::class, 'updateGuru', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/guru/del/([0-9]+)', AdminGuruController::class, 'deleteGuru', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/guru/reset/([0-9]+)', AdminGuruController::class, 'resetPassword', [AuthMiddleware::class, $adminRoles]);

// Siswa management
Router::add('GET', '/admin/siswa', AdminSiswaController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/siswa', AdminSiswaController::class, 'createSiswa', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/siswa/import', AdminSiswaController::class, 'importStudents', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/siswa/([0-9]+)', AdminSiswaController::class, 'updateSiswa', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/siswa/del/([0-9]+)', AdminSiswaController::class, 'deleteSiswa', [AuthMiddleware::class, $adminRoles]);

// Kelas management
Router::add('GET', '/admin/kelas', AdminClassroomController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/kelas', AdminClassroomController::class, 'createKelas', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/kelas/([0-9]+)', AdminClassroomController::class, 'updateKelas', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/kelas/del/([0-9]+)', AdminClassroomController::class, 'deleteKelas', [AuthMiddleware::class, $adminRoles]);

// Tahun Ajaran management
Router::add('GET', '/admin/tahun-ajaran', AdminAcademicyearsController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/tahun-ajaran', AdminAcademicyearsController::class, 'createTahunAjaran', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/tahun-ajaran/([0-9]+)', AdminAcademicyearsController::class, 'updateTahunAjaran', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/tahun-ajaran/del/([0-9]+)', AdminAcademicyearsController::class, 'deleteTahunAjaran', [AuthMiddleware::class, $adminRoles]);

// Mata Pelajaran management
Router::add('GET', '/admin/mata-pelajaran', AdminSubjectController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/mata-pelajaran', AdminSubjectController::class, 'createMataPelajaran', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/mata-pelajaran/([0-9]+)', AdminSubjectController::class, 'updateMataPelajaran', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/mata-pelajaran/del/([0-9]+)', AdminSubjectController::class, 'deleteMataPelajaran', [AuthMiddleware::class, $adminRoles]);

// Penugasan Guru (GET /{id} untuk filter periode, POST /{id} untuk update)
Router::add('GET', '/admin/penugasan-guru', AdminTeacherassignmentsController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('GET', '/admin/penugasan-guru/([0-9]+)', AdminTeacherassignmentsController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/penugasan-guru', AdminTeacherassignmentsController::class, 'createPenugasanGuru', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/penugasan-guru/duplicate', AdminTeacherassignmentsController::class, 'duplicatePenugasan', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/penugasan-guru/([0-9]+)', AdminTeacherassignmentsController::class, 'updatePenugasanGuru', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/penugasan-guru/del/([0-9]+)', AdminTeacherassignmentsController::class, 'deletePenugasanGuru', [AuthMiddleware::class, $adminRoles]);

// Rombel Siswa
Router::add('GET', '/admin/rombel-siswa', AdminStudentclassesController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('GET', '/admin/rombel-siswa/([0-9]+)', AdminStudentclassesController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('GET', '/admin/rombel-siswa/class/([0-9]+)/ay/([0-9]+)', AdminStudentclassesController::class, 'studentByClass', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/rombel-siswa', AdminStudentclassesController::class, 'createRombelSiswa', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/rombel-siswa/duplicate', AdminStudentclassesController::class, 'duplicateRombel', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/rombel-siswa/del/([0-9]+)/class/([0-9]+)/ay/([0-9]+)', AdminStudentclassesController::class, 'deleteRombelSiswa', [AuthMiddleware::class, $adminRoles]);

// Kurikulum / RPP & Rekapitulasi Data
Router::add('GET', '/admin/kurikulum-rpp', AdminLessonplanController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/kurikulum-rpp/store', AdminLessonplanController::class, 'store', [AuthMiddleware::class, $adminRoles]);
Router::add('GET', '/admin/kurikulum-rpp/([0-9]+)/download', AdminLessonplanController::class, 'download', [AuthMiddleware::class, $adminRoles]);
Router::add('POST', '/admin/kurikulum-rpp/delete/([0-9]+)', AdminLessonplanController::class, 'delete', [AuthMiddleware::class, $adminRoles]);
Router::add('GET', '/admin/rekap-data', AdminRecapController::class, 'index', [AuthMiddleware::class, $adminRoles]);
Router::add('GET', '/admin/rekap-data/export', AdminRecapController::class, 'export', [AuthMiddleware::class, $adminRoles]);

// ===== Guru Dashboard, Bahan Ajar, Diskusi & RPP =====
Router::add('GET', '/guru/dashboard', GuruDashboardController::class, 'index', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/bahan-ajar', GuruMaterialController::class, 'index', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bahan-ajar/store', GuruMaterialController::class, 'store', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/bahan-ajar/([0-9]+)', GuruMaterialController::class, 'detail', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bahan-ajar/update/([0-9]+)', GuruMaterialController::class, 'update', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bahan-ajar/status/([0-9]+)', GuruMaterialController::class, 'toggleStatus', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bahan-ajar/delete/([0-9]+)', GuruMaterialController::class, 'delete', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/bahan-ajar/([0-9]+)/download', GuruMaterialController::class, 'download', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bahan-ajar/([0-9]+)/comment', GuruMaterialController::class, 'postComment', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/diskusi-materi', GuruMaterialController::class, 'discussions', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/diskusi-materi/delete/([0-9]+)', GuruMaterialController::class, 'deleteComment', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/akses-perencanaan', GuruMaterialController::class, 'lessonPlans', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/akses-perencanaan/([0-9]+)/download', GuruMaterialController::class, 'downloadLessonPlan', [AuthMiddleware::class, $guruOnly]);

// Bank Soal Guru
Router::add('GET', '/guru/bank-soal', GuruBanksoalController::class, 'index', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/bank-soal/ay/([0-9]+)', GuruBanksoalController::class, 'index', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/bank-soal/subject/([0-9]+)/class/([0-9]+)/ay/([0-9]+)', GuruBanksoalController::class, 'getQuestionsBySubjectClassAcademicYear', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bank-soal/store', GuruBanksoalController::class, 'store', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bank-soal/update/([0-9]+)', GuruBanksoalController::class, 'update', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bank-soal/duplicate/([0-9]+)', GuruBanksoalController::class, 'duplicate', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/bank-soal/delete/([0-9]+)', GuruBanksoalController::class, 'delete', [AuthMiddleware::class, $guruOnly]);

// Asesmen, Monitoring, Koreksi Manual & Daftar Nilai Guru
Router::add('GET', '/guru/daftar-asesmen', GuruAssessmentController::class, 'index', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/daftar-asesmen/store', GuruAssessmentController::class, 'store', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/daftar-asesmen/update/([0-9]+)', GuruAssessmentController::class, 'update', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/daftar-asesmen/publish/([0-9]+)', GuruAssessmentController::class, 'publish', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/daftar-asesmen/delete/([0-9]+)', GuruAssessmentController::class, 'delete', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/daftar-asesmen/soal/([0-9]+)', GuruAssessmentController::class, 'manageItems', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/daftar-asesmen/soal/([0-9]+)/add', GuruAssessmentController::class, 'addItem', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/daftar-asesmen/soal/([0-9]+)/points/([0-9]+)', GuruAssessmentController::class, 'updateItemPoints', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/daftar-asesmen/soal/([0-9]+)/remove/([0-9]+)', GuruAssessmentController::class, 'removeItem', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/monitoring-ujian', GuruAssessmentController::class, 'monitoring', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/monitoring-ujian/([0-9]+)', GuruAssessmentController::class, 'monitoring', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/koreksi-manual', GuruAssessmentController::class, 'koreksi', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/koreksi-manual/([0-9]+)', GuruAssessmentController::class, 'koreksi', [AuthMiddleware::class, $guruOnly]);
Router::add('POST', '/guru/koreksi-manual/([0-9]+)', GuruAssessmentController::class, 'saveKoreksi', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/daftar-nilai', GuruAssessmentController::class, 'nilai', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/daftar-nilai/([0-9]+)', GuruAssessmentController::class, 'nilai', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/daftar-nilai/([0-9]+)/export', GuruAssessmentController::class, 'exportNilai', [AuthMiddleware::class, $guruOnly]);
Router::add('GET', '/guru/jawaban-siswa/([0-9]+)', GuruAssessmentController::class, 'studentAnswerDetail', [AuthMiddleware::class, $guruOnly]);

// ===== Siswa Dashboard, Materi, Diskusi & Ujian =====
Router::add('GET', '/siswa/dashboard', SiswaDashboardController::class, 'index', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/materi', SiswaMaterialController::class, 'index', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/materi/([0-9]+)', SiswaMaterialController::class, 'detail', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/materi/([0-9]+)/download', SiswaMaterialController::class, 'download', [AuthMiddleware::class, $siswaOnly]);
Router::add('POST', '/siswa/materi/([0-9]+)/comment', SiswaMaterialController::class, 'postComment', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/diskusi', SiswaMaterialController::class, 'discussions', [AuthMiddleware::class, $siswaOnly]);
Router::add('POST', '/siswa/diskusi/delete/([0-9]+)', SiswaMaterialController::class, 'deleteComment', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/assessment', SiswaExamController::class, 'index', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/assessment/([0-9]+)', SiswaExamController::class, 'take', [AuthMiddleware::class, $siswaOnly]);
Router::add('POST', '/siswa/assessment/([0-9]+)/answer', SiswaExamController::class, 'saveAnswer', [AuthMiddleware::class, $siswaOnly]);
Router::add('POST', '/siswa/assessment/([0-9]+)/violation', SiswaExamController::class, 'reportViolation', [AuthMiddleware::class, $siswaOnly]);
Router::add('POST', '/siswa/assessment/([0-9]+)/submit', SiswaExamController::class, 'submit', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/riwayat', SiswaExamController::class, 'riwayat', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/nilai', SiswaExamController::class, 'nilai', [AuthMiddleware::class, $siswaOnly]);
Router::add('GET', '/siswa/hasil/([0-9]+)', SiswaExamController::class, 'resultDetail', [AuthMiddleware::class, $siswaOnly]);

Router::run();
