<?php

/** @var array $data */
$lessonPlans = $lessonPlans ?? [];
$academicYears = $academicYears ?? [];
$selectedAyId = (int) ($selectedAyId ?? 0);
$isActiveSemester = (bool) ($isActiveSemester ?? true);
$search = (string) ($search ?? '');
$pagination = $pagination ?? null;

$flashError = get_flash('error');
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Akses Perencanaan (RPP)</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Dokumen RPP untuk mata pelajaran yang Anda ampu
                </p>
            </div>
        </div>

        <?php if ($flashError): ?>
            <div class="flex items-center gap-3 p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-sm">
                <i class="ri-error-warning-line text-lg"></i>
                <span><?= e($flashError) ?></span>
            </div>
        <?php endif; ?>

        <!-- Filter -->
        <form method="GET" action="<?= e(base_url('/guru/akses-perencanaan')) ?>"
              class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-4 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari mata pelajaran..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
            </div>
            <select name="ay" class="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                <?php foreach ($academicYears as $ay): ?>
                    <option value="<?= (int) $ay['id'] ?>" <?= (int) $ay['id'] === $selectedAyId ? 'selected' : '' ?>>
                        <?= e($ay['year_name']) ?> · <?= e($ay['semester']) ?><?= !empty($ay['is_active']) ? ' (Aktif)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">Cari</button>
                <?php if ($search !== '' || !$isActiveSemester): ?>
                    <a href="<?= e(base_url('/guru/akses-perencanaan')) ?>" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 text-sm font-semibold">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Daftar RPP -->
        <?php if (empty($lessonPlans)): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-10 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-700 text-slate-400 flex items-center justify-center">
                    <i class="ri-file-list-3-line text-2xl"></i>
                </div>
                <p class="font-bold text-slate-700 dark:text-slate-200">Belum ada dokumen RPP tersedia</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Admin sekolah belum mengunggah dokumen RPP untuk mata pelajaran yang Anda ampu pada semester ini.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                <?php foreach ($lessonPlans as $lp): ?>
                    <?php $ext = strtoupper((string) pathinfo((string) ($lp['file_path'] ?? ''), PATHINFO_EXTENSION)); ?>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs p-5 flex flex-col justify-between gap-4 hover:shadow-md transition-shadow">
                        <div class="flex items-start gap-3.5">
                            <div class="w-12 h-12 rounded-xl bg-emerald-100 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 font-bold text-xs">
                                <?= e($ext !== '' ? $ext : 'RPP') ?>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                    <?= e($lp['year_name']) ?> · <?= e($lp['semester']) ?>
                                </span>
                                <h2 class="text-base font-bold text-slate-800 dark:text-white truncate">
                                    RPP <?= e($lp['subject_name']) ?>
                                </h2>
                                <p class="text-xs text-slate-400 mt-1">
                                    Diunggah oleh <?= e($lp['uploader_name']) ?> · <?= e(date('d M Y', strtotime((string) $lp['created_at']))) ?>
                                </p>
                            </div>
                        </div>
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-700/70 flex justify-end">
                            <a href="<?= e(base_url('/guru/akses-perencanaan/' . (int) $lp['id'] . '/download')) ?>"
                               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors">
                                <i class="ri-download-2-line text-sm"></i> Unduh Dokumen RPP
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php include dirname(__DIR__) . '/layouts/pagination.php'; ?>
        <?php endif; ?>
    </div>
</main>
