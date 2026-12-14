<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Guru');
$page = htmlspecialchars($page ?? 'Daftar Asesmen');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Daftar Asesmen</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Jadwal & status ujian untuk kelas yang Anda ampu · <?= e($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= e(base_url('/guru/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kembali</span>
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:gap-5">
            <?php if (empty($assessments)): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs p-10 text-center">
                    <p class="text-slate-400 dark:text-slate-500">Belum ada asesmen yang diampu.</p>
                    <p class="text-xs text-slate-300 dark:text-slate-600 mt-1">Buat asesmen dari menu Bank Soal.</p>
                </div>
            <?php else: ?>
                <?php foreach ($assessments as $a): ?>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-all hover:shadow-md hover:-translate-y-0.5">
                        <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                            <div class="flex items-start gap-4">
                                <div class="w-14 h-14 rounded-2xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                    <i class="ri-flag-line text-2xl"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h6 class="text-base font-bold text-slate-800 dark:text-white truncate"><?= htmlspecialchars($a['title'] ?? 'Judul asesmen') ?></h6>
                                    <p class="text-xs text-slate-400"><?= htmlspecialchars($a['classroom'] ?? 'Kelas') ?> · <?= htmlspecialchars($a['subject'] ?? 'Mapel') ?> · <?= htmlspecialchars($a['type'] ?? 'Asesmen') ?></p>
                                </div>
                                <span class="px-3 py-1.5 rounded-full text-xs font-bold <?= $a['status'] === 'Publish' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400' ?>">
                                    <?= htmlspecialchars($a['status'] ?? '—') ?>
                                </span>
                            </div>
                        </div>
                        <div class="p-5 sm:p-6">
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <p class="text-[11px] text-slate-400">Mulai</p>
                                    <p class="font-semibold text-slate-700 dark:text-slate-300"><?= htmlspecialchars($a['start'] ?? '—') ?></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-slate-400">Selesai</p>
                                    <p class="font-semibold text-slate-700 dark:text-slate-300"><?= htmlspecialchars($a['end'] ?? '—') ?></p>
                                </div>
                            </div>
                            <div class="mt-4 flex gap-3">
                                <a href="<?= base_url('/guru/daftar-asesmen/view/' . $a['id']) ?>" class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                                    <i class="ri-eye-line mr-2"></i>Lihat
                                </a>
                                <a href="<?= e(base_url('/guru/daftar-asesmen/soal/' . (int) $a['id'])) ?>" class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-700 dark:text-white bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition-all">
                                    <i class="ri-code-line mr-2"></i>Soal
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>
<!-- main end -->
