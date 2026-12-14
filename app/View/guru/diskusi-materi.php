<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Guru');
$page = htmlspecialchars($page ?? 'Diskusi Materi');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Diskusi Materi</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Galeri komentar & tanya jawab siswa · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= base_url('/guru/dashboard') ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kembali</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5">
            <?php for ($i = 0; $i < 3; $i++): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden transition-all hover:shadow-md">
                    <div class="h-24 bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white">
                        <i class="ri-discuss-line text-2xl"></i>
                    </div>
                    <div class="p-4 space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-gradient-to-r from-blue-500 to-indigo-500 text-white text-[10px] font-bold flex items-center justify-center"><?= e(mb_strtoupper(mb_substr((string) ($a['full_name'] ?? 'G'), 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300"><?= htmlspecialchars($a['full_name'] ?? 'Guru') ?></span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2"><?= htmlspecialchars($a['comment'] ?? 'Komentar diskusi...') ?></p>
                        <p class="text-[10px] text-slate-400"><?= htmlspecialchars($a['material'] ?? 'Materi') ?> · <?= htmlspecialchars($a['date'] ?? 'kapan saja') ?></p>
                    </div>
                </div>
            <?php endfor; ?>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs p-5 sm:p-6">
            <h6 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Tambahkan komentar ke materi ini</h6>
            <form action="<?= e(base_url('/guru/diskusi-materi')) ?>" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div class="relative">
                    <i class="ri-text-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                    <textarea name="comment" rows="3" class="w-full pl-12 pr-4 py-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20 resize-none" placeholder="Tulis pertanyaan atau komentar..."></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                        <i class="ri-send-plane-line mr-2"></i>Kirim
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
<!-- main end -->
