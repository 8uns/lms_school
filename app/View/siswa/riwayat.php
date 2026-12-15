<?php

/** @var array $data */
$history = is_array($history ?? null) ? $history : [];
$activeYear = is_array($activeYear ?? null) ? $activeYear : null;
$ayLabel = $activeYear !== null
    ? e(($activeYear['year_name'] ?? '-') . ' / ' . ($activeYear['semester'] ?? '-'))
    : '—';
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Riwayat Ujian</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Semua asesmen yang sudah Anda kerjakan · <?= $ayLabel ?>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?= e(base_url('/siswa/nilai')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all shadow-xs">
                    <i class="ri-bar-chart-line text-base"></i>
                    <span>Lihat Nilai</span>
                </a>
                <a href="<?= e(base_url('/siswa/assessment')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                    <i class="ri-clipboard-line text-base"></i>
                    <span>Ujian Aktif</span>
                </a>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center">
                        <i class="ri-history-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Daftar Pengerjaan</p>
                        <h6 class="text-sm font-bold text-slate-800 dark:text-white"><?= (int) ($total_history ?? count($history)) ?> asesmen tercatat</h6>
                    </div>
                </div>
            </div>

            <div class="p-5 sm:p-6">
                <?php if (empty($history)): ?>
                    <div class="text-center py-12">
                        <i class="ri-folder-open-line text-4xl text-slate-300 dark:text-slate-600 mb-3 block"></i>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada asesmen yang pernah Anda kerjakan.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($history as $h): ?>
                            <?php
                            $status = (string) ($h['status'] ?? 'Belum Dikerjakan');
                            $canView = !empty($h['can_view_result']);
                            $category = (string) ($h['category'] ?? '');
                            $badgeClass = match ($status) {
                                'Sudah Dinilai' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
                                'Selesai' => 'bg-blue-100 text-blue-700 dark:bg-sky-950/50 dark:text-sky-300',
                                'Sedang Mengerjakan' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
                                default => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                            };
                            ?>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-700/70 hover:bg-slate-50/80 dark:hover:bg-slate-700/20 transition-colors">
                                <div class="flex items-start gap-3.5 flex-1 min-w-0">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-700/70 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                                        <i class="ri-file-text-line text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <h6 class="text-sm sm:text-base font-bold text-slate-800 dark:text-white"><?= e($h['title'] ?? 'Judul') ?></h6>
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $badgeClass ?>">
                                                <?= e($status) ?>
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            <?= e($h['subject_name'] ?? '-') ?> · Kelas <?= e($h['class_name'] ?? '-') ?> · <?= e($h['assessment_type'] ?? '-') ?> (<?= e($category) ?>)
                                        </p>
                                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                                            Dikumpulkan: <?= e($h['submitted_at'] ?? 'Belum dikumpulkan') ?>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0">
                                    <div class="text-left sm:text-right">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nilai</p>
                                        <?php if ($canView && $h['total_score'] !== null): ?>
                                            <p class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400">
                                                <?= e(number_format((float) $h['total_score'], 2, ',', '.')) ?>
                                            </p>
                                        <?php elseif ($status === 'Sedang Mengerjakan'): ?>
                                            <p class="text-xs font-semibold text-amber-600 dark:text-amber-400">Sedang dikerjakan</p>
                                        <?php else: ?>
                                            <p class="text-xs font-semibold text-slate-400 dark:text-slate-500">
                                                <?= $category === 'Pilihan Ganda' ? 'Menunggu waktu ujian berakhir' : 'Menunggu koreksi guru' ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($canView): ?>
                                        <a href="<?= e(base_url('/siswa/hasil/' . (int) $h['submission_id'])) ?>"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 transition-colors">
                                            <span>Pembahasan</span>
                                            <i class="ri-arrow-right-line"></i>
                                        </a>
                                    <?php elseif ($status === 'Sedang Mengerjakan'): ?>
                                        <a href="<?= e(base_url('/siswa/assessment/' . (int) $h['assessment_id'])) ?>"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 transition-colors">
                                            <span>Lanjutkan</span>
                                            <i class="ri-play-line"></i>
                                        </a>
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
