<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Guru');
$page = htmlspecialchars($page ?? 'Monitoring Ujian');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Monitoring Ujian</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Jumlah siswa yang aktif mengerjakan · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= base_url('/guru/dashboard') ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kecilkan</span>
            </a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-5">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sedang Mengerjakan</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white mt-2">0</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Selesai</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-2">0</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sudah Dinilai</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-purple-600 dark:text-purple-400 mt-2">0</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs transition-colors">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Siswa</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white mt-2">0</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                        <i class="ri-live-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Seluruh Kelas</p>
                        <h6 class="text-sm font-bold text-slate-800 dark:text-white">Pemantauan waktu ujian</h6>
                    </div>
                </div>
            </div>
            <div class="p-5 sm:p-6">
                <div class="space-y-3">
                    <?php for ($i = 0; $i < 3; $i++): ?>
                        <div class="flex items-center gap-4 p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors border border-slate-100 dark:border-slate-700/60">
                            <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 flex items-center justify-center shrink-0">
                                <i class="ri-user-line text-base text-slate-500 dark:text-slate-300"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-slate-800 dark:text-white truncate"><?= htmlspecialchars($a['title'] ?? 'Asesmen') ?> · <?= htmlspecialchars($a['nisn'] ?? 'Nama siswa') ?></p>
                                <p class="text-xs text-slate-400"><?= htmlspecialchars($a['classroom'] ?? 'Kelas') ?> · <?= htmlspecialchars($a['status'] ?? '—') ?></p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-sm font-bold text-emerald-600 dark:text-emerald-400"><?= htmlspecialchars($a['time_left'] ?? '12:34') ?></p>
                                <p class="text-[10px] text-slate-400">Waktu tersisa</p>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
