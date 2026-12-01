<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Siswa');
$page = htmlspecialchars($page ?? 'Riwayat Ujian');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Riwayat Ujian</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Semua asesmen yang sudah Anda kerjakan · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= base_url('/siswa/assessment') ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Ujian Aktif</span>
            </a>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center">
                        <i class="ri-history-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Daftar</p>
                        <h6 class="text-sm font-bold text-slate-800 dark:text-white">Asesmen yang sudah dikerjakan</h6>
                    </div>
                </div>
            </div>
            <div class="p-5 sm:p-6">
                <?php if (empty($history)): ?>
                    <div class="text-center py-12">
                        <i class="ri-folder-open-line text-4xl text-slate-300 dark:text-slate-600 mb-4"></i>
                        <p class="text-sm text-slate-400 dark:text-slate-500">Belum ada asesmen yang pernah Anda kerjakan.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($history as $h): ?>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors border border-slate-100 dark:border-slate-700/60">
                                <div class="flex items-center gap-3 shrink-0">
                                    <div class="w-14 h-14 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 flex items-center justify-center">
                                        <i class="ri-file-text-line text-xl text-slate-500 dark:text-slate-300"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                        <h6 class="text-sm font-bold text-slate-800 dark:text-white truncate"><?= htmlspecialchars($h['title'] ?? 'Judul') ?></h6>
                                        <span class="text-xs font-bold <?= $h['status'] === 'Sudah Dinilai' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' ?>">
                                            <?= htmlspecialchars($h['status'] ?? '—') ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-400">
                                        <?= htmlspecialchars($h['classroom'] ?? 'Kelas') ?> · <?= htmlspecialchars($h['subject'] ?? 'Mapel') ?>
                                        · <?= htmlspecialchars($h['date'] ?? 'waktu') ?>
                                        · Nilai <?= htmlspecialchars($h['score'] ?? '—') ?>
                                    </p>
                                </div>
                                <div class="shrink-0 text-center">
                                    <a href="<?= base_url('/siswa/nilai') ?>" class="text-xs font-semibold text-blue-600 dark:text-sky-400 hover:underline">Lihat detail →</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
