<?php

/** @var array $data */
$discussions = $discussions ?? [];
$pagination = $pagination ?? null;
$currentUserId = (int) ($currentUserId ?? 0);

$flashSuccess = get_flash('success');
$flashError = get_flash('error');
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{ deleteCommentId: 0 }">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Diskusi Kelas</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Aktivitas tanya jawab terbaru pada seluruh materi pembelajaran kelas Anda
                </p>
            </div>
            <a href="<?= e(base_url('/siswa/materi')) ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold">
                <i class="ri-book-open-line"></i> Buka Daftar Materi
            </a>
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

        <?php if (empty($discussions)): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-10 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-700 text-slate-400 flex items-center justify-center">
                    <i class="ri-discuss-line text-2xl"></i>
                </div>
                <p class="font-bold text-slate-700 dark:text-slate-200">Belum ada diskusi di kelas Anda</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Buka salah satu materi pembelajaran untuk mulai berdiskusi dengan guru dan teman sekelas.</p>
            </div>
        <?php else: ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs space-y-3">
                <?php foreach ($discussions as $d): ?>
                    <?php
                    $isTeacher = ($d['role'] ?? '') === 'Guru';
                    $isOwn = (int) ($d['user_id'] ?? 0) === $currentUserId;
                    ?>
                    <div class="p-4 rounded-xl border border-slate-100 dark:border-slate-700/70 bg-slate-50/70 dark:bg-slate-900/40 space-y-2">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-full <?= $isTeacher ? 'bg-blue-600' : 'bg-indigo-500' ?> text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    <?= e(mb_strtoupper(mb_substr((string) ($d['full_name'] ?? 'U'), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                </span>
                                <div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-white">
                                        <?= e($d['full_name']) ?>
                                        <?php if ($isTeacher): ?>
                                            <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300">Guru</span>
                                        <?php elseif ($isOwn): ?>
                                            <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300">Anda</span>
                                        <?php endif; ?>
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        <?= e($d['subject_name']) ?> · <?= e(date('d M Y, H:i', strtotime((string) $d['created_at']))) ?> WIT
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="<?= e(base_url('/siswa/materi/' . (int) $d['material_id'] . '#diskusi')) ?>"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white">
                                    <i class="ri-chat-forward-line"></i> Buka Materi
                                </a>
                                <?php if ($isOwn): ?>
                                    <button type="button" @click="deleteCommentId = <?= (int) $d['id'] ?>" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer" title="Hapus">
                                        <i class="ri-delete-bin-line text-base"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                            Materi: <?= e($d['material_title']) ?>
                        </p>
                        <p class="text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line"><?= e($d['comment']) ?></p>
                    </div>
                <?php endforeach; ?>

                <?php include dirname(__DIR__) . '/layouts/pagination.php'; ?>
            </div>
        <?php endif; ?>
    </div>

    <div x-show="deleteCommentId > 0" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="deleteCommentId = 0" class="w-full max-w-sm bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl p-6 space-y-4">
            <h3 class="text-base font-bold text-slate-800 dark:text-white">Hapus Komentar Anda?</h3>
            <p class="text-sm text-slate-600 dark:text-slate-300">Komentar yang dihapus tidak dapat dikembalikan.</p>
            <form method="POST" :action="`<?= e(base_url('/siswa/diskusi/delete/')) ?>${deleteCommentId}`" class="flex justify-end gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="from_feed" value="1">
                <button type="button" @click="deleteCommentId = 0" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">Ya, Hapus</button>
            </form>
        </div>
    </div>
</main>
