<?php

/** @var array $data */
$material = $material ?? [];
$viewers = $viewers ?? [];
$discussions = $discussions ?? [];
$pagination = $pagination ?? null;
$isPub = ($material['status'] ?? '') === 'Publish';
$hasFile = !empty($material['file_path']);
$ext = $hasFile ? strtoupper((string) pathinfo((string) $material['file_path'], PATHINFO_EXTENSION)) : '';

$flashSuccess = get_flash('success');
$flashError = get_flash('error');
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{ deleteCommentId: 0 }">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Breadcrumb & Aksi -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="<?= e(base_url('/guru/bahan-ajar')) ?>"
                   class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                    <i class="ri-arrow-left-line text-lg"></i>
                </a>
                <div>
                    <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">
                        <?= e($material['subject_name'] ?? '') ?> · <?= e($material['class_name'] ?? '') ?> · <?= e($material['year_name'] ?? '') ?> (<?= e($material['semester'] ?? '') ?>)
                    </p>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white"><?= e($material['title'] ?? '') ?></h1>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1.5 rounded-xl text-xs font-bold <?= $isPub
                    ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
                    : 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' ?>">
                    <?= $isPub ? 'Publish' : 'Draft' ?>
                </span>
                <form method="POST" action="<?= e(base_url('/guru/bahan-ajar/status/' . (int) ($material['id'] ?? 0))) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="from_detail" value="1">
                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700">
                        <?= $isPub ? 'Tarik ke Draft' : 'Publikasikan' ?>
                    </button>
                </form>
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Konten & Diskusi -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between text-xs text-slate-400">
                        <span>Diposting oleh <strong class="text-slate-700 dark:text-slate-200"><?= e($material['teacher_name'] ?? 'Guru') ?></strong></span>
                        <span><?= e(date('d M Y, H:i', strtotime((string) ($material['created_at'] ?? 'now')))) ?> WIT</span>
                    </div>

                    <?php if (trim((string) ($material['content'] ?? '')) !== ''): ?>
                        <div class="text-sm leading-relaxed text-slate-700 dark:text-slate-200 whitespace-pre-line"><?= e($material['content']) ?></div>
                    <?php else: ?>
                        <p class="text-sm italic text-slate-400">Tidak ada teks ringkasan — silakan unduh lampiran di bawah.</p>
                    <?php endif; ?>

                    <?php if ($hasFile): ?>
                        <div class="pt-4 border-t border-slate-100 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-xs">
                                    <?= e($ext) ?>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800 dark:text-white">Lampiran Materi</p>
                                    <p class="text-xs text-slate-400">File tersimpan aman di server sekolah</p>
                                </div>
                            </div>
                            <a href="<?= e(base_url('/guru/bahan-ajar/' . (int) $material['id'] . '/download')) ?>"
                               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors">
                                <i class="ri-download-2-line text-base"></i> Unduh Lampiran
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Thread Diskusi -->
                <div id="diskusi" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-6 shadow-xs space-y-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-bold text-slate-800 dark:text-white flex items-center gap-2">
                            <i class="ri-chat-3-line text-indigo-500"></i>
                            Diskusi Materi (<?= (int) ($pagination['total'] ?? count($discussions)) ?>)
                        </h2>
                    </div>

                    <form method="POST" action="<?= e(base_url('/guru/bahan-ajar/' . (int) $material['id'] . '/comment')) ?>" class="space-y-3">
                        <?= csrf_field() ?>
                        <textarea name="comment" rows="3" required maxlength="2000"
                                  placeholder="Tulis penjelasan tambahan atau balas pertanyaan siswa..."
                                  class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30"></textarea>
                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">
                                <i class="ri-send-plane-line"></i> Kirim Tanggapan
                            </button>
                        </div>
                    </form>

                    <?php if (empty($discussions)): ?>
                        <p class="text-sm text-slate-400 text-center py-6">Belum ada komentar pada materi ini.</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($discussions as $d): ?>
                                <?php $isTeacher = ($d['role'] ?? '') === 'Guru'; ?>
                                <div class="p-4 rounded-xl border <?= $isTeacher
                                    ? 'bg-blue-50/60 dark:bg-blue-950/20 border-blue-100 dark:border-blue-900/50'
                                    : 'bg-slate-50 dark:bg-slate-900/40 border-slate-100 dark:border-slate-700/70' ?>">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="w-7 h-7 rounded-full <?= $isTeacher ? 'bg-blue-600' : 'bg-slate-500' ?> text-white text-xs font-bold flex items-center justify-center">
                                                <?= e(mb_strtoupper(mb_substr((string) ($d['full_name'] ?? 'U'), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                                            </span>
                                            <div>
                                                <p class="text-xs font-bold text-slate-800 dark:text-white">
                                                    <?= e($d['full_name']) ?>
                                                    <?php if ($isTeacher): ?>
                                                        <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300">Guru</span>
                                                    <?php endif; ?>
                                                </p>
                                                <p class="text-[11px] text-slate-400"><?= e(date('d M Y, H:i', strtotime((string) $d['created_at']))) ?> WIT</p>
                                            </div>
                                        </div>
                                        <button type="button" @click="deleteCommentId = <?= (int) $d['id'] ?>" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer" title="Hapus komentar">
                                            <i class="ri-delete-bin-line text-sm"></i>
                                        </button>
                                    </div>
                                    <p class="mt-2.5 text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line"><?= e($d['comment']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php include dirname(__DIR__) . '/layouts/pagination.php'; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Panel Jejak Baca Siswa -->
            <div class="space-y-4">
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2">
                            <i class="ri-eye-line text-blue-500"></i> Jejak Baca Siswa
                        </h3>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                            <?= count($viewers) ?> siswa
                        </span>
                    </div>

                    <?php if (empty($viewers)): ?>
                        <p class="text-xs text-slate-400 py-4 text-center">Belum ada siswa yang membuka materi ini.</p>
                    <?php else: ?>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-700/70 max-h-96 overflow-y-auto pr-1">
                            <?php foreach ($viewers as $v): ?>
                                <li class="py-2.5 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-700 dark:text-slate-200 truncate"><?= e($v['full_name']) ?></p>
                                        <p class="text-[11px] text-slate-400"><?= e($v['nisn']) ?></p>
                                    </div>
                                    <span class="text-[11px] text-slate-400 shrink-0">
                                        <?= e(date('d/m H:i', strtotime((string) $v['viewed_at']))) ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div x-show="deleteCommentId > 0" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="deleteCommentId = 0" class="w-full max-w-sm bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl p-6 space-y-4">
            <h3 class="text-base font-bold text-slate-800 dark:text-white">Hapus Komentar?</h3>
            <p class="text-sm text-slate-600 dark:text-slate-300">Komentar ini akan dihapus dari diskusi materi.</p>
            <form method="POST" :action="`<?= e(base_url('/guru/diskusi-materi/delete/')) ?>${deleteCommentId}`" class="flex justify-end gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="material_id" value="<?= (int) $material['id'] ?>">
                <button type="button" @click="deleteCommentId = 0" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">Ya, Hapus</button>
            </form>
        </div>
    </div>
</main>
