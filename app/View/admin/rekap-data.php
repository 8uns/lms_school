<?php

/** @var array $data */
$students = $students ?? [];
$academicYears = $academic_years ?? [];
$classrooms = $classrooms ?? [];
$classDistribution = $classDistribution ?? [];
$selectedAyId = (int) ($selectedAyId ?? 0);
$isActiveSemester = (bool) ($isActiveSemester ?? true);
$selectedAy = $selectedAy ?? null;
$classroomId = (int) ($classroomId ?? 0);
$search = (string) ($search ?? '');
$pagination = $pagination ?? null;

$ayLabel = is_array($selectedAy)
    ? (string) ($selectedAy['year_name'] ?? '-') . ' · ' . (string) ($selectedAy['semester'] ?? '-')
    : 'Belum ada periode aktif';

$exportQuery = http_build_query(array_filter([
    'ay' => $selectedAyId > 0 ? (string) $selectedAyId : '',
    'classroom_id' => $classroomId > 0 ? (string) $classroomId : '',
    'q' => $search,
], static fn (string $v): bool => $v !== ''));
$xlsxUrl = base_url('/admin/rekap-data/export') . ($exportQuery !== '' ? '?' . $exportQuery . '&format=xlsx' : '?format=xlsx');
$csvUrl = base_url('/admin/rekap-data/export') . ($exportQuery !== '' ? '?' . $exportQuery . '&format=csv' : '?format=csv');
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Header & Ekspor -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 shadow-xs flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="ri-file-chart-line text-2xl"></i>
                </div>
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rekapitulasi Data Akademik</span>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-800 dark:text-white"><?= e($ayLabel) ?></h1>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                <a href="<?= e($xlsxUrl) ?>"
                   class="flex-1 md:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors">
                    <i class="ri-file-excel-2-line text-base"></i>
                    <span>Ekspor Excel (.xlsx)</span>
                </a>
                <a href="<?= e($csvUrl) ?>"
                   class="flex-1 md:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs sm:text-sm font-semibold transition-colors">
                    <i class="ri-file-text-line text-base"></i>
                    <span>Ekspor CSV</span>
                </a>
            </div>
        </div>

        <!-- Statistik Utama -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Siswa di Rombel</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1"><?= (int) ($totalStudents ?? 0) ?></p>
                <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-1">VII: <?= (int) ($classVII ?? 0) ?> · VIII: <?= (int) ($classVIII ?? 0) ?> · IX: <?= (int) ($classIX ?? 0) ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Guru Aktif</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1"><?= (int) ($totalTeachers ?? 0) ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Master Kelas</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1"><?= (int) ($totalClassrooms ?? 0) ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Mata Pelajaran</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1"><?= (int) ($totalSubjects ?? 0) ?></p>
            </div>
        </div>

        <!-- Ringkasan Per Kelas -->
        <?php if (!empty($classDistribution)): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs space-y-3">
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">Sebaran Siswa per Kelas</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2.5">
                    <?php foreach ($classDistribution as $cd): ?>
                        <?php $isSelectedClass = (int) ($cd['classroom_id'] ?? 0) === $classroomId; ?>
                        <a href="<?= e(base_url('/admin/rekap-data') . '?' . http_build_query(array_filter(['ay' => (string) $selectedAyId, 'classroom_id' => (string) ($cd['classroom_id'] ?? '')]))) ?>"
                           class="p-3 rounded-xl border transition-colors <?= $isSelectedClass
                               ? 'bg-blue-50 dark:bg-blue-950/40 border-blue-300 dark:border-blue-700'
                               : 'bg-slate-50/70 dark:bg-slate-900/40 border-slate-200/70 dark:border-slate-700/70 hover:border-blue-300' ?>">
                            <p class="text-xs font-bold text-slate-800 dark:text-white"><?= e($cd['class_name']) ?></p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5"><?= (int) ($cd['total_students'] ?? 0) ?> siswa</p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Filter & Tabel Siswa Terpaginasi -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs space-y-4">
            <form method="GET" action="<?= e(base_url('/admin/rekap-data')) ?>" class="flex flex-col lg:flex-row gap-3">
                <div class="flex-1 relative">
                    <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama siswa, NISN, atau kelas..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                </div>
                <select name="ay" class="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                    <?php foreach ($academicYears as $ay): ?>
                        <option value="<?= (int) $ay['id'] ?>" <?= (int) $ay['id'] === $selectedAyId ? 'selected' : '' ?>>
                            <?= e($ay['year_name']) ?> · <?= e($ay['semester']) ?><?= !empty($ay['is_active']) ? ' (Aktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="classroom_id" class="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($classrooms as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === $classroomId ? 'selected' : '' ?>>
                            Kelas <?= e($c['class_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">Terapkan</button>
                    <?php if ($search !== '' || $classroomId > 0 || !$isActiveSemester): ?>
                        <a href="<?= e(base_url('/admin/rekap-data')) ?>" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 text-sm font-semibold">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-700/80 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-700/40 border-b border-slate-200/80 dark:border-slate-700/80 text-[11px] font-bold text-slate-500 dark:text-slate-300 uppercase tracking-wider">
                            <th class="px-4 py-3.5 w-14 text-center">No</th>
                            <th class="px-4 py-3.5">NISN</th>
                            <th class="px-4 py-3.5">Nama Siswa</th>
                            <th class="px-4 py-3.5">Kelas</th>
                            <th class="px-4 py-3.5">Semester</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-xs sm:text-sm">
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400">Tidak ada data siswa pada filter ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = (int) ($pagination['from'] ?? 1); ?>
                            <?php foreach ($students as $st): ?>
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-700/30">
                                    <td class="px-4 py-3 text-center text-slate-400"><?= $no++ ?></td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-600 dark:text-slate-300"><?= e($st['nisn']) ?></td>
                                    <td class="px-4 py-3 font-semibold text-slate-800 dark:text-white"><?= e($st['full_name']) ?></td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300">
                                            <?= e($st['class_name']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-500 dark:text-slate-400"><?= e($st['year_name'] . ' · ' . $st['semester']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php include dirname(__DIR__) . '/layouts/pagination.php'; ?>
        </div>
    </div>
</main>
