<?php

/** @var array $data */
$queue = is_array($data['queue'] ?? null) ? $data['queue'] : [];
$selected = is_array($data['selected_submission'] ?? null) ? $data['selected_submission'] : null;
$answers = is_array($data['answers'] ?? null) ? $data['answers'] : [];
$selectedSubId = $selected !== null ? (int) $selected['id'] : 0;
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Koreksi Manual</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Nilai jawaban Esai, Portofolio, dan Proyek siswa. Nilai akhir otomatis dikonversi ke skala 0–100.
                </p>
            </div>
            <a href="<?= e(base_url('/guru/daftar-nilai')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 shadow-sm transition-all">
                <i class="ri-bar-chart-line text-base"></i>
                <span>Daftar Nilai</span>
            </a>
        </div>

        <?php if (empty($queue)): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-12 text-center shadow-xs">
                <i class="ri-checkbox-multiple-line text-4xl text-slate-300 dark:text-slate-600 mb-3 block"></i>
                <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Belum ada pengumpulan Esai / Portofolio / Proyek yang perlu dikoreksi.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Antrean Pengumpulan -->
                <aside class="lg:col-span-4 space-y-3">
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden">
                        <div class="p-4 border-b border-slate-100 dark:border-slate-700/70">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Antrean Koreksi</p>
                            <h6 class="text-sm font-bold text-slate-800 dark:text-white"><?= (int) ($data['total_queue'] ?? count($queue)) ?> pengumpulan</h6>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-slate-700/60 max-h-[650px] overflow-y-auto">
                            <?php foreach ($queue as $item): ?>
                                <?php
                                $subId = (int) $item['submission_id'];
                                $isSelected = $subId === $selectedSubId;
                                $isPending = ($item['status'] ?? '') === 'Selesai';
                                ?>
                                <a href="<?= e(base_url('/guru/koreksi-manual/' . $subId)) ?>"
                                   class="block p-4 transition-colors <?= $isSelected ? 'bg-blue-50/80 dark:bg-sky-950/40 border-l-4 border-blue-600' : 'hover:bg-slate-50 dark:hover:bg-slate-700/30' ?>">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-sm font-bold text-slate-800 dark:text-white truncate"><?= e($item['student_name'] ?? '-') ?></p>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 <?= $isPending ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' ?>">
                                            <?= $isPending ? 'Perlu Koreksi' : 'Sudah Dinilai' ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                        <?= e($item['title'] ?? '-') ?> · <?= e($item['class_name'] ?? '-') ?>
                                    </p>
                                    <div class="flex items-center justify-between mt-1.5 text-[11px] text-slate-400">
                                        <span><?= e($item['category'] ?? '-') ?></span>
                                        <span><?= $item['total_score'] !== null ? 'Nilai: ' . e(number_format((float) $item['total_score'], 2, ',', '.')) : 'Belum dinilai' ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="px-4 pb-4">
                            <?php \App\Core\View::render('layouts/pagination', ['pagination' => $data['pagination'] ?? null]); ?>
                        </div>
                    </div>
                </aside>

                <!-- Lembar Penilaian -->
                <section class="lg:col-span-8">
                    <?php if ($selected === null): ?>
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-10 text-center">
                            <p class="text-sm text-slate-500 dark:text-slate-400">Pilih pengumpulan siswa di sebelah kiri untuk mulai menilai.</p>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="<?= e(base_url('/guru/koreksi-manual/' . $selectedSubId)) ?>" class="space-y-4">
                            <?= csrf_field() ?>

                            <!-- Info Siswa & Asesmen -->
                            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-base font-extrabold text-slate-800 dark:text-white">
                                        <?= e($selected['student_name'] ?? '-') ?>
                                        <span class="text-xs font-semibold text-slate-400">(<?= e($selected['nisn'] ?? '-') ?>)</span>
                                    </h2>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        <?= e($selected['title'] ?? '-') ?> · <?= e($selected['subject_name'] ?? '-') ?> · Kelas <?= e($selected['class_name'] ?? '-') ?>
                                    </p>
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        Dikumpulkan: <?= e($selected['submitted_at'] ?? '-') ?>
                                    </p>
                                </div>
                                <div class="text-left sm:text-right shrink-0">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nilai Saat Ini</p>
                                    <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                                        <?= $selected['total_score'] !== null ? e(number_format((float) $selected['total_score'], 2, ',', '.')) : '—' ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Daftar Jawaban per Soal -->
                            <?php foreach ($answers as $idx => $ans): ?>
                                <?php
                                $qid = (int) $ans['question_id'];
                                $maxPts = (float) ($ans['points'] ?? 1);
                                $currentPts = $ans['points_earned'] !== null ? (float) $ans['points_earned'] : 0.0;
                                $studentAns = trim((string) ($ans['answer_text'] ?? ''));
                                ?>
                                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shadow-xs overflow-hidden">
                                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700/70 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800">
                                        <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">Soal #<?= $idx + 1 ?></span>
                                        <span class="text-xs font-bold text-blue-600 dark:text-sky-400">
                                            Bobot Maks: <?= e(number_format($maxPts, 2, ',', '.')) ?> poin
                                        </span>
                                    </div>
                                    <div class="p-5 space-y-4">
                                        <div>
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Pertanyaan</p>
                                            <p class="text-sm text-slate-800 dark:text-slate-100 whitespace-pre-line"><?= e($ans['question_text'] ?? '') ?></p>
                                        </div>

                                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Jawaban Siswa</p>
                                            <p class="text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line">
                                                <?= $studentAns !== '' ? e($studentAns) : 'Siswa tidak mengisi jawaban.' ?>
                                            </p>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-1">
                                            <div class="sm:col-span-4">
                                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                                    Poin Diperoleh (0 – <?= e(rtrim(rtrim(number_format($maxPts, 2, '.', ''), '0'), '.')) ?>)
                                                </label>
                                                <input type="number"
                                                       name="points[<?= $qid ?>]"
                                                       min="0"
                                                       max="<?= e(number_format($maxPts, 2, '.', '')) ?>"
                                                       step="0.5"
                                                       value="<?= e(rtrim(rtrim(number_format($currentPts, 2, '.', ''), '0'), '.')) ?>"
                                                       required
                                                       class="w-full px-3.5 py-2.5 rounded-xl text-sm font-bold bg-white dark:bg-slate-900/70 border border-slate-300 dark:border-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <div class="sm:col-span-8">
                                                <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">
                                                    Catatan / Umpan Balik (Opsional)
                                                </label>
                                                <input type="text"
                                                       name="feedback[<?= $qid ?>]"
                                                       value="<?= e((string) ($ans['teacher_feedback'] ?? '')) ?>"
                                                       placeholder="Tulis komentar singkat untuk siswa..."
                                                       class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-white dark:bg-slate-900/70 border border-slate-300 dark:border-slate-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-end gap-3 pt-2">
                                <button type="submit"
                                        class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-700 hover:to-teal-600 shadow-sm cursor-pointer transition-all">
                                    <i class="ri-save-3-line text-base"></i>
                                    <span>Simpan Nilai &amp; Tandai Sudah Dinilai</span>
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </section>
            </div>
        <?php endif; ?>
    </div>
</main>
<!-- main end -->
