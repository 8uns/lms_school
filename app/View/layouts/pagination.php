<?php

/** @var array $pagination */
if (!isset($pagination) || !is_array($pagination)) {
    return;
}

$page = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$total = (int) ($pagination['total'] ?? 0);
$from = (int) ($pagination['from'] ?? 0);
$to = (int) ($pagination['to'] ?? 0);

if ($total <= 0) {
    return;
}

$makeUrl = static fn (int $p): string => \App\Services\PaginationHelper::pageUrl($pagination, $p);

// Bangun daftar nomor halaman kompak (1 ... p-1 p p+1 ... last)
$pagesToShow = [];
for ($p = 1; $p <= $totalPages; $p++) {
    if ($p === 1 || $p === $totalPages || abs($p - $page) <= 1) {
        $pagesToShow[] = $p;
    }
}
?>

<div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-700/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
    <p class="text-slate-500 dark:text-slate-400">
        Menampilkan <strong class="text-slate-700 dark:text-slate-200"><?= $from ?>–<?= $to ?></strong>
        dari <strong class="text-slate-700 dark:text-slate-200"><?= $total ?></strong> data
        <span class="text-slate-400 dark:text-slate-500">(Halaman <?= $page ?> / <?= $totalPages ?>)</span>
    </p>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Navigasi halaman" class="flex items-center flex-wrap gap-1.5">
            <?php if ($page > 1): ?>
                <a href="<?= e($makeUrl($page - 1)) ?>"
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                    <i class="ri-arrow-left-s-line"></i>
                    <span>Sebelumnya</span>
                </a>
            <?php else: ?>
                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl font-semibold bg-slate-100 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/50 text-slate-400 dark:text-slate-600 cursor-not-allowed">
                    <i class="ri-arrow-left-s-line"></i>
                    <span>Sebelumnya</span>
                </span>
            <?php endif; ?>

            <?php
            $prevPage = 0;
            foreach ($pagesToShow as $p):
                if ($prevPage > 0 && $p - $prevPage > 1):
            ?>
                <span class="px-2 py-1 text-slate-400">…</span>
            <?php endif; ?>
                <?php if ($p === $page): ?>
                    <span aria-current="page"
                          class="px-3 py-1.5 rounded-xl font-bold bg-blue-600 text-white shadow-xs">
                        <?= $p ?>
                    </span>
                <?php else: ?>
                    <a href="<?= e($makeUrl($p)) ?>"
                       class="px-3 py-1.5 rounded-xl font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                        <?= $p ?>
                    </a>
                <?php endif; ?>
            <?php
                $prevPage = $p;
            endforeach;
            ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= e($makeUrl($page + 1)) ?>"
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                    <span>Berikutnya</span>
                    <i class="ri-arrow-right-s-line"></i>
                </a>
            <?php else: ?>
                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl font-semibold bg-slate-100 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/50 text-slate-400 dark:text-slate-600 cursor-not-allowed">
                    <span>Berikutnya</span>
                    <i class="ri-arrow-right-s-line"></i>
                </span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
