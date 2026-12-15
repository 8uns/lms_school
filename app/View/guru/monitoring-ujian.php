<?php

/** @var array $data */
$assessments = is_array($data['assessments'] ?? null) ? $data['assessments'] : [];
$visibleAssessments = is_array($data['visible_assessments'] ?? null) ? $data['visible_assessments'] : $assessments;
$visibleAssessmentsTotal = (int) ($data['visible_assessments_total'] ?? count($visibleAssessments));
$academicYears = is_array($data['academic_years'] ?? null) ? $data['academic_years'] : [];
$activeYearId = (int) ($data['active_year_id'] ?? 0);
$selectedAyId = (int) ($data['selected_ay_id'] ?? $activeYearId);
$isActiveSemester = (bool) ($data['is_active_semester'] ?? true);
$scope = (string) ($data['scope'] ?? 'priority');
$scopeCounts = is_array($data['scope_counts'] ?? null) ? $data['scope_counts'] : ['priority' => 0, 'ongoing' => 0, 'today' => 0, 'all' => count($assessments)];
$rows = is_array($data['monitoring_rows'] ?? null) ? $data['monitoring_rows'] : [];
$selectedId = (int) ($data['selected_assessment_id'] ?? 0);
$serverUnixNow = (int) ($data['server_unix_now'] ?? time());
$toleranceMinutes = (int) ($data['tolerance_minutes'] ?? 5);
$violationMap = is_array($data['violation_map'] ?? null) ? $data['violation_map'] : [];
$maxWarnings = (int) ($data['max_warnings'] ?? 2);

$buildScopeUrl = static function (string $targetScope) use ($selectedAyId): string {
    $params = ['scope' => $targetScope];
    if ($selectedAyId > 0) {
        $params['ay'] = (string) $selectedAyId;
    }
    return base_url('/guru/monitoring-ujian') . '?' . http_build_query($params);
};

$reloadUrl = $selectedId > 0
    ? base_url('/guru/monitoring-ujian/' . $selectedId)
    : $buildScopeUrl($scope);

$mStats = is_array($data['monitoring_stats'] ?? null) ? $data['monitoring_stats'] : null;
$countWorking = $mStats !== null ? (int) ($mStats['working'] ?? 0) : 0;
$countDone = $mStats !== null ? (int) ($mStats['done'] ?? 0) : 0;
$countGraded = $mStats !== null ? (int) ($mStats['graded'] ?? 0) : 0;
$countNotStarted = $mStats !== null ? (int) ($mStats['not_started'] ?? 0) : 0;

if ($mStats === null) {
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
}

$timersMap = [];
foreach ($assessments as $a) {
    $aid = (int) $a['id'];
    $timersMap[(string) $aid] = [
        'id' => $aid,
        'durationSeconds' => max(1, (int) ($a['duration_minutes'] ?? 1) * 60),
        'secondsUntilStart' => (int) ($a['seconds_until_start'] ?? 0),
        'remainingSeconds' => (int) ($a['remaining_seconds'] ?? 0),
        'toleranceRemainingSeconds' => (int) ($a['tolerance_remaining_seconds'] ?? 0),
    ];
}

$monitoringTimePayload = [
    'serverUnixNow' => $serverUnixNow,
    'toleranceMinutes' => $toleranceMinutes,
    'timers' => (object) $timersMap,
];
?>

<script type="application/json" id="monitoring-time-data"><?= json_encode($monitoringTimePayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="monitoringLiveClock()"
      x-init="init()">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Header & Filter Asesmen -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Monitoring Ujian</h1>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-mono font-bold bg-blue-50 text-blue-700 border border-blue-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span x-text="serverClockText"></span>
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Pantau waktu berjalan setiap asesmen dan status pengerjaan peserta secara langsung (zona waktu server WIT).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Filter Semester / Tahun Ajaran (termasuk riwayat tahun sebelumnya) -->
                <select onchange="window.location.href = this.value"
                        aria-label="Filter Tahun Ajaran dan Semester"
                        class="px-3.5 py-2.5 rounded-xl text-sm font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <?php foreach ($academicYears as $ay): ?>
                        <?php
                        $ayId = (int) $ay['id'];
                        $ayDefaultScope = ($ayId === $activeYearId) ? 'priority' : 'all';
                        $ayUrl = base_url('/guru/monitoring-ujian') . '?' . http_build_query(['ay' => (string) $ayId, 'scope' => $ayDefaultScope]);
                        $ayText = ($ay['year_name'] ?? '-') . ' - ' . ($ay['semester'] ?? '-') . ($ayId === $activeYearId ? ' (Aktif)' : ' (Riwayat)');
                        ?>
                        <option value="<?= e($ayUrl) ?>" <?= $selectedAyId === $ayId ? 'selected' : '' ?>>
                            T.A. <?= e($ayText) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Filter Asesmen Spesifik -->
                <select onchange="window.location.href = this.value"
                        aria-label="Filter Asesmen"
                        class="px-3.5 py-2.5 rounded-xl text-sm font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500 max-w-xs sm:max-w-sm">
                    <option value="<?= e($buildScopeUrl($isActiveSemester ? $scope : 'all')) ?>" <?= $selectedId === 0 ? 'selected' : '' ?>>
                        Semua Asesmen di Semester Ini (<?= count($assessments) ?>)
                    </option>
                    <?php foreach ($assessments as $a): ?>
                        <option value="<?= e(base_url('/guru/monitoring-ujian/' . (int) $a['id'])) ?>"
                                <?= $selectedId === (int) $a['id'] ? 'selected' : '' ?>>
                            <?= e(($a['title'] ?? '') . ' · ' . ($a['class_name'] ?? '') . ' (' . ($a['subject_name'] ?? '') . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <a href="<?= e($reloadUrl) ?>"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 shadow-sm transition-all">
                    <i class="ri-refresh-line text-base"></i>
                    <span>Muat Ulang</span>
                </a>
            </div>
        </div>

        <!-- Tab Prioritas Filter Waktu (hanya saat tidak mengunci 1 asesmen) -->
        <?php if ($selectedId === 0): ?>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex flex-wrap items-center gap-1.5 p-1.5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 shadow-2xs">
                    <?php
                    $tabs = [
                        'priority' => ['label' => 'Prioritas (Berlangsung / Hari Ini)', 'icon' => 'ri-flashlight-line', 'count' => (int) ($scopeCounts['priority'] ?? 0)],
                        'ongoing' => ['label' => 'Sedang Berlangsung', 'icon' => 'ri-live-line', 'count' => (int) ($scopeCounts['ongoing'] ?? 0)],
                        'today' => ['label' => 'Hari Ini', 'icon' => 'ri-calendar-check-line', 'count' => (int) ($scopeCounts['today'] ?? 0)],
                        'all' => ['label' => 'Semua Semester Ini', 'icon' => 'ri-archive-line', 'count' => (int) ($scopeCounts['all'] ?? 0)],
                    ];
                    ?>
                    <?php foreach ($tabs as $key => $t): ?>
                        <?php $isActiveTab = ($scope === $key); ?>
                        <a href="<?= e($buildScopeUrl($key)) ?>"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold transition-all <?= $isActiveTab
                               ? 'bg-blue-600 text-white shadow-xs'
                               : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700/60' ?>">
                            <i class="<?= e($t['icon']) ?>"></i>
                            <span><?= e($t['label']) ?></span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] <?= $isActiveTab ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300' ?>">
                                <?= $t['count'] ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if (!$isActiveSemester): ?>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                        <i class="ri-history-line"></i>
                        Mode Riwayat Semester Sebelumnya
                    </span>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-blue-50/70 dark:bg-sky-950/30 border border-blue-200/80 dark:border-sky-800/60 text-xs sm:text-sm">
                <span class="font-semibold text-blue-800 dark:text-sky-200 flex items-center gap-2">
                    <i class="ri-focus-3-line text-base"></i>
                    Sedang memantau 1 asesmen spesifik.
                </span>
                <a href="<?= e($buildScopeUrl($isActiveSemester ? 'priority' : 'all')) ?>"
                   class="font-bold text-blue-700 dark:text-sky-300 hover:underline shrink-0">
                    ← Kembali ke Semua Asesmen
                </a>
            </div>
        <?php endif; ?>

        <!-- Waktu Live Setiap Asesmen -->
        <?php if (!empty($visibleAssessments)): ?>
            <section class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="ri-timer-flash-line text-lg text-blue-600 dark:text-sky-400"></i>
                        <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Waktu Live Asesmen (<?= count($visibleAssessments) ?><?= $visibleAssessmentsTotal > count($visibleAssessments) ? ' dari ' . $visibleAssessmentsTotal : '' ?>)
                        </h2>
                    </div>
                    <span class="text-xs text-slate-400 dark:text-slate-500">
                        Toleransi pengumpulan: <?= $toleranceMinutes ?> menit
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    <?php foreach ($visibleAssessments as $a): ?>
                        <?php $aid = (int) $a['id']; ?>
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 p-5 shadow-xs flex flex-col justify-between gap-4 transition-colors">
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-400 truncate">
                                            <?= e($a['subject_name'] ?? '-') ?> · Kelas <?= e($a['class_name'] ?? '-') ?>
                                        </p>
                                        <h3 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white truncate mt-0.5">
                                            <?= e($a['title'] ?? '-') ?>
                                        </h3>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 inline-flex items-center gap-1.5"
                                          :class="phaseBadgeClass(<?= $aid ?>)">
                                        <span x-show="getPhase(<?= $aid ?>) === 'live'" class="w-1.5 h-1.5 rounded-full bg-current animate-ping"></span>
                                        <span x-text="phaseLabel(<?= $aid ?>)"></span>
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                    <span class="inline-flex items-center gap-1">
                                        <i class="ri-calendar-event-line text-slate-400"></i>
                                        <?= e($a['start_time'] ?? '-') ?>
                                    </span>
                                    <span>s/d</span>
                                    <span><?= e($a['end_time'] ?? '-') ?> WIT</span>
                                    <span>· <?= (int) ($a['duration_minutes'] ?? 0) ?> mnt</span>
                                </div>
                            </div>

                            <!-- Live Timer Display + Progress Bar -->
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700/70 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400"
                                          x-text="timerCaption(<?= $aid ?>)"></span>
                                    <span class="font-mono text-lg sm:text-xl font-extrabold"
                                          :class="timerTextClass(<?= $aid ?>)"
                                          x-text="timerValue(<?= $aid ?>)"></span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-700"
                                         :class="progressBarClass(<?= $aid ?>)"
                                         :style="'width: ' + progressPercent(<?= $aid ?>) + '%'"></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs pt-0.5">
                                <span class="text-slate-400">
                                    <?= e($a['assessment_type'] ?? '-') ?> · <?= e($a['category'] ?? '-') ?>
                                </span>
                                <?php if ($selectedId !== $aid): ?>
                                    <a href="<?= e(base_url('/guru/monitoring-ujian/' . $aid)) ?>"
                                       class="font-semibold text-blue-600 dark:text-sky-400 hover:underline inline-flex items-center gap-1">
                                        <span>Fokus Kelas Ini</span>
                                        <i class="ri-arrow-right-s-line"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="font-semibold text-emerald-600 dark:text-emerald-400">Sedang Dipantau</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php elseif ($selectedId === 0 && !empty($assessments) && $scope !== 'all'): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-sky-950/50 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                        <i class="ri-calendar-event-line text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-slate-800 dark:text-white">
                            Tidak ada asesmen yang sedang berlangsung atau dijadwalkan hari ini.
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Terdapat <strong><?= count($assessments) ?></strong> asesmen Publish pada semester ini yang dapat Anda lihat riwayatnya.
                        </p>
                    </div>
                </div>
                <a href="<?= e($buildScopeUrl('all')) ?>"
                   class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition-colors shrink-0">
                    <span>Tampilkan Semua Semester Ini</span>
                    <i class="ri-arrow-right-line"></i>
                </a>
            </div>
        <?php endif; ?>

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
            <form method="GET" action="<?= e(base_url($selectedId > 0 ? '/guru/monitoring-ujian/' . $selectedId : '/guru/monitoring-ujian')) ?>" class="p-5 border-b border-slate-100 dark:border-slate-700/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <?php if ($selectedId === 0): ?>
                    <?php if ($selectedAyId > 0): ?>
                        <input type="hidden" name="ay" value="<?= $selectedAyId ?>">
                    <?php endif; ?>
                    <input type="hidden" name="scope" value="<?= e($scope) ?>">
                <?php endif; ?>
                <div class="relative flex-1 max-w-md">
                    <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="q" value="<?= e($data['search'] ?? '') ?>" placeholder="Cari nama siswa, NISN, atau kelas..."
                           class="w-full pl-10 pr-4 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()"
                            class="px-3 py-2 rounded-xl text-sm bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" <?= ($data['filter_status'] ?? '') === '' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="Sedang Mengerjakan" <?= ($data['filter_status'] ?? '') === 'Sedang Mengerjakan' ? 'selected' : '' ?>>Sedang Mengerjakan</option>
                        <option value="Selesai" <?= ($data['filter_status'] ?? '') === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                        <option value="Sudah Dinilai" <?= ($data['filter_status'] ?? '') === 'Sudah Dinilai' ? 'selected' : '' ?>>Sudah Dinilai</option>
                        <option value="Belum Dikerjakan" <?= ($data['filter_status'] ?? '') === 'Belum Dikerjakan' ? 'selected' : '' ?>>Belum Dikerjakan</option>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 text-xs font-bold cursor-pointer">
                        Cari
                    </button>
                </div>
            </form>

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
                                <th class="py-3.5 px-4">Waktu Live</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-4 text-center">Pelanggaran</th>
                                <th class="py-3.5 px-4">Mulai</th>
                                <th class="py-3.5 px-4">Kumpul</th>
                                <th class="py-3.5 px-4 text-right">Nilai</th>
                                <th class="py-3.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            <?php foreach ($rows as $row): ?>
                                <?php
                                $rowAssessmentId = (int) ($row['assessment_id'] ?? 0);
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
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/20 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <p class="font-bold text-slate-800 dark:text-white"><?= e($row['student_name'] ?? '-') ?></p>
                                        <p class="text-xs text-slate-400"><?= e($row['nisn'] ?? '-') ?> · <?= e($row['class_name'] ?? '-') ?></p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-slate-700 dark:text-slate-200"><?= e($row['title'] ?? '-') ?></p>
                                        <p class="text-xs text-slate-400"><?= e($row['subject_name'] ?? '-') ?> · <?= e($row['category'] ?? '-') ?></p>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-mono text-xs font-bold"
                                              :class="phaseBadgeClass(<?= $rowAssessmentId ?>)">
                                            <i class="ri-timer-line"></i>
                                            <span x-text="compactTimer(<?= $rowAssessmentId ?>)"></span>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap <?= $badgeClass ?>">
                                            <?= e($st) ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <?php
                                        $rowSubId = (int) ($row['submission_id'] ?? 0);
                                        $vCount = $rowSubId > 0 ? (int) ($violationMap[$rowSubId] ?? 0) : 0;
                                        ?>
                                        <?php if ($rowSubId <= 0): ?>
                                            <span class="text-xs text-slate-400">—</span>
                                        <?php elseif ($vCount > $maxWarnings): ?>
                                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                                <?= $vCount ?> (Auto-Selesai)
                                            </span>
                                        <?php elseif ($vCount > 0): ?>
                                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300">
                                                <?= $vCount ?> / <?= $maxWarnings ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                0
                                            </span>
                                        <?php endif; ?>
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
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <?php if (!empty($row['submission_id'])): ?>
                                            <a href="<?= e(base_url('/guru/jawaban-siswa/' . (int) $row['submission_id'])) ?>"
                                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-blue-600 dark:text-sky-400 bg-blue-50 dark:bg-sky-950/40 hover:bg-blue-100 dark:hover:bg-sky-950/70 transition-colors">
                                                <i class="ri-eye-line"></i>
                                                <span>Lihat Jawaban</span>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-slate-400">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="px-5 pb-5">
                    <?php \App\Core\View::render('layouts/pagination', ['pagination' => $data['pagination'] ?? null]); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
<!-- main end -->

<script>
function monitoringLiveClock() {
    const rawEl = document.getElementById('monitoring-time-data');
    const cfg = rawEl ? JSON.parse(rawEl.textContent || '{}') : {};
    const witFormatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jayapura',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    });

    return {
        search: '',
        filterStatus: '',
        serverUnixBase: Number(cfg.serverUnixNow || Math.floor(Date.now() / 1000)),
        elapsed: 0,
        timers: cfg.timers || {},

        init() {
            setInterval(() => {
                this.elapsed++;
            }, 1000);
        },

        get serverClockText() {
            const nowMs = (this.serverUnixBase + this.elapsed) * 1000;
            return witFormatter.format(new Date(nowMs)).replace(/\./g, ':') + ' WIT';
        },

        getTimer(aid) {
            return this.timers[String(aid)] || null;
        },

        formatDuration(totalSec) {
            const sec = Math.max(0, Math.floor(totalSec));
            const d = Math.floor(sec / 86400);
            const h = Math.floor((sec % 86400) / 3600);
            const m = Math.floor((sec % 3600) / 60);
            const s = sec % 60;
            const pad = (n) => String(n).padStart(2, '0');
            if (d > 0) return `${d}h ${pad(h)}:${pad(m)}:${pad(s)}`;
            return `${pad(h)}:${pad(m)}:${pad(s)}`;
        },

        getPhase(aid) {
            const t = this.getTimer(aid);
            if (!t) return 'ended';
            const untilStart = t.secondsUntilStart - this.elapsed;
            const rem = t.remainingSeconds - this.elapsed;
            const tolRem = t.toleranceRemainingSeconds - this.elapsed;

            if (untilStart > 0) return 'upcoming';
            if (rem > 0) return 'live';
            if (tolRem > 0) return 'tolerance';
            return 'ended';
        },

        phaseLabel(aid) {
            const p = this.getPhase(aid);
            if (p === 'upcoming') return 'Belum Dimulai';
            if (p === 'live') return 'Sedang Berlangsung';
            if (p === 'tolerance') return 'Masa Toleransi';
            return 'Waktu Habis';
        },

        phaseBadgeClass(aid) {
            const p = this.getPhase(aid);
            if (p === 'upcoming') return 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300';
            if (p === 'live') {
                const t = this.getTimer(aid);
                const rem = t ? (t.remainingSeconds - this.elapsed) : 0;
                return rem <= 300
                    ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300'
                    : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
            }
            if (p === 'tolerance') return 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
            return 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
        },

        timerCaption(aid) {
            const p = this.getPhase(aid);
            if (p === 'upcoming') return 'Mulai Dalam';
            if (p === 'live') return 'Sisa Waktu Ujian';
            if (p === 'tolerance') return 'Sisa Masa Toleransi';
            return 'Status Waktu';
        },

        timerValue(aid) {
            const t = this.getTimer(aid);
            if (!t) return '00:00:00';
            const p = this.getPhase(aid);
            if (p === 'upcoming') return this.formatDuration(t.secondsUntilStart - this.elapsed);
            if (p === 'live') return this.formatDuration(t.remainingSeconds - this.elapsed);
            if (p === 'tolerance') return this.formatDuration(t.toleranceRemainingSeconds - this.elapsed);
            return 'Selesai';
        },

        compactTimer(aid) {
            const p = this.getPhase(aid);
            if (p === 'upcoming') return 'Mulai ' + this.timerValue(aid);
            if (p === 'live') return this.timerValue(aid);
            if (p === 'tolerance') return 'Tol. ' + this.timerValue(aid);
            return 'Berakhir';
        },

        timerTextClass(aid) {
            const p = this.getPhase(aid);
            if (p === 'upcoming') return 'text-indigo-600 dark:text-indigo-400';
            if (p === 'live') {
                const t = this.getTimer(aid);
                const rem = t ? (t.remainingSeconds - this.elapsed) : 0;
                return rem <= 300 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400';
            }
            if (p === 'tolerance') return 'text-amber-600 dark:text-amber-400';
            return 'text-slate-500 dark:text-slate-400';
        },

        progressPercent(aid) {
            const t = this.getTimer(aid);
            if (!t) return 100;
            const p = this.getPhase(aid);
            if (p === 'upcoming') return 0;
            if (p === 'live') {
                const rem = Math.max(0, t.remainingSeconds - this.elapsed);
                const done = Math.max(0, t.durationSeconds - rem);
                return Math.min(100, Math.round((done / t.durationSeconds) * 100));
            }
            return 100;
        },

        progressBarClass(aid) {
            const p = this.getPhase(aid);
            if (p === 'live') {
                const t = this.getTimer(aid);
                const rem = t ? (t.remainingSeconds - this.elapsed) : 0;
                return rem <= 300 ? 'bg-rose-500' : 'bg-emerald-500';
            }
            if (p === 'tolerance') return 'bg-amber-500';
            return 'bg-slate-400 dark:bg-slate-500';
        }
    };
}
</script>
