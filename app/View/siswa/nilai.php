<?php

/** @var array $data */
$grades = is_array($grades ?? null) ? $grades : [];
$activeYear = is_array($activeYear ?? null) ? $activeYear : null;
$ayLabel = $activeYear !== null
    ? e(($activeYear['year_name'] ?? '-') . ' / ' . ($activeYear['semester'] ?? '-'))
    : '—';

$fmtScore = static fn (?float $v): string => $v !== null ? number_format($v, 2, ',', '.') : '—';
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Lihat Nilai</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Ringkasan hasil asesmen yang sudah dirilis · <?= $ayLabel ?>
                </p>
            </div>
            <a href="<?= e(base_url('/siswa/riwayat')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-history-line text-base"></i>
                <span>Riwayat Ujian</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Pilihan Ganda</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1"><?= e($fmtScore($pgAvg ?? null)) ?></p>
                <p class="text-xs text-slate-400 mt-1"><?= (int) ($pgCount ?? 0) ?> asesmen dinilai</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Esai / Proyek</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1"><?= e($fmtScore($nonPgAvg ?? null)) ?></p>
                <p class="text-xs text-slate-400 mt-1"><?= (int) ($nonPgCount ?? 0) ?> asesmen dinilai</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Keseluruhan</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1"><?= e($fmtScore($overallAvg ?? null)) ?></p>
                <p class="text-xs text-slate-400 mt-1"><?= (int) ($overallCount ?? 0) ?> total asesmen</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <i class="ri-file-chart-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Daftar Nilai</p>
                        <h6 class="text-sm font-bold text-slate-800 dark:text-white">Nilai per asesmen (skala 0–100)</h6>
                    </div>
                </div>
            </div>
            <div class="p-5 sm:p-6">
                <?php if (empty($grades)): ?>
                    <div class="text-center py-12">
                        <i class="ri-file-chart-line text-4xl text-slate-300 dark:text-slate-600 mb-3 block"></i>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada nilai yang tersedia untuk ditampilkan.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($grades as $g): ?>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-700/70 hover:bg-slate-50/80 dark:hover:bg-slate-700/20 transition-colors">
                                <div class="w-16 h-16 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/70 dark:border-emerald-800/60 flex flex-col items-center justify-center shrink-0">
                                    <span class="text-[10px] font-bold uppercase text-emerald-600 dark:text-emerald-400">Skor</span>
                                    <span class="text-base font-extrabold text-emerald-700 dark:text-emerald-300">
                                        <?= $g['total_score'] !== null ? e(number_format((float) $g['total_score'], 2, ',', '.')) : '—' ?>
                                    </span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h6 class="text-sm sm:text-base font-bold text-slate-800 dark:text-white truncate"><?= e($g['title'] ?? 'Judul asesmen') ?></h6>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        <?= e($g['subject_name'] ?? '-') ?> · Kelas <?= e($g['class_name'] ?? '-') ?> · <?= e($g['assessment_type'] ?? '-') ?> (<?= e($g['category'] ?? '-') ?>)
                                    </p>
                                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                                        Dikumpulkan: <?= e($g['submitted_at'] ?? '-') ?>
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    <a href="<?= e(base_url('/siswa/hasil/' . (int) $g['submission_id'])) ?>"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-blue-600 dark:text-sky-400 bg-blue-50 dark:bg-sky-950/40 hover:bg-blue-100 dark:hover:bg-sky-950/70 transition-colors">
                                        <span>Lihat Pembahasan</span>
                                        <i class="ri-arrow-right-line"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php \App\Core\View::render('layouts/pagination', ['pagination' => $pagination ?? null]); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
