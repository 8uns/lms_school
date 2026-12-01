<?php

/** @var array $data */
$fullName = htmlspecialchars($full_name ?? 'Guru');
$page = htmlspecialchars($page ?? 'Koreksi Manual');
$subpage = htmlspecialchars($subpage ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Koreksi Manual</h1>
                <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">
                    Asesmen Esai, Portofolio & Proyek · <?= htmlspecialchars($data['activeYear']['year_name'] ?? '—') ?>
                </p>
            </div>
            <a href="<?= base_url('/guru/dashboard') ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kecilkan</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 sm:gap-5">
            <div class="lg:col-span-3 bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden">
                <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <i class="ri-edit-line text-lg"></i>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Proses</p>
                            <h6 class="text-sm font-bold text-slate-800 dark:text-white">Asesmen Esai - Matematika VII A</h6>
                        </div>
                    </div>
                </div>
                <div class="p-5 sm:p-6 space-y-5">
                    <?php for ($i = 0; $i < 2; $i++): ?>
                        <div class="border border-slate-100 dark:border-slate-700/60 rounded-xl p-4 hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-700 flex items-center justify-center shrink-0">
                                    <i class="ri-check-line text-sm text-slate-500 dark:text-slate-300"></i>
                                </div>
                                <div>
                                    <p class="text-xs text-slate-400">No. 1</p>
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white line-clamp-2">Jelaskan pengertian segitiga siku-siku!</p>
                                </div>
                            </div>
                            <div class="mt-3 flex items-center gap-3">
                                <div class="flex-1 bg-slate-50 dark:bg-slate-700/50 rounded-xl p-3 text-xs text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-600">
                                    <span class="font-bold text-slate-500 dark:text-slate-400">Siswa:</span>
                                    <?= htmlspecialchars($a['answer'] ?? 'Jawaban siswa...') ?>
                                </div>
                                <div class="w-24">
                                    <label class="text-xs text-slate-500 dark:text-slate-400 mb-1 block">Nilai</label>
                                    <input type="number" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                </div>
                                <div class="w-40">
                                    <label class="text-xs text-slate-500 dark:text-slate-400 mb-1 block">Feedback</label>
                                    <input type="text" class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                </div>
                                <button class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 transition-all shadow-sm">Simpan</button>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs p-5 sm:p-6">
                <h6 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Ringkasan</h6>
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                        <div>
                            <p class="text-xs text-slate-400">Belum Dinilai</p>
                            <p class="text-sm font-semibold text-slate-800 dark:text-white">3 siswa</p>
                        </div>
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-400">0/3</span>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                        <div>
                            <p class="text-xs text-slate-400">Sedang Dinilai</p>
                            <p class="text-sm font-semibold text-slate-800 dark:text-white">5 siswa</p>
                        </div>
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400">5/5</span>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                        <div>
                            <p class="text-xs text-slate-400">Sudah Dinilai</p>
                            <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-400">12 siswa</p>
                        </div>
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">12/12</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
