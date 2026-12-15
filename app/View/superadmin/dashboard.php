<?php
/**
 * @var array $data
 */
$superadminName = (string) ($data['full_name'] ?? 'Super Administrator');
$activeAcademicYear = (string) ($data['active_academic_year'] ?? '-');
$totalAdmins = (int) ($data['total_admin'] ?? 0);
$totalTeachers = (int) ($data['total_guru'] ?? 0);
$totalStudents = (int) ($data['total_siswa'] ?? 0);
$todayLogsCount = (int) ($data['logs_today'] ?? 0);
$recentLogs = is_array($data['recent_logs'] ?? null) ? $data['recent_logs'] : [];
$deletedUsersCount = (int) ($data['deleted_records'] ?? 0);
$deletedSubjectsCount = (int) ($data['deleted_subjects_count'] ?? 0);
$inactiveYearsCount = (int) ($data['inactive_academic_years_count'] ?? 0);
$dbName = (string) ($data['db_name'] ?? 'lms_school_db');
$dbVersion = (string) ($data['db_version'] ?? 'MySQL 8.0');
$lastBackupTime = (string) ($data['last_backup_time'] ?? 'Belum ada');
?>

<!-- main start -->
<div class="ml-0 md:ml-72 sm:ml-0 bg-slate-50 dark:bg-slate-900/90 min-h-screen transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8">
        <div class="grid grid-cols-1 gap-6">

            <!-- BANNER WELCOME & TAHUN AJARAN -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-6 sm:p-8 shadow-xs flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-gray-100 dark:bg-slate-700/60 rounded-2xl flex items-center justify-center text-gray-700 dark:text-slate-200 shrink-0">
                        <i class="ri-user-settings-fill text-2xl"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Super Administrator System</span>
                        <h3 class="text-xl font-bold text-gray-800 dark:text-white">Selamat Datang, <?= e($superadminName) ?>!</h3>
                    </div>
                </div>
                <div>
                    <span class="inline-flex items-center gap-2 bg-gray-100 dark:bg-slate-700/60 text-gray-700 dark:text-slate-200 px-5 py-3 rounded-2xl border border-gray-200 dark:border-slate-700 text-sm font-bold">
                        <i class="ri-calendar-event-fill text-gray-500 dark:text-slate-400"></i> Tahun Ajaran Aktif: <?= e($activeAcademicYear) ?>
                    </span>
                </div>
            </div>

            <!-- STATS CARDS GRID -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

                <!-- CARD: TOTAL ADMIN -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-6 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-bold text-gray-500 dark:text-slate-400">Total Admin</span>
                        <div class="w-10 h-10 bg-gray-100 dark:bg-slate-700/60 rounded-2xl flex items-center justify-center text-gray-700 dark:text-slate-200">
                            <i class="ri-user-settings-fill text-lg"></i>
                        </div>
                    </div>
                    <div>
                        <div class="text-3xl font-extrabold text-gray-800 dark:text-white mb-1"><?= $totalAdmins ?></div>
                        <p class="text-xs text-gray-400">Pengelola Sistem</p>
                    </div>
                    <div class="pt-4 border-t border-gray-100 dark:border-slate-700/60 mt-3">
                        <a href="<?= e(base_url('/administrator/user/admin')) ?>" class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:text-indigo-600 dark:hover:text-sky-300 flex items-center gap-1 transition-colors">
                            Kelola Admin <i class="ri-arrow-right-s-line"></i>
                        </a>
                    </div>
                </div>

                <!-- CARD: TOTAL GURU -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-6 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-bold text-gray-500 dark:text-slate-400">Total Guru</span>
                        <div class="w-10 h-10 bg-gray-100 dark:bg-slate-700/60 rounded-2xl flex items-center justify-center text-gray-700 dark:text-slate-200">
                            <i class="ri-user-2-fill text-lg"></i>
                        </div>
                    </div>
                    <div>
                        <div class="text-3xl font-extrabold text-gray-800 dark:text-white mb-1"><?= $totalTeachers ?></div>
                        <p class="text-xs text-gray-400">Tenaga Pengajar</p>
                    </div>
                    <div class="pt-4 border-t border-gray-100 dark:border-slate-700/60 mt-3">
                        <a href="<?= e(base_url('/admin/guru')) ?>" class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:text-indigo-600 dark:hover:text-sky-300 flex items-center gap-1 transition-colors">
                            Kelola Guru <i class="ri-arrow-right-s-line"></i>
                        </a>
                    </div>
                </div>

                <!-- CARD: TOTAL SISWA -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-6 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-bold text-gray-500 dark:text-slate-400">Total Siswa</span>
                        <div class="w-10 h-10 bg-gray-100 dark:bg-slate-700/60 rounded-2xl flex items-center justify-center text-gray-700 dark:text-slate-200">
                            <i class="ri-user-5-fill text-lg"></i>
                        </div>
                    </div>
                    <div>
                        <div class="text-3xl font-extrabold text-gray-800 dark:text-white mb-1"><?= $totalStudents ?></div>
                        <p class="text-xs text-gray-400">Peserta Didik Aktif</p>
                    </div>
                    <div class="pt-4 border-t border-gray-100 dark:border-slate-700/60 mt-3">
                        <a href="<?= e(base_url('/admin/siswa')) ?>" class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:text-indigo-600 dark:hover:text-sky-300 flex items-center gap-1 transition-colors">
                            Kelola Siswa <i class="ri-arrow-right-s-line"></i>
                        </a>
                    </div>
                </div>

                <!-- CARD: LOG HARI INI -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-6 flex flex-col justify-between">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-sm font-bold text-gray-500 dark:text-slate-400">Aktivitas Hari Ini</span>
                        <div class="w-10 h-10 bg-gray-100 dark:bg-slate-700/60 rounded-2xl flex items-center justify-center text-gray-700 dark:text-slate-200">
                            <i class="ri-mac-fill text-lg"></i>
                        </div>
                    </div>
                    <div>
                        <div class="text-3xl font-extrabold text-gray-800 dark:text-white mb-1"><?= $todayLogsCount ?></div>
                        <p class="text-xs text-gray-400">Akses Tercatat</p>
                    </div>
                    <div class="pt-4 border-t border-gray-100 dark:border-slate-700/60 mt-3">
                        <span class="inline-block px-3 py-1 rounded-2xl text-xs font-semibold bg-gray-100 dark:bg-slate-700/60 text-gray-700 dark:text-slate-200">
                            System Active
                        </span>
                    </div>
                </div>

            </div>

            <!-- AKSES PINTAS MODUL -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60">
                <div class="font-bold py-6 px-6 sm:px-10 border-b border-gray-200 dark:border-slate-700">
                    <h6 class="text-lg text-gray-800 dark:text-white">Akses Pintas Modul</h6>
                    <p class="text-xs text-gray-400 font-normal mt-1">Navigasi cepat ke area manajemen penting</p>
                </div>
                <div class="p-6 sm:p-10">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <a href="<?= e(base_url('/administrator/user/admin')) ?>" class="p-4 rounded-2xl border border-gray-200 dark:border-slate-700 hover:border-blue-500 dark:hover:border-sky-500 hover:bg-slate-50/50 dark:hover:bg-slate-700/30 hover:shadow-xs transition-all flex items-center justify-between group">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gray-100 dark:bg-slate-700/60 rounded-xl flex items-center justify-center text-gray-700 dark:text-slate-200 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <i class="ri-user-settings-fill text-lg"></i>
                                </div>
                                <span class="text-sm font-bold text-gray-700 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors">Kelola Admin</span>
                            </div>
                            <i class="ri-arrow-right-s-line text-gray-400 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors"></i>
                        </a>

                        <a href="<?= e(base_url('/administrator/logs')) ?>" class="p-4 rounded-2xl border border-gray-200 dark:border-slate-700 hover:border-blue-500 dark:hover:border-sky-500 hover:bg-slate-50/50 dark:hover:bg-slate-700/30 hover:shadow-xs transition-all flex items-center justify-between group">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gray-100 dark:bg-slate-700/60 rounded-xl flex items-center justify-center text-gray-700 dark:text-slate-200 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <i class="ri-mac-fill text-lg"></i>
                                </div>
                                <span class="text-sm font-bold text-gray-700 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors">Log Monitoring</span>
                            </div>
                            <i class="ri-arrow-right-s-line text-gray-400 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors"></i>
                        </a>

                        <a href="<?= e(base_url('/admin/dashboard')) ?>" class="p-4 rounded-2xl border border-gray-200 dark:border-slate-700 hover:border-blue-500 dark:hover:border-sky-500 hover:bg-slate-50/50 dark:hover:bg-slate-700/30 hover:shadow-xs transition-all flex items-center justify-between group">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gray-100 dark:bg-slate-700/60 rounded-xl flex items-center justify-center text-gray-700 dark:text-slate-200 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <i class="ri-dashboard-fill text-lg"></i>
                                </div>
                                <span class="text-sm font-bold text-gray-700 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors">Panel Akademik</span>
                            </div>
                            <i class="ri-arrow-right-s-line text-gray-400 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors"></i>
                        </a>

                        <a href="<?= e(base_url('/admin/tahun-ajaran')) ?>" class="p-4 rounded-2xl border border-gray-200 dark:border-slate-700 hover:border-blue-500 dark:hover:border-sky-500 hover:bg-slate-50/50 dark:hover:bg-slate-700/30 hover:shadow-xs transition-all flex items-center justify-between group">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gray-100 dark:bg-slate-700/60 rounded-xl flex items-center justify-center text-gray-700 dark:text-slate-200 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                    <i class="ri-calendar-fill text-lg"></i>
                                </div>
                                <span class="text-sm font-bold text-gray-700 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors">Tahun Ajaran</span>
                            </div>
                            <i class="ri-arrow-right-s-line text-gray-400 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- SECTION MONITORING & STATUS SISTEM -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- TABEL LOG AKTIVITAS -->
                <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 flex flex-col justify-between overflow-hidden">
                    <div>
                        <div class="font-bold py-6 px-6 sm:px-8 border-b border-gray-200 dark:border-slate-700 flex items-center justify-between">
                            <div>
                                <h6 class="text-lg text-gray-800 dark:text-white">Aktivitas Sistem Terbaru</h6>
                                <p class="text-xs text-gray-400 font-normal mt-1">Riwayat akses pengguna ke platform</p>
                            </div>
                            <a href="<?= e(base_url('/administrator/logs')) ?>" class="text-xs font-bold text-blue-600 dark:text-sky-400 hover:text-indigo-600 dark:hover:text-sky-300 flex items-center gap-1 transition-colors">
                                Lihat Semua <i class="ri-arrow-right-s-line"></i>
                            </a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-gray-50 dark:bg-slate-700/40 border-b border-gray-100 dark:border-slate-700/60 text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                                    <tr>
                                        <th class="py-3 px-6">Pengguna</th>
                                        <th class="py-3 px-6">Role</th>
                                        <th class="py-3 px-6">Aksi</th>
                                        <th class="py-3 px-6">IP Address</th>
                                        <th class="py-3 px-6">Waktu</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 text-gray-700 dark:text-slate-200">
                                    <?php if (!empty($recentLogs)): ?>
                                        <?php foreach ($recentLogs as $log): ?>
                                            <tr class="hover:bg-gray-50/50 dark:hover:bg-slate-700/30 transition-colors">
                                                <td class="py-4 px-6 font-bold text-gray-800 dark:text-white"><?= e($log['full_name'] ?? $log['username'] ?? 'Sistem') ?></td>
                                                <td class="py-4 px-6">
                                                    <span class="px-2.5 py-1 rounded-xl text-xs font-semibold bg-gray-100 dark:bg-slate-700/60 text-gray-700 dark:text-slate-200">
                                                        <?= e($log['role'] ?? '-') ?>
                                                    </span>
                                                </td>
                                                <td class="py-4 px-6"><?= e($log['action'] ?? '-') ?></td>
                                                <td class="py-4 px-6"><code class="text-xs bg-gray-100 dark:bg-slate-700/60 px-2 py-1 rounded-lg text-gray-600 dark:text-slate-300 font-mono"><?= e($log['ip_address'] ?? '-') ?></code></td>
                                                <td class="py-4 px-6 text-xs text-gray-400"><?= e($log['created_at'] ?? '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="py-8 text-center text-gray-400 text-xs">Belum ada riwayat aktivitas.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR STATUS (SOFT DELETE & DB INFO) -->
                <div class="space-y-6">

                    <!-- SOFT DELETE STATS -->
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-6">
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60 mb-4">
                            <h6 class="font-bold text-gray-800 dark:text-white">Data Terhapus</h6>
                            <span class="text-xs font-semibold text-gray-400">Soft Delete</span>
                        </div>
                        <div class="space-y-3 text-xs">
                            <div class="flex justify-between items-center py-1">
                                <span class="text-gray-600 dark:text-slate-300 flex items-center gap-2"><i class="ri-user-line text-gray-400"></i> Akun User</span>
                                <span class="font-extrabold text-gray-800 dark:text-white bg-gray-100 dark:bg-slate-700/60 px-2.5 py-1 rounded-xl"><?= $deletedUsersCount ?></span>
                            </div>
                            <div class="flex justify-between items-center py-1">
                                <span class="text-gray-600 dark:text-slate-300 flex items-center gap-2"><i class="ri-book-2-line text-gray-400"></i> Mata Pelajaran</span>
                                <span class="font-extrabold text-gray-800 dark:text-white bg-gray-100 dark:bg-slate-700/60 px-2.5 py-1 rounded-xl"><?= $deletedSubjectsCount ?></span>
                            </div>
                            <div class="flex justify-between items-center py-1">
                                <span class="text-gray-600 dark:text-slate-300 flex items-center gap-2"><i class="ri-calendar-line text-gray-400"></i> Tahun Ajaran Nonaktif</span>
                                <span class="font-extrabold text-gray-800 dark:text-white bg-gray-100 dark:bg-slate-700/60 px-2.5 py-1 rounded-xl"><?= $inactiveYearsCount ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- DB INFO -->
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 p-6">
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-slate-700/60 mb-4">
                            <h6 class="font-bold text-gray-800 dark:text-white">Server Database</h6>
                            <i class="ri-database-2-line text-gray-400"></i>
                        </div>
                        <div class="space-y-3 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-slate-400">Database</span>
                                <span class="font-bold text-gray-800 dark:text-white"><?= e($dbName) ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-slate-400">Versi Engine</span>
                                <span class="font-bold text-gray-800 dark:text-white"><?= e($dbVersion) ?></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-slate-400">Backup Terakhir</span>
                                <span class="font-bold text-gray-800 dark:text-white"><?= e($lastBackupTime) ?></span>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

        </div>
    </div>
</div>
<!-- main end -->
