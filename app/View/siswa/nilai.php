<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Siswa');
$page = htmlspecialchars($page ?? 'Lihat Nilai');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Lihat Nilai</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Ringkasan hasil asesmen · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= base_url('/siswa/assessment') ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kecilkan</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kuis</p>
                <p class="text-lg font-extrabold text-slate-800 dark:text-white mt-1">0,00</p>
                <p class="text-[11px] text-slate-400">Tidak ada data</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tugas</p>
                <p class="text-lg font-extrabold text-slate-800 dark:text-white mt-1">0,00</p>
                <p class="text-[11px] text-slate-400">Tidak ada data</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata</p>
                <p class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">0,00</p>
                <p class="text-[11px] text-slate-400">Belum ada data</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <i class="ri-file-chart-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Daftar</p>
                        <h6 class="text-sm font-bold text-slate-800 dark:text-white">Nilai per asesmen</h6>
                    </div>
                </div>
            </div>
            <div class="p-5 sm:p-6">
                <?php if (empty($grades)): ?>
                    <div class="text-center py-12">
                        <i class="ri-account-group-line text-4xl text-slate-300 dark:text-slate-600 mb-4"></i>
                        <p class="text-sm text-slate-400 dark:text-slate-500">Belum ada nilai yang tersedia.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($grades as $g): ?>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors border border-slate-100 dark:border-slate-700/60">
                                <div class="w-20 h-20 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 flex items-center justify-center shrink-0">
                                    <i class="ri-file-text-line text-xl text-slate-500 dark:text-slate-300"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h6 class="text-sm font-bold text-slate-800 dark:text-white truncate"><?= htmlspecialchars($g['title'] ?? 'Judul asesmen') ?></h6>
                                    <p class="text-xs text-slate-400"><?= htmlspecialchars($g['classroom'] ?? 'Kelas') ?> · <?= htmlspecialchars($g['subject'] ?? 'Mapel') ?> · <?= htmlspecialchars($g['date'] ?? 'waktu') ?></p>
                                    <div class="flex items-center gap-2 mt-2">
                                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Nilai:</span>
                                        <span class="text-sm font-extrabold text-slate-800 dark:text-white"><?= htmlspecialchars($g['score'] ?? '—') ?></span>
                                    </div>
                                </div>
                                <div class="shrink-0 text-center">
                                    <a href="<?= base_url('/siswa/nilai') ?>" class="text-xs font-semibold text-blue-600 dark:text-sky-400 hover:underline">Detail →</a>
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
