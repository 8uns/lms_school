<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Guru');
$page = htmlspecialchars($page ?? 'Akses Perencanaan');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Akses Perencanaan</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Rencana pembelajaran & administrasi kelas · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= base_url('/guru/dashboard') ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kecilkan</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden transition-all hover:shadow-md hover:-translate-y-0.5">
                <div class="h-28 bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center text-white">
                    <i class="ri-file-list-3-line text-2xl"></i>
                </div>
                <div class="p-4 space-y-2">
                    <h6 class="text-sm font-bold text-slate-800 dark:text-white truncate">Rencana Pelajaran - Matematika VII A</h6>
                    <p class="text-xs text-slate-400"><?= htmlspecialchars($a['classroom'] ?? 'Kelas VII A') ?> · <?= htmlspecialchars($a['subject'] ?? 'Matematika') ?></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">RPP pertemuan 1-3 ...</p>
                    <div class="flex gap-2">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">RPP</span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-400">Terbaru</span>
                    </div>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden transition-all hover:shadow-md hover:-translate-y-0.5">
                <div class="h-28 bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center text-white">
                    <i class="ri-list-text-line text-2xl"></i>
                </div>
                <div class="p-4 space-y-2">
                    <h6 class="text-sm font-bold text-slate-800 dark:text-white truncate">Daftar Rombel</h6>
                    <p class="text-xs text-slate-400">VII A · VII B · VII C</p>
                    <span class="inline-block mt-2 px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400">Manage</span>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden transition-all hover:shadow-md hover:-translate-y-0.5">
                <div class="h-28 bg-gradient-to-br from-purple-500 to-violet-600 flex items-center justify-center text-white">
                    <i class="ri-calendar-line text-2xl"></i>
                </div>
                <div class="p-4 space-y-2">
                    <h6 class="text-sm font-bold text-slate-800 dark:text-white truncate">Kalender Pelajaran</h6>
                    <p class="text-xs text-slate-400">Pertemuan 12 · Ulangan Harian</p>
                    <span class="inline-block mt-2 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400">Jadwal</span>
                </div>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
