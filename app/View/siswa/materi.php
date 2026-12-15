<?php

/** @var array $data */
$materials = $materials ?? [];
$subjects = $subjects ?? [];
$classroom = $classroom ?? null;
$search = (string) ($search ?? '');
$subjectId = (int) ($subjectId ?? 0);
$totalAllMaterials = (int) ($totalAllMaterials ?? 0);
$viewedCount = (int) ($viewedCount ?? 0);
$pagination = $pagination ?? null;
$ay = is_array($activeYear ?? null) ? $activeYear : null;

$flashSuccess = get_flash('success');
$flashError = get_flash('error');
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Materi Pembelajaran</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Kelas <?= e($classroom['class_name'] ?? 'Belum tergabung kelas') ?> · <?= e(($ay['year_name'] ?? '—') . ' (' . ($ay['semester'] ?? '—') . ')') ?>
                </p>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <div class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-semibold text-slate-700 dark:text-slate-200">
                    <i class="ri-book-read-line text-blue-500 mr-1"></i>
                    Dibaca: <strong><?= $viewedCount ?></strong> / <?= $totalAllMaterials ?>
                </div>
            </div>
        </div>

        <?php if ($flashSuccess): ?>
            <div class="flex items-center gap-3 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm">
                <i class="ri-checkbox-circle-line text-lg"></i>
                <span><?= e($flashSuccess) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flex items-center gap-3 p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-sm">
                <i class="ri-error-warning-line text-lg"></i>
                <span><?= e($flashError) ?></span>
            </div>
        <?php endif; ?>

        <!-- Filter -->
        <form method="GET" action="<?= e(base_url('/siswa/materi')) ?>"
              class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-4 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari judul materi, mata pelajaran, atau guru..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
            </div>
            <select name="subject_id" class="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                <option value="">Semua Mata Pelajaran</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === $subjectId ? 'selected' : '' ?>>
                        <?= e($s['subject_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">Cari</button>
                <?php if ($search !== '' || $subjectId > 0): ?>
                    <a href="<?= e(base_url('/siswa/materi')) ?>" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 text-sm font-semibold">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Daftar Materi -->
        <?php if (empty($materials)): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-10 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-700 text-slate-400 flex items-center justify-center">
                    <i class="ri-book-open-line text-2xl"></i>
                </div>
                <p class="font-bold text-slate-700 dark:text-slate-200">Belum ada materi pembelajaran</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Materi yang dipublikasikan guru untuk kelas Anda akan tampil di halaman ini.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                <?php foreach ($materials as $m): ?>
                    <?php
                    $viewed = !empty($m['has_viewed']);
                    $hasFile = !empty($m['file_path']);
                    $ext = $hasFile ? strtoupper((string) pathinfo((string) $m['file_path'], PATHINFO_EXTENSION)) : '';
                    ?>
                    <a href="<?= e(base_url('/siswa/materi/' . (int) $m['id'])) ?>"
                       class="group bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col justify-between overflow-hidden">
                        <div class="p-5 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= $viewed
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
                                        : 'bg-blue-100 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300' ?>">
                                        <?= $viewed ? 'Sudah Dibaca' : 'Baru' ?>
                                    </span>
                                    <?php if ($hasFile): ?>
                                        <span class="px-2 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                            <i class="ri-attachment-2"></i> <?= e($ext) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-[11px] text-slate-400 shrink-0">
                                    <?= e(date('d M Y', strtotime((string) $m['created_at']))) ?>
                                </span>
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400"><?= e($m['subject_name']) ?></p>
                                <h2 class="mt-0.5 text-base font-bold text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 line-clamp-2">
                                    <?= e($m['title']) ?>
                                </h2>
                                <p class="text-[11px] text-slate-400 mt-1">Guru: <?= e($m['teacher_name']) ?></p>
                            </div>

                            <?php if (trim((string) ($m['content'] ?? '')) !== ''): ?>
                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-3"><?= e($m['content']) ?></p>
                            <?php else: ?>
                                <p class="text-xs italic text-slate-400">Klik untuk mengunduh file lampiran materi.</p>
                            <?php endif; ?>
                        </div>

                        <div class="px-5 py-3 bg-slate-50/80 dark:bg-slate-900/40 border-t border-slate-100 dark:border-slate-700/70 flex items-center justify-between text-xs">
                            <span class="text-slate-500 dark:text-slate-400">
                                <i class="ri-chat-3-line text-indigo-500 mr-1"></i>
                                <?= (int) ($m['discussion_count'] ?? 0) ?> diskusi
                            </span>
                            <span class="font-semibold text-blue-600 dark:text-blue-400 inline-flex items-center gap-1">
                                Buka Materi <i class="ri-arrow-right-line"></i>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php include dirname(__DIR__) . '/layouts/pagination.php'; ?>
        <?php endif; ?>
    </div>
</main>
