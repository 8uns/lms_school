<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Siswa');
$page = htmlspecialchars($page ?? 'Daftar Ujian Aktif');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Daftar Ujian Aktif</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Asesmen yang tersedia untuk kelas Anda · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= e(base_url('/siswa/dashboard')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kembali</span>
            </a>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <i class="ri-search-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Filter</p>
                        <h6 class="text-sm font-bold text-slate-800 dark:text-white">Asesmen lainnya</h6>
                    </div>
                </div>
            </div>
            <div class="p-5 sm:p-6">
                <?php if (empty($assessments)): ?>
                    <div class="text-center py-12">
                        <i class="ri-inbox-line text-4xl text-slate-300 dark:text-slate-600 mb-4"></i>
                        <p class="text-sm text-slate-400 dark:text-slate-500">Tidak ada asesmen aktif.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach ($assessments as $a): ?>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors border border-slate-100 dark:border-slate-700/60">
                                <div class="flex items-center gap-3 shrink-0">
                                    <div class="w-14 h-14 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 flex items-center justify-center">
                                        <i class="ri-flag-line text-xl text-slate-500 dark:text-slate-300"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                        <h6 class="text-sm font-bold text-slate-800 dark:text-white truncate"><?= htmlspecialchars($a['title'] ?? 'Judul') ?></h6>
                                        <span class="text-xs font-bold <?= $a['status'] === 'Publish' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' ?>">
                                            <?= htmlspecialchars($a['status'] ?? '—') ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-400"><?= htmlspecialchars($a['classroom'] ?? 'Kelas') ?> · <?= htmlspecialchars($a['subject'] ?? 'Mapel') ?> · <?= htmlspecialchars($a['time'] ?? 'waktu') ?></p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <?php if (!empty($a['started_at']) && ($a['submission_status'] ?? '') === 'Sedang Mengerjakan'): ?>
                                        <a href="<?= e(base_url('/siswa/assessment/' . (int) $a['id'])) ?>" class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                                            Lanjutkan Ujian
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= e(base_url('/siswa/assessment/' . (int) $a['id'])) ?>" class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                                            Mulai Ujian
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= e(base_url('/siswa/riwayat')) ?>" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-600 hover:bg-slate-100 dark:hover:bg-slate-700 transition-all">
                                        <i class="ri-arrow-right-circle-line text-base"></i>
                                    </a>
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
