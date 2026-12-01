<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Siswa');
$page = htmlspecialchars($page ?? 'Diskusi Saya');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Diskusi Saya</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Obrolan per materi belajar · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= base_url('/siswa/assessment') ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kecilkan</span>
            </a>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:gap-5">
            <?php if (empty($discussions)): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs p-10 text-center">
                    <p class="text-slate-400 dark:text-slate-500">Belum ada diskusi untuk materi yang Anda baca.</p>
                    <span class="inline-block mt-3 text-sm text-slate-500 dark:text-slate-400">Klik materi → tuliskan pertanyaan di kolom komentar.</span>
                </div>
            <?php else: ?>
                <?php foreach ($discussions as $d): ?>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs p-5 transition-all hover:shadow-md">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <i class="ri-comment-line text-xl"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-bold text-slate-800 dark:text-white"><?= htmlspecialchars($d['full_name'] ?? 'Siswa') ?></span>
                                    <span class="text-[10px] text-slate-400"><?= htmlspecialchars($d['material'] ?? 'Materi') ?></span>
                                    <span class="text-[10px] text-slate-400"><?= htmlspecialchars($d['date'] ?? 'waktu') ?></span>
                                </div>
                                <p class="text-sm text-slate-700 dark:text-slate-300 mt-1 line-clamp-3"><?= htmlspecialchars($d['comment'] ?? 'Komentar diskusi.') ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>
<!-- main end -->
