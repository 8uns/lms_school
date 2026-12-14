<?php

/** @var array $data */
$assessments = is_array($data['assessments'] ?? null) ? $data['assessments'] : [];
$rows = is_array($data['monitoring_rows'] ?? null) ? $data['monitoring_rows'] : [];
$selectedId = (int) ($data['selected_assessment_id'] ?? 0);

$countWorking = 0;
$countDone = 0;
$countGraded = 0;
$countNotStarted = 0;

foreach ($rows as $r) {
    $st = (string) ($r['submission_status'] ?? 'Belum Dikerjakan');
    if ($st === 'Sedang Mengerjakan') {
        $countWorking++;
    } elseif ($st === 'Selesai') {
        $countDone++;
    } elseif ($st === 'Sudah Dinilai') {
        $countGraded++;
    } else {
        $countNotStarted++;
    }
}
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{ search: '', filterStatus: '' }">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Header & Filter Asesmen -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Monitoring Ujian</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Pantau status pengerjaan peserta secara langsung (submission lewat toleransi ditutup otomatis).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <select onchange="window.location.href = this.value"
                        class="px-3.5 py-2.5 rounded-xl text-sm font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="<?= e(base_url('/guru/monitoring-ujian')) ?>" <?= $selectedId === 0 ? 'selected' : '' ?>>
                        Semua Asesmen Publish (Semester Aktif)
                    </option>
                    <?php foreach ($assessments as $a): ?>
                        <option value="<?= e(base_url('/guru/monitoring-ujian/' . (int) $a['id'])) ?>"
                                <?= $selectedId === (int) $a['id'] ? 'selected' : '' ?>>
                            <?= e(($a['title'] ?? '') . ' · ' . ($a['class_name'] ?? '') . ' (' . ($a['subject_name'] ?? '') . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <a href="<?= e(base_url($selectedId > 0 ? '/guru/monitoring-ujian/' . $selectedId : '/guru/monitoring-ujian')) ?>"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 shadow-sm transition-all">
                    <i class="ri-refresh-line text-base"></i>
                    <span>Muat Ulang</span>
                </a>
            </div>
        </div>

        <!-- 4 Stat Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sedang Mengerjakan</p>
                <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1"><?= $countWorking ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Selesai</p>
                <p class="text-2xl font-extrabold text-blue-600 dark:text-sky-400 mt-1"><?= $countDone ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sudah Dinilai</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1"><?= $countGraded ?></p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Belum Dikerjakan</p>
                <p class="text-2xl font-extrabold text-slate-600 dark:text-slate-300 mt-1"><?= $countNotStarted ?></p>
            </div>
        </div>

        <!-- Tabel Peserta -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 dark:border-slate-700/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-md">
                    <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" x-model="search" placeholder="Cari nama siswa, NISN, atau kelas..."
                           class="w-full pl-10 pr-4 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <select x-model="filterStatus"
                        class="px-3 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="Sedang Mengerjakan">Sedang Mengerjakan</option>
                    <option value="Selesai">Selesai</option>
                    <option value="Sudah Dinilai">Sudah Dinilai</option>
                    <option value="Belum Dikerjakan">Belum Dikerjakan</option>
                </select>
            </div>

            <?php if (empty($rows)): ?>
                <div class="p-12 text-center">
                    <i class="ri-radar-line text-4xl text-slate-300 dark:text-slate-600 mb-3 block"></i>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada peserta pada asesmen Publish yang dipilih.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-700/70 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50/70 dark:bg-slate-800/80">
                                <th class="py-3.5 px-4">Siswa</th>
                                <th class="py-3.5 px-4">Asesmen</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-4">Mulai</th>
                                <th class="py-3.5 px-4">Kumpul</th>
                                <th class="py-3.5 px-4 text-right">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            <?php foreach ($rows as $row): ?>
                                <?php
                                $st = (string) ($row['submission_status'] ?? 'Belum Dikerjakan');
                                $searchKey = strtolower(
                                    ($row['student_name'] ?? '') . ' ' .
                                    ($row['nisn'] ?? '') . ' ' .
                                    ($row['class_name'] ?? '') . ' ' .
                                    ($row['title'] ?? '')
                                );
                                $badgeClass = match ($st) {
                                    'Sudah Dinilai' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
                                    'Selesai' => 'bg-blue-100 text-blue-700 dark:bg-sky-950/50 dark:text-sky-300',
                                    'Sedang Mengerjakan' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
                                    default => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                                };
                                ?>
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/20 transition-colors"
                                    x-show="(search === '' || <?= js_attr($searchKey) ?>.includes(search.toLowerCase())) && (filterStatus === '' || filterStatus === <?= js_attr($st) ?>)">
                                    <td class="py-3.5 px-4">
                                        <p class="font-bold text-slate-800 dark:text-white"><?= e($row['student_name'] ?? '-') ?></p>
                                        <p class="text-xs text-slate-400"><?= e($row['nisn'] ?? '-') ?> · <?= e($row['class_name'] ?? '-') ?></p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-slate-700 dark:text-slate-200"><?= e($row['title'] ?? '-') ?></p>
                                        <p class="text-xs text-slate-400"><?= e($row['subject_name'] ?? '-') ?> · <?= e($row['category'] ?? '-') ?></p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap <?= $badgeClass ?>">
                                            <?= e($st) ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                        <?= e($row['started_at'] ?? '—') ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                        <?= e($row['submitted_at'] ?? '—') ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-extrabold text-slate-800 dark:text-white whitespace-nowrap">
                                        <?= $row['total_score'] !== null ? e(number_format((float) $row['total_score'], 2, ',', '.')) : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
<!-- main end -->
