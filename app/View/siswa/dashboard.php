<?php

/** @var array $data */
$fullName = e($full_name ?? 'Siswa');
$roleLabel = e($role ?? 'Siswa');
$materials = is_array($materials ?? null) ? $materials : [];
$assessments = is_array($assessments ?? null) ? $assessments : [];
$grades = is_array($grades ?? null) ? $grades : [];
$discussions = is_array($discussions ?? null) ? $discussions : [];
$materialsViewedCount = (int) ($materialsViewedCount ?? count($materials));
$discussionsCount = (int) ($discussionsCount ?? count($discussions));
$studentClasses = is_array($student_classes ?? null) ? $student_classes : [];

$ay = is_array($data['activeYear'] ?? null) ? $data['activeYear'] : null;
$ayLabel = $ay !== null
    ? e(($ay['year_name'] ?? '-') . ' / ' . ($ay['semester'] ?? '-'))
    : '—';

$avgScore = 0;
if (!empty($grades)) {
    $scores = array_map(static fn ($g) => (float) ($g['total_score'] ?? 0), $grades);
    $avgScore = round(array_sum($scores) / count($scores), 2);
}
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Welcome -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">
                    Halo, <?= $fullName ?>
                </h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Kelas <?= e($studentClasses[0]['class_name'] ?? 'Belum tergabung kelas') ?> · <?= $ayLabel ?>
                </p>
            </div>
            <div class="flex items-center gap-2 text-sm text-slate-400 dark:text-slate-500">
                <i class="ri-account-circle-line text-base"></i>
                <span><?= $roleLabel ?></span>
            </div>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 gap-4 sm:gap-5 lg:gap-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center">
                        <i class="ri-booklet-line text-xl"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Materi Dipelajari</p>
                        <p class="text-xl font-extrabold"><?= $materialsViewedCount ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <i class="ri-clipboard-line text-xl"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ujian Aktif</p>
                        <p class="text-xl font-extrabold"><?= count($assessments) ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <i class="ri-bar-chart-line text-xl"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata</p>
                        <p class="text-xl font-extrabold"><?= $avgScore ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                        <i class="ri-discuss-line text-xl"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Diskusi</p>
                        <p class="text-xl font-extrabold"><?= $discussionsCount ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="<?= base_url('/siswa/materi') ?>" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-all hover:shadow-md hover:-translate-y-0.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center mb-3">
                    <i class="ri-book-read-line text-xl"></i>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Materi</p>
                <p class="text-sm font-semibold mt-0.5">Lihat bahan ajar</p>
            </a>
            <a href="<?= base_url('/siswa/assessment') ?>" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-all hover:shadow-md hover:-translate-y-0.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-3">
                    <i class="ri-clipboard-line text-xl"></i>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Ujian</p>
                <p class="text-sm font-semibold mt-0.5">Daftar ujian aktif</p>
            </a>
            <a href="<?= base_url('/siswa/diskusi') ?>" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-all hover:shadow-md hover:-translate-y-0.5">
                <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-3">
                    <i class="ri-discuss-line text-xl"></i>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Diskusi</p>
                <p class="text-sm font-semibold mt-0.5">Ikut diskusi materi</p>
            </a>
            <a href="<?= base_url('/siswa/nilai') ?>" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-all hover:shadow-md hover:-translate-y-0.5">
                <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-3">
                    <i class="ri-file-chart-line text-xl"></i>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Nilai</p>
                <p class="text-sm font-semibold mt-0.5">Lihat hasil belajar</p>
            </a>
        </div>

        <!-- Latest aselemen siswa (contoh) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                        <i class="ri-time-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Aktivitas Terbaru</p>
                        <h6 class="text-sm font-bold text-slate-800 dark:text-white">Asesmen berikutnya</h6>
                    </div>
                </div>
            </div>
            <div class="p-5 sm:p-6">
                <?php if (empty($assessments)): ?>
                    <p class="text-sm text-slate-400 dark:text-slate-500 text-center py-8">Belum ada asesmen aktif untuk kelas Anda.</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach (array_slice($assessments, 0, 4) as $a): ?>
                            <?php
                            $subStatus = (string) ($a['submission_status'] ?? 'Belum Dikerjakan');
                            $isOpen = !empty($a['is_open']);
                            $isBefore = !empty($a['is_before_start']);
                            $badgeClass = 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
                            $badgeText = $subStatus;
                            if ($subStatus === 'Sedang Mengerjakan') {
                                $badgeClass = 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400';
                            } elseif ($subStatus === 'Selesai' || $subStatus === 'Sudah Dinilai') {
                                $badgeClass = 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400';
                            } elseif ($isOpen) {
                                $badgeClass = 'bg-blue-100 text-blue-700 dark:bg-sky-950/40 dark:text-sky-400';
                                $badgeText = 'Sedang Berlangsung';
                            } elseif ($isBefore) {
                                $badgeText = 'Terjadwal';
                            }
                            ?>
                            <a href="<?= e(base_url('/siswa/assessment')) ?>" class="flex items-center gap-4 p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                                <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-700 flex items-center justify-center shrink-0">
                                    <i class="ri-flag-line text-lg text-slate-500 dark:text-slate-300"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white truncate"><?= e($a['title'] ?? 'Judul asesmen') ?></p>
                                    <p class="text-xs text-slate-400">
                                        <?= e($a['subject_name'] ?? 'Mapel') ?> · <?= e($a['category'] ?? '-') ?> · Mulai <?= e($a['start_time'] ?? '-') ?> WIT
                                    </p>
                                </div>
                                <span class="px-3 py-1.5 rounded-full text-xs font-bold shrink-0 <?= $badgeClass ?>">
                                    <?= e($badgeText) ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
