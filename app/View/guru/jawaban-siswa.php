<?php

/** @var array $data */
$submission = is_array($data['submission'] ?? null) ? $data['submission'] : [];
$items = is_array($data['items'] ?? null) ? $data['items'] : [];
$summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];

$subId = (int) ($submission['id'] ?? 0);
$assessmentId = (int) ($submission['assessment_id'] ?? 0);
$category = (string) ($submission['category'] ?? '');
$status = (string) ($submission['status'] ?? 'Belum Dikerjakan');
$isPg = $category === 'Pilihan Ganda';

$statusBadgeClass = match ($status) {
    'Sudah Dinilai' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
    'Selesai' => 'bg-blue-100 text-blue-700 dark:bg-sky-950/50 dark:text-sky-300',
    'Sedang Mengerjakan' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
    default => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
};
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Header & Aksi Navigasi -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">
                        Detail Jawaban Siswa
                    </h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $statusBadgeClass ?>">
                        <?= e($status) ?>
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    <?= e($submission['student_name'] ?? '-') ?> (<?= e($submission['nisn'] ?? '-') ?>)
                    · <?= e($submission['title'] ?? '-') ?>
                    · <?= e($submission['subject_name'] ?? '-') ?> · Kelas <?= e($submission['class_name'] ?? '-') ?>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php if (!$isPg && in_array($status, ['Selesai', 'Sudah Dinilai'], true)): ?>
                    <a href="<?= e(base_url('/guru/koreksi-manual/' . $subId)) ?>"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-700 hover:to-teal-600 shadow-sm transition-all">
                        <i class="ri-edit-box-line text-base"></i>
                        <span><?= $status === 'Selesai' ? 'Beri Nilai' : 'Edit Nilai' ?></span>
                    </a>
                <?php endif; ?>
                <a href="<?= e(base_url('/guru/monitoring-ujian/' . $assessmentId)) ?>"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 shadow-xs transition-all">
                    <i class="ri-radar-line text-base"></i>
                    <span>Monitoring</span>
                </a>
                <a href="<?= e(base_url('/guru/daftar-nilai/' . $assessmentId)) ?>"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 shadow-sm transition-all">
                    <i class="ri-arrow-left-line text-base"></i>
                    <span>Daftar Nilai</span>
                </a>
            </div>
        </div>

        <!-- Ringkasan Pengerjaan -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nilai Akhir (Skala 100)</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">
                    <?= $submission['total_score'] !== null ? e(number_format((float) $submission['total_score'], 2, ',', '.')) : '—' ?>
                </p>
                <p class="text-xs text-slate-400 mt-1">
                    Poin: <?= e(number_format((float) ($summary['earned_points'] ?? 0), 2, ',', '.')) ?>
                    / <?= e(number_format((float) ($summary['total_points'] ?? 0), 2, ',', '.')) ?>
                </p>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Soal Terjawab</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white mt-1">
                    <?= (int) ($summary['answered_count'] ?? 0) ?> / <?= (int) ($summary['total_items'] ?? 0) ?>
                </p>
                <p class="text-xs text-slate-400 mt-1"><?= e($submission['assessment_type'] ?? '-') ?> · <?= e($category) ?></p>
            </div>

            <?php if ($isPg): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Benar / Salah</p>
                    <p class="text-2xl sm:text-3xl font-extrabold mt-1">
                        <span class="text-emerald-600 dark:text-emerald-400"><?= (int) ($summary['correct_count'] ?? 0) ?></span>
                        <span class="text-slate-300 dark:text-slate-600 text-xl">/</span>
                        <span class="text-rose-600 dark:text-rose-400"><?= (int) ($summary['wrong_count'] ?? 0) ?></span>
                    </p>
                    <p class="text-xs text-slate-400 mt-1">Koreksi otomatis server</p>
                </div>
            <?php else: ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Status Koreksi</p>
                    <p class="text-lg font-extrabold text-slate-800 dark:text-white mt-2">
                        <?= $status === 'Sudah Dinilai' ? 'Sudah Dikoreksi' : 'Belum Dikoreksi' ?>
                    </p>
                    <p class="text-xs text-slate-400 mt-1">Dinilai: <?= e($submission['graded_at'] ?? '—') ?></p>
                </div>
            <?php endif; ?>

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Waktu Pengerjaan</p>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-2">
                    Mulai: <strong><?= e($submission['started_at'] ?? '—') ?></strong>
                </p>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                    Kumpul: <strong><?= e($submission['submitted_at'] ?? '—') ?></strong>
                </p>
            </div>
        </div>

        <!-- Daftar Soal & Jawaban Siswa -->
        <?php if (empty($items)): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-12 text-center shadow-xs">
                <i class="ri-file-list-3-line text-4xl text-slate-300 dark:text-slate-600 mb-3 block"></i>
                <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada butir soal pada asesmen ini.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($items as $idx => $item): ?>
                    <?php
                    $qType = (string) ($item['question_type'] ?? $category);
                    $maxPts = (float) ($item['points'] ?? 1);
                    $earned = $item['points_earned'] !== null ? (float) $item['points_earned'] : 0.0;
                    $studentAns = trim((string) ($item['answer_text'] ?? ''));
                    $correctAns = strtoupper(trim((string) ($item['correct_answer'] ?? '')));

                    $itemBadgeText = '';
                    $itemBadgeClass = 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
                    if ($qType === 'Pilihan Ganda') {
                        if ($studentAns === '') {
                            $itemBadgeText = 'Tidak Dijawab';
                            $itemBadgeClass = 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
                        } elseif ($correctAns !== '' && strtoupper($studentAns) === $correctAns) {
                            $itemBadgeText = 'Benar';
                            $itemBadgeClass = 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
                        } else {
                            $itemBadgeText = 'Salah';
                            $itemBadgeClass = 'bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300';
                        }
                    } else {
                        $itemBadgeText = $studentAns !== '' ? 'Terjawab' : 'Tidak Dijawab';
                        $itemBadgeClass = $studentAns !== ''
                            ? 'bg-blue-100 text-blue-700 dark:bg-sky-950/50 dark:text-sky-300'
                            : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300';
                    }
                    ?>
                    <article class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shadow-xs overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-700/70 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-slate-800 text-white dark:bg-slate-700">
                                    Soal #<?= $idx + 1 ?>
                                </span>
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= $itemBadgeClass ?>">
                                    <?= e($itemBadgeText) ?>
                                </span>
                            </div>
                            <span class="text-xs font-bold text-slate-600 dark:text-slate-300">
                                Poin: <strong class="text-emerald-600 dark:text-emerald-400"><?= e(number_format($earned, 2, ',', '.')) ?></strong>
                                / <?= e(number_format($maxPts, 2, ',', '.')) ?>
                            </span>
                        </div>

                        <div class="p-5 space-y-4">
                            <div class="text-sm text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line">
                                <?= e($item['question_text'] ?? '') ?>
                            </div>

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
                                        $optClass = 'border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300';
                                        if ($isKey) {
                                            $optClass = 'border-emerald-400 bg-emerald-50/80 dark:bg-emerald-950/40 dark:border-emerald-700 text-emerald-800 dark:text-emerald-200';
                                        } elseif ($isStudentChoice && !$isKey) {
                                            $optClass = 'border-rose-400 bg-rose-50/80 dark:bg-rose-950/40 dark:border-rose-700 text-rose-800 dark:text-rose-200';
                                        }
                                        ?>
                                        <div class="flex items-start justify-between gap-3 p-3 rounded-xl border text-sm <?= $optClass ?>">
                                            <div class="flex items-start gap-2.5">
                                                <span class="font-extrabold"><?= $letter ?>.</span>
                                                <span class="whitespace-pre-line"><?= e((string) $optText) ?></span>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0 text-[11px] font-bold">
                                                <?php if ($isStudentChoice): ?>
                                                    <span class="px-2 py-0.5 rounded bg-blue-600 text-white">Jawaban Siswa</span>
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
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Jawaban Siswa</p>
                                    <p class="text-sm text-slate-800 dark:text-slate-200 whitespace-pre-line">
                                        <?= $studentAns !== '' ? e($studentAns) : 'Siswa tidak mengisi jawaban.' ?>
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
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<!-- main end -->
