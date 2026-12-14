<?php
/**
 * @var array $data
 *
 * Halaman "Rekapitulasi Data" — laporan statistik dan rekapitulasi peran Admin (role Admin).
 */
$students = is_array($data['students'] ?? null) ? $data['students'] : [];
$totalStudents = (int) ($data['totalStudents'] ?? count($students));
$totalTeachers = (int) ($data['totalTeachers'] ?? 0);
$totalClassrooms = (int) ($data['totalClassrooms'] ?? 0);
$totalSubjects = (int) ($data['totalSubjects'] ?? 0);

$classVII = (int) ($data['classVII'] ?? 0);
$classVIII = (int) ($data['classVIII'] ?? 0);
$classIX = (int) ($data['classIX'] ?? 0);

$activeYear = is_array($data['activeYear'] ?? null) ? $data['activeYear'] : null;
?>

<!-- main start -->
<main
    class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
    x-data="{
        exportModal: false,
        exportFormat: 'pdf'
    }"
    @keydown.window.escape="exportModal = false">

    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- 1. BANNER KAPANREKAP -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-6 sm:p-8 shadow-xs flex flex-col md:flex-row items-start md:items-center justify-between gap-5 transition-colors">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="ri-file-chart-line text-2xl"></i>
                </div>
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Laporan Rekapitulasi</span>
                    <h3 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-white mt-0.5">
                        <?= htmlspecialchars(($activeYear['year_name'] ?? '-') . ' ' . ($activeYear['semester'] ?? '')) ?>
                    </h3>
                </div>
            </div>
            <div class="flex items-center gap-3 w-full md:w-auto">
                <button
                    type="button"
                    @click="exportModal = true"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-2xl bg-gradient-to-r from-emerald-900 via-emerald-700 to-teal-500 hover:from-emerald-950 hover:via-emerald-800 hover:to-teal-600 text-white text-xs sm:text-sm font-bold shadow-xs hover:shadow-md cursor-pointer transition-all active:scale-[0.98]">
                    <i class="ri-download-line text-base"></i>
                    <span>Unduh Laporan</span>
                </button>
                <a href="<?= base_url('/admin/rekap-data/export?format=csv') ?>" class="px-4 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 text-xs sm:text-sm font-semibold hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    Export CSV
                </a>
            </div>
        </div>

        <!-- 2. STATS CARDS GRID -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sm:gap-6">

            <!-- CARD: TOTAL SISWA -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-emerald-200 dark:hover:border-emerald-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Total Siswa</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white">
                        <?= $totalStudents ?>
                    </h3>
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-user-5-fill"></i>
                        <span>Terdaftar di Sistem</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="ri-user-5-fill text-2xl"></i>
                </div>
            </div>

            <!-- CARD: TOTAL GURU -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-blue-200 dark:hover:border-blue-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Total Guru</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white">
                        <?= $totalTeachers ?>
                    </h3>
                    <p class="text-xs text-blue-600 dark:text-sky-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-user-2-fill"></i>
                        <span>Pengajar</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <i class="ri-teacher-line text-2xl"></i>
                </div>
            </div>

            <!-- CARD: TOTAL KELAS -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-emerald-200 dark:hover:border-emerald-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Total Kelas</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white">
                        <?= $totalClassrooms ?>
                    </h3>
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-home-6-fill"></i>
                        <span>Rombongan Belajar</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="ri-group-3-fill text-2xl"></i>
                </div>
            </div>

            <!-- CARD: TOTAL MATA PELAJARAN -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-blue-200 dark:hover:border-blue-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Mata Pelajaran</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white">
                        <?= $totalSubjects ?>
                    </h3>
                    <p class="text-xs text-sky-600 dark:text-sky-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-book-2-fill"></i>
                        <span>Terdaftar</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <i class="ri-book-open-line text-2xl"></i>
                </div>
            </div>

        </div>

        <!-- 3. REKAPITULASI KELAS -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h4 class="text-base font-bold text-slate-800 dark:text-white">Distribusi Siswa per Tingkat Kelas</h4>
                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Jumlah siswa aktif per kelas pada tahun ajaran aktif</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-700/50 px-4 py-2 rounded-xl border border-slate-200/60 dark:border-slate-600 flex items-center gap-2.5 shrink-0">
                    <i class="ri-bar-chart-line text-sm text-slate-500 dark:text-slate-400"></i>
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Total:</span>
                    <span class="text-sm font-extrabold text-slate-800 dark:text-white"><?= $totalStudents ?> Siswa</span>
                </div>
            </div>

            <div class="p-5 sm:p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">

                    <!-- KELAS VII -->
                    <div class="border border-slate-200/80 dark:border-slate-700 rounded-2xl p-4 sm:p-5 bg-slate-50/50 dark:bg-slate-700/30 flex items-center justify-between transition-colors hover:border-emerald-300 dark:hover:border-emerald-700">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Tingkat Kelas</span>
                            <h5 class="text-base font-bold text-slate-700 dark:text-slate-200 mt-0.5">Kelas VII</h5>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Siswa Aktif</span>
                        </div>
                        <div class="text-right">
                            <span class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white"><?= $classVII ?></span>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Siswa Aktif</span>
                        </div>
                    </div>

                    <!-- KELAS VIII -->
                    <div class="border border-slate-200/80 dark:border-slate-700 rounded-2xl p-4 sm:p-5 bg-slate-50/50 dark:bg-slate-700/30 flex items-center justify-between transition-colors hover:border-emerald-300 dark:hover:border-emerald-700">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Tingkat Kelas</span>
                            <h5 class="text-base font-bold text-slate-700 dark:text-slate-200 mt-0.5">Kelas VIII</h5>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Siswa Aktif</span>
                        </div>
                        <div class="text-right">
                            <span class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white"><?= $classVIII ?></span>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Siswa Aktif</span>
                        </div>
                    </div>

                    <!-- KELAS IX -->
                    <div class="border border-slate-200/80 dark:border-slate-700 rounded-2xl p-4 sm:p-5 bg-slate-50/50 dark:bg-slate-700/30 flex items-center justify-between transition-colors hover:border-emerald-300 dark:hover:border-emerald-700">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Tingkat Kelas</span>
                            <h5 class="text-base font-bold text-slate-700 dark:text-slate-200 mt-0.5">Kelas IX</h5>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Siswa Aktif</span>
                        </div>
                        <div class="text-right">
                            <span class="text-2xl sm:text-3xl font-black text-slate-800 dark:text-white"><?= $classIX ?></span>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 block">Siswa Aktif</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- 4. TABEL RINCIAN SISWA -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-base font-bold text-slate-800 dark:text-white">Daftar Siswa Aktif</h4>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Daftar lengkap siswa yang masih terdaftar di tahun ajaran aktif</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-400 dark:text-slate-500">Tampilkan:</span>
                        <select
                            class="border border-slate-200 dark:border-slate-600 rounded-xl py-2 px-3 text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 bg-slate-50 dark:bg-slate-700/50 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 cursor-pointer"
                            disabled
                            placeholder="Loading...">
                            <option value="10">10 Siswa</option>
                            <option value="25">25 Siswa</option>
                            <option value="50">50 Siswa</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="p-5 sm:p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-center border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-700/40 border-b border-slate-200/80 dark:border-slate-700/80 text-[11px] font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider">
                                <th class="px-4 py-3.5 w-16">No</th>
                                <th class="px-4 py-3.5 text-left">NISN</th>
                                <th class="px-6 py-3.5 text-left">Nama Siswa</th>
                                <th class="px-4 py-3.5 w-28">Kelas</th>
                                <th class="px-4 py-3.5 w-32">Tahun Ajaran</th>
                                <th class="px-4 py-3.5 w-32">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-xs sm:text-sm">
                            <?php if (!empty($students)): ?>
                                <?php $no = 1; ?>
                                <?php foreach ($students as $val): ?>
                                    <tr>
                                        <td class="px-4 py-4 font-medium text-slate-400 dark:text-slate-500">
                                            <?= $no++ ?>
                                        </td>
                                        <td class="px-4 py-4 text-left font-medium text-slate-500 dark:text-slate-400 font-mono text-xs">
                                            <?= e($val['nisn'] ?? '-') ?>
                                        </td>
                                        <td class="px-6 py-4 text-left font-bold text-slate-800 dark:text-white">
                                            <?= e($val['full_name'] ?? '-') ?>
                                        </td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 border border-blue-100 dark:border-sky-900/50">
                                                <?= e($val['class_name'] ?? '-') ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 text-slate-500 dark:text-slate-400 font-medium">
                                            <?= e($val['academic_year_label'] ?? $val['ay_label'] ?? '-') ?>
                                        </td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Aktif
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-4 py-12 text-slate-400 dark:text-slate-500 text-center">
                                        <i class="ri-inbox-line text-4xl block mb-2 opacity-60"></i>
                                        Belum ada siswa terdaftar di tahun ajaran aktif ini.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION INFO -->
                <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400 dark:text-slate-500">
                    <span>Menampilkan <?= $totalStudents ?> siswa aktif dari total <?= $totalStudents ?> Siswa</span>
                    <span class="font-semibold text-slate-500 dark:text-slate-400">
                        Halaman 1 dari <?= max(1, (int)ceil($totalStudents / 10)) ?>
                    </span>
                </div>
            </div>
        </div>

    </div>

    <!-- MODAL EXPORT -->
    <div
        x-show="exportModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-export-title">

        <div
            x-show="exportModal"
            x-transition.opacity.duration.200ms
            @click="exportModal = false"
            class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>

        <div class="relative min-h-screen flex items-center justify-center p-4 sm:p-6">
            <div
                x-show="exportModal"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                @click.stop
                class="w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-xl overflow-hidden">

                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-700/60 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <i class="ri-download-line text-xl"></i>
                        </div>
                        <div>
                            <h4 id="modal-export-title" class="text-sm sm:text-base font-bold text-slate-800 dark:text-white">
                                Unduh Laporan
                            </h4>
                            <p class="text-xs text-slate-400 dark:text-slate-500">
                                Format laporan rekapitulasi
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="exportModal = false"
                        aria-label="Tutup modal"
                        class="w-9 h-9 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60 flex items-center justify-center cursor-pointer transition-colors">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    <div class="space-y-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 block mb-2">Format Laporan</span>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/40 cursor-pointer transition-all">
                                <input
                                    type="radio"
                                    name="format"
                                    value="pdf"
                                    x-model="exportFormat"
                                    class="text-emerald-600 focus:ring-emerald-500">
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">PDF</span>
                            </label>
                            <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/40 cursor-pointer transition-all">
                                <input
                                    type="radio"
                                    name="format"
                                    value="csv"
                                    x-model="exportFormat"
                                    class="text-emerald-600 focus:ring-emerald-500">
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">CSV</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-700/60">
                        <button
                            type="button"
                            @click="exportModal = false"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs sm:text-sm font-semibold cursor-pointer transition-all">
                            Batal
                        </button>
                        <button
                            type="button"
                            @click="exportModal = false"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-900 via-emerald-700 to-teal-500 hover:from-emerald-950 hover:via-emerald-800 hover:to-teal-600 text-white text-xs sm:text-sm font-bold shadow-xs hover:shadow-md cursor-pointer transition-all active:scale-95">
                            <i class="ri-download-line text-base"></i>
                            <span>Unduh Sekarang</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
