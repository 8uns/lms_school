<?php

/** @var array $submission */
/** @var array $items */
$items = is_array($items ?? null) ? $items : [];
$category = (string) ($submission['category'] ?? '');
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Detail Hasil Ujian</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    <?= e($submission['title'] ?? '-') ?> · <?= e($submission['subject_name'] ?? '-') ?> · Kelas <?= e($submission['class_name'] ?? '-') ?>
                </p>
            </div>
            <a href="<?= e(base_url('/siswa/riwayat')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 transition-all shadow-sm">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kembali ke Riwayat</span>
            </a>
        </div>

        <!-- Ringkasan Skor -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nilai Akhir (Skala 100)</p>
                <p class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">
                    <?= $submission['total_score'] !== null ? e(number_format((float) $submission['total_score'], 2, ',', '.')) : '—' ?>
                </p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori &amp; Status</p>
                <p class="text-sm font-bold text-slate-800 dark:text-white mt-2">
                    <?= e($submission['assessment_type'] ?? '-') ?> · <?= e($category) ?>
                </p>
                <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                    <?= e($submission['status'] ?? '-') ?>
                </span>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Waktu Pengerjaan</p>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-2">Mulai: <?= e($submission['started_at'] ?? '-') ?></p>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">Kumpul: <?= e($submission['submitted_at'] ?? '-') ?></p>
            </div>
        </div>

        <!-- Daftar Soal & Jawaban -->
        <div class="space-y-4">
            <?php foreach ($items as $idx => $item): ?>
                <?php
                $qType = (string) ($item['question_type'] ?? $category);
                $maxPts = (float) ($item['points'] ?? 1);
                $earned = (float) ($item['points_earned'] ?? 0);
                $studentAns = trim((string) ($item['answer_text'] ?? ''));
                $correctAns = strtoupper(trim((string) ($item['correct_answer'] ?? '')));
                $isCorrect = $qType === 'Pilihan Ganda'
                    ? ($correctAns !== '' && strtoupper($studentAns) === $correctAns)
                    : ($earned >= $maxPts && $maxPts > 0);
                ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700/70 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800">
                        <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">
                            Soal #<?= $idx + 1 ?>
                        </span>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= $isCorrect ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' ?>">
                            Poin: <?= e(number_format($earned, 2, ',', '.')) ?> / <?= e(number_format($maxPts, 2, ',', '.')) ?>
                        </span>
                    </div>

                    <div class="p-5 space-y-4">
                        <p class="text-sm text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line">
                            <?= e($item['question_text'] ?? '') ?>
                        </p>

                        <?php if ($qType === 'Pilihan Ganda'): ?>
                            <?php
                            $opts = [
                                'A' => $item['option_a'] ?? null,
                                'B' => $item['option_b'] ?? null,
                                'C' => $item['option_c'] ?? null,
                                'D' => $item['option_d'] ?? null,
                                'E' => $item['option_e'] ?? null,
                            ];
                            ?>
                            <div class="space-y-2">
                                <?php foreach ($opts as $letter => $optText): ?>
                                    <?php if ($optText === null || trim((string) $optText) === '') continue; ?>
                                    <?php
                                    $isStudentChoice = strtoupper($studentAns) === $letter;
                                    $isKey = $correctAns === $letter;
                                    $rowClass = 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300';
                                    if ($isKey) {
                                        $rowClass = 'border-emerald-400 bg-emerald-50/80 dark:bg-emerald-950/40 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200';
                                    } elseif ($isStudentChoice && !$isKey) {
                                        $rowClass = 'border-rose-400 bg-rose-50/80 dark:bg-rose-950/40 dark:border-rose-700 text-rose-800 dark:text-rose-200';
                                    }
                                    ?>
                                    <div class="flex items-start justify-between gap-3 p-3 rounded-xl border text-sm <?= $rowClass ?>">
                                        <div class="flex items-start gap-2.5">
                                            <span class="font-extrabold"><?= $letter ?>.</span>
                                            <span class="whitespace-pre-line"><?= e((string) $optText) ?></span>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0 text-[11px] font-bold">
                                            <?php if ($isStudentChoice): ?>
                                                <span class="px-2 py-0.5 rounded bg-blue-600 text-white">Jawaban Anda</span>
                                            <?php endif; ?>
                                            <?php if ($isKey): ?>
                                                <span class="px-2 py-0.5 rounded bg-emerald-600 text-white">Kunci</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Jawaban Anda</p>
                                <p class="text-sm text-slate-800 dark:text-slate-200 whitespace-pre-line">
                                    <?= $studentAns !== '' ? e($studentAns) : 'Tidak menjawab' ?>
                                </p>
                            </div>
                            <?php if (!empty($item['teacher_feedback'])): ?>
                                <div class="p-4 rounded-xl bg-blue-50/70 dark:bg-sky-950/30 border border-blue-200 dark:border-sky-800/60">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600 dark:text-sky-400 mb-1">Catatan / Umpan Balik Guru</p>
                                    <p class="text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line">
                                        <?= e((string) $item['teacher_feedback']) ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<!-- main end -->
