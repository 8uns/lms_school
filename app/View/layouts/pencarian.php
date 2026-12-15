<?php

/** @var array $data */
$query = (string) ($query ?? '');
$matchedMenus = $matchedMenus ?? [];
$groups = $groups ?? [];
$totalHits = count($matchedMenus);
foreach ($groups as $g) {
    $totalHits += count($g['items'] ?? []);
}
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 max-w-5xl space-y-6">

        <!-- Kotak Pencarian -->
        <form method="GET" action="<?= e(base_url('/cari')) ?>"
              class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                <input type="text" name="q" value="<?= e($query) ?>" autofocus
                       placeholder="Cari menu, siswa, guru, materi, asesmen, atau bank soal..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer shrink-0">
                Cari
            </button>
        </form>

        <?php if ($query === ''): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-10 text-center space-y-2">
                <i class="ri-search-2-line text-4xl text-slate-300 dark:text-slate-600"></i>
                <p class="font-bold text-slate-700 dark:text-slate-200">Masukkan kata kunci pencarian</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Minimal 2 karakter untuk mencari data sesuai hak akses peran Anda.</p>
            </div>
        <?php elseif ($totalHits === 0): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-10 text-center space-y-2">
                <i class="ri-file-search-line text-4xl text-slate-300 dark:text-slate-600"></i>
                <p class="font-bold text-slate-700 dark:text-slate-200">Tidak ditemukan hasil untuk "<?= e($query) ?>"</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Coba kata kunci yang lebih singkat atau periksa ejaan Anda.</p>
            </div>
        <?php else: ?>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Menampilkan <strong><?= $totalHits ?></strong> hasil untuk <strong class="text-slate-800 dark:text-white">"<?= e($query) ?>"</strong>
            </p>

            <?php if (!empty($matchedMenus)): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
                        <i class="ri-compass-3-line text-blue-500"></i> Pintasan Menu
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($matchedMenus as $m): ?>
                            <a href="<?= e(base_url($m['url'])) ?>"
                               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/50 text-xs font-bold transition-colors">
                                <i class="<?= e($m['icon']) ?>"></i>
                                <span><?= e($m['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php foreach ($groups as $g): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
                        <i class="<?= e($g['icon'] ?? 'ri-folder-line') ?> text-indigo-500"></i>
                        <span><?= e($g['group'] ?? '') ?></span>
                        <span class="text-xs font-normal text-slate-400">(<?= count($g['items'] ?? []) ?>)</span>
                    </h2>
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        <?php foreach (($g['items'] ?? []) as $item): ?>
                            <a href="<?= e(base_url((string) $item['url'])) ?>"
                               class="py-3 flex items-center justify-between gap-3 hover:bg-slate-50 dark:hover:bg-slate-700/30 px-2 rounded-xl transition-colors">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white truncate"><?= e($item['title']) ?></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate"><?= e($item['subtitle']) ?></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 shrink-0">
                                    <?= e($item['badge']) ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
