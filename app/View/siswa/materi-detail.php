<?php

/** @var array $data */
$material = $material ?? [];
$discussions = $discussions ?? [];
$pagination = $pagination ?? null;
$currentUserId = (int) ($currentUserId ?? 0);
$hasFile = !empty($material['file_path']);
$ext = $hasFile ? strtoupper((string) pathinfo((string) $material['file_path'], PATHINFO_EXTENSION)) : '';

$flashSuccess = get_flash('success');
$flashError = get_flash('error');
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{ deleteCommentId: 0 }">
    <div class="p-4 sm:p-6 lg:p-8 max-w-4xl space-y-6">

        <!-- Header -->
        <div class="flex items-start gap-3">
            <a href="<?= e(base_url('/siswa/materi')) ?>"
               class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 shrink-0">
                <i class="ri-arrow-left-line text-lg"></i>
            </a>
            <div>
                <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                    <?= e($material['subject_name'] ?? '') ?> · <?= e($material['class_name'] ?? '') ?>
                </p>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white"><?= e($material['title'] ?? '') ?></h1>
                <p class="text-xs text-slate-400 mt-1">
                    Oleh <strong class="text-slate-600 dark:text-slate-300"><?= e($material['teacher_name'] ?? 'Guru') ?></strong>
                    · <?= e(date('d M Y, H:i', strtotime((string) ($material['created_at'] ?? 'now')))) ?> WIT
                </p>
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

        <!-- Konten Materi -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-6 shadow-xs space-y-5">
            <?php if (trim((string) ($material['content'] ?? '')) !== ''): ?>
                <div class="text-sm sm:text-base leading-relaxed text-slate-700 dark:text-slate-200 whitespace-pre-line"><?= e($material['content']) ?></div>
            <?php else: ?>
                <p class="text-sm italic text-slate-400">Silakan unduh file lampiran di bawah untuk mempelajari materi ini.</p>
            <?php endif; ?>

            <?php if ($hasFile): ?>
                <div class="pt-4 border-t border-slate-100 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl bg-blue-100 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-xs">
                            <?= e($ext) ?>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800 dark:text-white">File Lampiran Materi</p>
                            <p class="text-xs text-slate-400">Format <?= e($ext) ?> · Klik tombol untuk mengunduh</p>
                        </div>
                    </div>
                    <a href="<?= e(base_url('/siswa/materi/' . (int) $material['id'] . '/download')) ?>"
                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold transition-colors">
                        <i class="ri-download-2-line text-base"></i> Unduh Materi
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Diskusi Materi -->
        <div id="diskusi" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-6 shadow-xs space-y-5">
            <h2 class="text-base font-bold text-slate-800 dark:text-white flex items-center gap-2">
                <i class="ri-chat-3-line text-indigo-500"></i>
                Diskusi & Tanya Jawab (<?= (int) ($pagination['total'] ?? count($discussions)) ?>)
            </h2>

            <form method="POST" action="<?= e(base_url('/siswa/materi/' . (int) $material['id'] . '/comment')) ?>" class="space-y-3">
                <?= csrf_field() ?>
                <textarea name="comment" rows="3" required maxlength="2000"
                          placeholder="Tulis pertanyaan atau catatan diskusi tentang materi ini..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30"></textarea>
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">
                        <i class="ri-send-plane-line"></i> Kirim Komentar
                    </button>
                </div>
            </form>

            <?php if (empty($discussions)): ?>
                <p class="text-sm text-slate-400 text-center py-6">Belum ada diskusi. Jadilah yang pertama bertanya!</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($discussions as $d): ?>
                        <?php
                        $isTeacher = ($d['role'] ?? '') === 'Guru';
                        $isOwn = (int) ($d['user_id'] ?? 0) === $currentUserId;
                        ?>
                        <div class="p-4 rounded-xl border <?= $isTeacher
                            ? 'bg-blue-50/60 dark:bg-blue-950/20 border-blue-100 dark:border-blue-900/50'
                            : 'bg-slate-50 dark:bg-slate-900/40 border-slate-100 dark:border-slate-700/70' ?>">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-full <?= $isTeacher ? 'bg-blue-600' : 'bg-indigo-500' ?> text-white text-xs font-bold flex items-center justify-center">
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
                                        <p class="text-[11px] text-slate-400"><?= e(date('d M Y, H:i', strtotime((string) $d['created_at']))) ?> WIT</p>
                                    </div>
                                </div>
                                <?php if ($isOwn): ?>
                                    <button type="button" @click="deleteCommentId = <?= (int) $d['id'] ?>" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer" title="Hapus komentar Anda">
                                        <i class="ri-delete-bin-line text-sm"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <p class="mt-2.5 text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line"><?= e($d['comment']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php include dirname(__DIR__) . '/layouts/pagination.php'; ?>
            <?php endif; ?>
        </div>
    </div>

    <div x-show="deleteCommentId > 0" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="deleteCommentId = 0" class="w-full max-w-sm bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl p-6 space-y-4">
            <h3 class="text-base font-bold text-slate-800 dark:text-white">Hapus Komentar Anda?</h3>
            <p class="text-sm text-slate-600 dark:text-slate-300">Komentar yang dihapus tidak dapat dikembalikan.</p>
            <form method="POST" :action="`<?= e(base_url('/siswa/diskusi/delete/')) ?>${deleteCommentId}`" class="flex justify-end gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="material_id" value="<?= (int) $material['id'] ?>">
                <button type="button" @click="deleteCommentId = 0" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">Ya, Hapus</button>
            </form>
        </div>
    </div>
</main>
