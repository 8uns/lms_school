<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Siswa');
$page = htmlspecialchars($page ?? 'Materi Pembelajaran');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Materi Pembelajaran</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Bahan ajar per mapel & kelas · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= base_url('/siswa/assessment') ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kecilkan</span>
            </a>
        </div>

        <?php if (empty($materials)): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs p-10 text-center">
                <p class="text-slate-400 dark:text-slate-500">Belum ada materi untuk kelas Anda.</p>
                <p class="text-xs text-slate-300 dark:text-slate-600 mt-1">Hubungi guru mata pelajaran Anda.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                <?php foreach ($materials as $m): ?>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden transition-all hover:shadow-md hover:-translate-y-0.5">
                        <div class="h-24 bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white">
                            <i class="ri-book-open-line text-2xl"></i>
                        </div>
                        <div class="p-4 space-y-2">
                            <h6 class="text-sm font-bold text-slate-800 dark:text-white truncate"><?= htmlspecialchars($m['title'] ?? 'Judul materi') ?></h6>
                            <p class="text-xs text-slate-400 truncate"><?= htmlspecialchars($m['classroom'] ?? 'Kelas') ?> · <?= htmlspecialchars($m['subject'] ?? 'Mapel') ?></p>
                            <p class="text-xs text-slate-400 line-clamp-2"><?= htmlspecialchars($m['preview'] ?? 'Ringkasan singkat materi.') ?></p>
                            <span class="inline-block mt-2 px-2.5 py-1 rounded-full text-[10px] font-bold <?= $m['status'] === 'Publish' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400' ?>">
                                <?= htmlspecialchars($m['status'] ?? 'Draft') ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<!-- main end -->
