<?php

/** @var array $data */
$assessments = is_array($assessments ?? null) ? $assessments : [];
$activeYear = is_array($activeYear ?? null) ? $activeYear : null;
$ayLabel = $activeYear !== null
    ? e(($activeYear['year_name'] ?? '-') . ' / ' . ($activeYear['semester'] ?? '-'))
    : 'Belum ada periode aktif';
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Daftar Ujian Aktif</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Asesmen yang tersedia untuk kelas Anda · <?= $ayLabel ?>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?= e(base_url('/siswa/riwayat')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all shadow-xs">
                    <i class="ri-history-line text-base"></i>
                    <span>Riwayat</span>
                </a>
                <a href="<?= e(base_url('/siswa/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                    <i class="ri-arrow-left-line text-base"></i>
                    <span>Dashboard</span>
                </a>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <i class="ri-clipboard-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Jadwal Asesmen</p>
                        <h6 class="text-sm font-bold text-slate-800 dark:text-white"><?= (int) ($total_assessments ?? count($assessments)) ?> asesmen dipublikasikan</h6>
                    </div>
                </div>
                <span class="text-xs text-slate-400 dark:text-slate-500 hidden sm:inline">Zona waktu: WIT (UTC+9)</span>
            </div>

            <div class="p-5 sm:p-6">
                <?php if (empty($assessments)): ?>
                    <div class="text-center py-12">
                        <i class="ri-inbox-line text-4xl text-slate-300 dark:text-slate-600 mb-3 block"></i>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada asesmen aktif untuk kelas Anda pada semester ini.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($assessments as $a): ?>
                            <?php
                            $subStatus = (string) ($a['submission_status'] ?? 'Belum Dikerjakan');
                            $isBefore = !empty($a['is_before_start']);
                            $isOpen = !empty($a['is_open']);
                            $isExpired = !empty($a['is_expired']);
                            $isAfterTol = !empty($a['is_after_tolerance']);
                            $subId = (int) ($a['submission_id'] ?? 0);

                            $badgeClass = 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
                            $badgeLabel = $subStatus;
                            if ($subStatus === 'Sudah Dinilai') {
                                $badgeClass = 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
                            } elseif ($subStatus === 'Selesai') {
                                $badgeClass = 'bg-blue-100 text-blue-700 dark:bg-sky-950/50 dark:text-sky-300';
                            } elseif ($subStatus === 'Sedang Mengerjakan') {
                                $badgeClass = 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
                            } elseif ($isOpen) {
                                $badgeClass = 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
                                $badgeLabel = 'Sedang Berlangsung';
                            } elseif ($isBefore) {
                                $badgeClass = 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300';
                                $badgeLabel = 'Belum Dimulai';
                            } elseif ($isExpired) {
                                $badgeClass = 'bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300';
                                $badgeLabel = 'Waktu Habis';
                            }

                            $canStartOrResume = ($subStatus === 'Sedang Mengerjakan' && !$isAfterTol)
                                || ($subStatus === 'Belum Dikerjakan' && $isOpen);
                            ?>
                            <div class="flex flex-col lg:flex-row lg:items-center gap-4 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-700/70 hover:bg-slate-50/80 dark:hover:bg-slate-700/20 transition-colors">
                                <div class="flex items-start gap-3.5 flex-1 min-w-0">
                                    <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                        <i class="ri-file-list-3-line text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <h6 class="text-sm sm:text-base font-bold text-slate-800 dark:text-white"><?= e($a['title'] ?? '') ?></h6>
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $badgeClass ?>">
                                                <?= e($badgeLabel) ?>
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            <?= e($a['subject_name'] ?? '-') ?> · Kelas <?= e($a['class_name'] ?? '-') ?> · Guru: <?= e($a['teacher_name'] ?? '-') ?>
                                        </p>
                                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-2 text-xs text-slate-500 dark:text-slate-400">
                                            <span class="inline-flex items-center gap-1">
                                                <i class="ri-bookmark-line text-slate-400"></i>
                                                <?= e($a['assessment_type'] ?? '-') ?> · <?= e($a['category'] ?? '-') ?>
                                            </span>
                                            <span class="inline-flex items-center gap-1">
                                                <i class="ri-calendar-event-line text-slate-400"></i>
                                                <?= e($a['start_time'] ?? '-') ?> s/d <?= e($a['end_time'] ?? '-') ?> WIT
                                            </span>
                                            <span class="inline-flex items-center gap-1">
                                                <i class="ri-timer-line text-slate-400"></i>
                                                <?= (int) ($a['duration_minutes'] ?? 0) ?> menit · <?= (int) ($a['item_count'] ?? 0) ?> soal
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 justify-end">
                                    <?php if ($canStartOrResume): ?>
                                        <a href="<?= e(base_url('/siswa/assessment/' . (int) $a['id'])) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                                            <i class="ri-play-circle-line text-base"></i>
                                            <span><?= $subStatus === 'Sedang Mengerjakan' ? 'Lanjutkan Ujian' : 'Mulai Ujian' ?></span>
                                        </a>
                                    <?php elseif (in_array($subStatus, ['Selesai', 'Sudah Dinilai'], true)): ?>
                                        <a href="<?= e(base_url('/siswa/riwayat')) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-blue-600 dark:text-sky-400 bg-blue-50 dark:bg-sky-950/40 hover:bg-blue-100 dark:hover:bg-sky-950/70 transition-colors">
                                            <i class="ri-eye-line"></i>
                                            <span>Lihat di Riwayat</span>
                                        </a>
                                    <?php elseif ($isBefore): ?>
                                        <span class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-700/70">
                                            Menunggu Jadwal
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3.5 py-2 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40">
                                            Ditutup
                                        </span>
                                    <?php endif; ?>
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
