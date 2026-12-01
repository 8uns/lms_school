<?php

use App\Core\Router;

use App\Middlewares\AuthMiddleware;
use App\Middlewares\RoleMiddleware;

use App\Controllers\Auth\AuthController;
use App\Controllers\Auth\RegisterController;


use App\Controllers\SuperAdmin\SuperAdminDashboardController;
use App\Controllers\Admin\AdminDashboardController;
use App\Controllers\Admin\AdminGuruController;
use App\Controllers\Admin\AdminSiswaController;
use App\Controllers\Admin\AdminClassroomController;
use App\Controllers\Admin\AdminAcademicyearsController;
use App\Controllers\Admin\AdminStudentclassesController;
use App\Controllers\Admin\AdminSubjectController;
use App\Controllers\Admin\AdminTeacherassignmentsController;
use App\Controllers\Admin\ComingSoonController;
use App\Controllers\Guru\GuruBanksoalController;
use App\Controllers\Guru\GuruDashboardController;


// Contoh Penggunaan dengan banyak data
// Router::add(
//     'GET',
//     '/products/([0-9a-zA-Z]*)/categories/([0-9a-zA-Z]*)',
//     ProductController::class,
//     'categories'
// );
// Router::add('GET', '/products/([0-9a-zA-Z]*)/categories/([0-9a-zA-Z]*)', HomeController::class, 'categories', [AuthMiddleware::class]);


#####// Protected Routes (Butuh Login)
Router::add('GET', '/', AuthController::class, 'index', [AuthMiddleware::class, RoleMiddleware::class . ':Admin,SuperAdmin,Guru,Siswa']);
Router::add('GET', '/cooming-soon', AuthController::class, 'coomingSoon');


#####// Auth & Register
// Router::add('GET', '/login', AuthController::class, 'login');
Router::add('POST', '/login', AuthController::class, 'postLogin');
Router::add('GET', '/register', RegisterController::class, 'register');
Router::add('POST', '/register', RegisterController::class, 'postregister');
Router::add('GET', '/reset-password', AuthController::class, 'resetPassword');
Router::add('POST', '/reset-password', AuthController::class, 'processResetPassword');
Router::add('GET', '/logout', AuthController::class, 'logout');
Router::add('GET', '/logout', AuthController::class, 'logout');


#####// SuperAdmin Dashboard
Router::add('GET', '/administrator/dashboard', SuperAdminDashboardController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':SuperAdmin']); // dashboard superadmin
Router::add('GET', '/administrator/user/admin', SuperAdminDashboardController::class, 'userAdmin', [AuthMiddleware::class,  RoleMiddleware::class . ':SuperAdmin']); // menu manage user admin
Router::add('POST', '/administrator/user/admin', SuperAdminDashboardController::class, 'createAdmin', [AuthMiddleware::class,  RoleMiddleware::class . ':SuperAdmin']); // create admin
Router::add('POST', '/administrator/user/admin/([0-9]*)', SuperAdminDashboardController::class, 'updateAdmin', [AuthMiddleware::class,  RoleMiddleware::class . ':SuperAdmin']); // update admin
Router::add('POST', '/administrator/user/admin/uppas/([0-9]*)', SuperAdminDashboardController::class, 'updatePassword', [AuthMiddleware::class,  RoleMiddleware::class . ':SuperAdmin']); // update password admin
Router::add('GET', '/administrator/user/admin/del/([0-9]*)', SuperAdminDashboardController::class, 'deleteAdmin', [AuthMiddleware::class,  RoleMiddleware::class . ':SuperAdmin']); // delete admin
Router::add('GET', '/administrator/logs', SuperAdminDashboardController::class, 'logs', [AuthMiddleware::class,  RoleMiddleware::class . ':SuperAdmin']); // menu manage user admin


#####// ADMIN DASHBOARD
Router::add('GET', '/admin/dashboard', AdminDashboardController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // dashboard admin

// guru management
Router::add('GET', '/admin/guru', AdminGuruController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage guru
Router::add('POST', '/admin/guru', AdminGuruController::class, 'createGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // create admin
Router::add('POST', '/admin/guru/([0-9]*)', AdminGuruController::class, 'updateGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // update guru
Router::add('GET', '/admin/guru/del/([0-9]*)', AdminGuruController::class, 'deleteGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // delete guru
Router::add('GET', '/admin/guru/reset/([0-9]*)', AdminGuruController::class, 'resetPassword', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // delete guru

// siswa management
Router::add('GET', '/admin/siswa', AdminSiswaController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage siswa
Router::add('POST', '/admin/siswa', AdminSiswaController::class, 'createSiswa', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // create siswa
Router::add('POST', '/admin/siswa/import', AdminSiswaController::class, 'importStudents', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // import siswa
Router::add('POST', '/admin/siswa/([0-9]*)', AdminSiswaController::class, 'updateSiswa', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // update siswa
Router::add('GET', '/admin/siswa/del/([0-9]*)', AdminSiswaController::class, 'deleteSiswa', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // delete siswa

// kelas management
Router::add('GET', '/admin/kelas', AdminClassroomController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage kelas
Router::add('POST', '/admin/kelas', AdminClassroomController::class, 'createKelas', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // create kelas
Router::add('POST', '/admin/kelas/([0-9]*)', AdminClassroomController::class, 'updateKelas', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // update kelas
Router::add('GET', '/admin/kelas/del/([0-9]*)', AdminClassroomController::class, 'deleteKelas', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // delete kelas

// tahun ajaran management
Router::add('GET', '/admin/tahun-ajaran', AdminAcademicyearsController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage tahun ajaran
Router::add('POST', '/admin/tahun-ajaran', AdminAcademicyearsController::class, 'createTahunAjaran', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // create tahun ajaran
Router::add('POST', '/admin/tahun-ajaran/([0-9]*)', AdminAcademicyearsController::class, 'updateTahunAjaran', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // update tahun ajaran
Router::add('GET', '/admin/tahun-ajaran/del/([0-9]*)', AdminAcademicyearsController::class, 'deleteTahunAjaran', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // delete tahun ajaran

// mata pelajaran management
Router::add('GET', '/admin/mata-pelajaran', AdminSubjectController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage mata pelajaran
Router::add('POST', '/admin/mata-pelajaran', AdminSubjectController::class, 'createMataPelajaran', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // create mata pelajaran
Router::add('POST', '/admin/mata-pelajaran/([0-9]*)', AdminSubjectController::class, 'updateMataPelajaran', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // update mata pelajaran
Router::add('GET', '/admin/mata-pelajaran/del/([0-9]*)', AdminSubjectController::class, 'deleteMataPelajaran', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // delete mata pelajaran

// penugasan guru
Router::add('GET', '/admin/penugasan-guru', AdminTeacherassignmentsController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage penugasan guru
Router::add('GET', '/admin/penugasan-guru/([0-9]*)', AdminTeacherassignmentsController::class, 'updatePenugasanGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage penugasan guru
    // Route for updating existing penugasan guru
Router::add('POST', '/admin/penugasan-guru', AdminTeacherassignmentsController::class, 'createPenugasanGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // create penugasan guru
Router::add('POST', '/admin/penugasan-guru/([0-9]*)', AdminTeacherassignmentsController::class, 'updatePenugasanGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // update penugasan guru
Router::add('GET', '/admin/penugasan-guru/del/([0-9]*)', AdminTeacherassignmentsController::class, 'deletePenugasanGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // delete penugasan guru

// rombel siswa
Router::add('GET', '/admin/rombel-siswa', AdminStudentclassesController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage rombel siswa

Router::add('GET', '/admin/rombel-siswa/class/([0-9]*)/ay/([0-9]*)', AdminStudentclassesController::class, 'studentByClass', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage rombel siswa
// Router::add('GET', '/admin/rombel-siswa/class/([0-9]*)', AdminStudentclassesController::class, 'studentByClass', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage rombel siswa
Router::add('POST', '/admin/rombel-siswa', AdminStudentclassesController::class, 'createRombelSiswa', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // create rombel siswa
// Router::add('POST', '/admin/rombel-siswa/([0-9]*)', AdminStudentclassesController::class, 'updatePenugasanGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // update rombel siswa
Router::add('GET', '/admin/rombel-siswa/del/([0-9]*)/class/([0-9]*)/ay/([0-9]*)', AdminStudentclassesController::class, 'deleteRombelSiswa', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // delete rombel siswa


// kurikulum
Router::add('GET', '/admin/kurikulum-rpp', ComingSoonController::class, 'kurikulum', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage
Router::add('GET', '/admin/rekap-data', ComingSoonController::class, 'rekap', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage


#####// Guru Dashboard
Router::add('GET', '/guru/dashboard', GuruDashboardController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
// Coming soon
Router::add('GET', '/guru/bahan-ajar', GuruDashboardController::class, 'bahanAjar', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
Router::add('GET', '/guru/diskusi-materi', GuruDashboardController::class, 'diskusiMateri', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
Router::add('GET', '/guru/akses-perencanaan', GuruDashboardController::class, 'aksesPerencanaan', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
Router::add('GET', '/guru/daftar-asesmen', GuruDashboardController::class, 'asesmen', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
Router::add('GET', '/guru/monitoring-ujian', GuruDashboardController::class, 'monitoring', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
Router::add('GET', '/guru/koreksi-manual', GuruDashboardController::class, 'koreksi', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
Router::add('GET', '/guru/daftar-nilai', GuruDashboardController::class, 'nilai', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru

// Siswa Dashboard
// Router::add('GET', '/siswa/dashboard', SiswaDashboardController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Siswa']); // menu manage siswa
// Router::add('GET', '/siswa/materi', SiswaDashboardController::class, 'materi', [AuthMiddleware::class,  RoleMiddleware::class . ':Siswa']); // menu manage siswa
// Router::add('GET', '/siswa/diskusi', SiswaDashboardController::class, 'diskusi', [AuthMiddleware::class,  RoleMiddleware::class . ':Siswa']); // menu manage siswa
// Router::add('GET', '/siswa/assessment', SiswaDashboardController::class, 'assessment', [AuthMiddleware::class,  RoleMiddleware::class . ':Siswa']); // menu manage siswa
// Router::add('GET', '/siswa/riwayat', SiswaDashboardController::class, 'riwayat', [AuthMiddleware::class,  RoleMiddleware::class . ':Siswa']); // menu manage siswa
// Router::add('GET', '/siswa/nilai', SiswaDashboardController::class, 'nilai', [AuthMiddleware::class,  RoleMiddleware::class . ':Siswa']); // menu manage siswa

// Bank Soal
Router::add('GET', '/guru/bank-soal', GuruBanksoalController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
Router::add('GET', '/guru/bank-soal/ay/([0-9]*)', GuruBanksoalController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru
Router::add('GET', '/guru/bank-soal/subject/([0-9]*)/class/([0-9]*)/ay/([0-9]*)', GuruBanksoalController::class, 'getQuestionsBySubjectClassAcademicYear', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // menu manage guru




// Create bank soal (store)
Router::add('POST', '/guru/bank-soal/store', GuruBanksoalController::class, 'store', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // create bank soal
Router::run();
