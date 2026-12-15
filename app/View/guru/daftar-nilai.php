<?php

/** @var array $data */
$summaries = is_array($data['grade_summaries'] ?? null) ? $data['grade_summaries'] : [];
$selectedId = (int) ($data['selected_assessment_id'] ?? 0);
$selectedAssessment = is_array($data['selected_assessment'] ?? null) ? $data['selected_assessment'] : null;
$studentScores = is_array($data['student_scores'] ?? null) ? $data['student_scores'] : [];
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Daftar Nilai</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Rekapitulasi nilai asesmen per kelas (skala 0–100). Pada Pilihan Ganda, status Selesai dihitung sebagai nilai akhir.
                </p>
            </div>
            <?php if ($selectedAssessment !== null): ?>
                <a href="<?= e(base_url('/guru/daftar-nilai')) ?>" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 shadow-sm transition-all">
                    <i class="ri-arrow-left-line text-base"></i>
                    <span>Semua Asesmen</span>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($selectedAssessment !== null): ?>
            <!-- Detail Nilai per Siswa -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden">
                <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-700 dark:bg-sky-950/50 dark:text-sky-300">
                            <?= e($selectedAssessment['assessment_type'] ?? '-') ?> · <?= e($selectedAssessment['category'] ?? '-') ?>
                        </span>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-800 dark:text-white mt-1.5">
                            <?= e($selectedAssessment['title'] ?? '-') ?>
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            <?= e($selectedAssessment['subject_name'] ?? '-') ?> · Kelas <?= e($selectedAssessment['class_name'] ?? '-') ?>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="<?= e(base_url('/guru/daftar-nilai/' . $selectedId . '/export')) ?>"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors">
                            <i class="ri-file-excel-2-line text-sm"></i>
                            <span>Ekspor Excel (.xlsx)</span>
                        </a>
                        <a href="<?= e(base_url('/guru/monitoring-ujian/' . $selectedId)) ?>"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition-colors">
                            <i class="ri-radar-line"></i>
                            <span>Buka Monitoring</span>
                        </a>
                    </div>
                </div>

                <?php if (empty($studentScores)): ?>
                    <div class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        Belum ada siswa terdaftar di rombel kelas ini.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-700/70 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50/70 dark:bg-slate-800/80">
                                    <th class="py-3.5 px-4 w-12">No</th>
                                    <th class="py-3.5 px-4">NISN</th>
                                    <th class="py-3.5 px-4">Nama Siswa</th>
                                    <th class="py-3.5 px-4">Status</th>
                                    <th class="py-3.5 px-4">Waktu Kumpul</th>
                                    <th class="py-3.5 px-4 text-right">Nilai</th>
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                                <?php foreach ($studentScores as $idx => $s): ?>
                                    <?php
                                    $st = (string) ($s['status'] ?? 'Belum Dikerjakan');
                                    $isNonPg = ($selectedAssessment['category'] ?? '') !== 'Pilihan Ganda';
                                    $badgeClass = match ($st) {
                                        'Sudah Dinilai' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
                                        'Selesai' => 'bg-blue-100 text-blue-700 dark:bg-sky-950/50 dark:text-sky-300',
                                        'Sedang Mengerjakan' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
                                        default => 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
                                    };
                                    ?>
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/20">
                                        <td class="py-3.5 px-4 text-slate-400 font-semibold"><?= ((int) ($data['pagination']['offset'] ?? 0)) + $idx + 1 ?></td>
                                        <td class="py-3.5 px-4 font-mono text-xs text-slate-500 dark:text-slate-400"><?= e($s['nisn'] ?? '-') ?></td>
                                        <td class="py-3.5 px-4 font-bold text-slate-800 dark:text-white"><?= e($s['student_name'] ?? '-') ?></td>
                                        <td class="py-3.5 px-4">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $badgeClass ?>">
                                                <?= e($st) ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-slate-500 dark:text-slate-400"><?= e($s['submitted_at'] ?? '—') ?></td>
                                        <td class="py-3.5 px-4 text-right font-extrabold text-slate-800 dark:text-white">
                                            <?= $s['total_score'] !== null ? e(number_format((float) $s['total_score'], 2, ',', '.')) : '—' ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                            <?php if (!empty($s['submission_id'])): ?>
                                                <div class="inline-flex items-center gap-2">
                                                    <a href="<?= e(base_url('/guru/jawaban-siswa/' . (int) $s['submission_id'])) ?>"
                                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-blue-600 dark:text-sky-400 bg-blue-50 dark:bg-sky-950/40 hover:bg-blue-100 dark:hover:bg-sky-950/70 transition-colors">
                                                        <i class="ri-eye-line"></i>
                                                        <span>Lihat Jawaban</span>
                                                    </a>
                                                    <?php if ($isNonPg && in_array($st, ['Selesai', 'Sudah Dinilai'], true)): ?>
                                                        <a href="<?= e(base_url('/guru/koreksi-manual/' . (int) $s['submission_id'])) ?>"
                                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-950/70 transition-colors">
                                                            <i class="ri-edit-box-line"></i>
                                                            <span><?= $st === 'Selesai' ? 'Koreksi' : 'Edit Nilai' ?></span>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-400">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="px-5 pb-5">
                        <?php \App\Core\View::render('layouts/pagination', ['pagination' => $data['pagination'] ?? null]); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Ringkasan Nilai per Asesmen -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden">
                <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/70">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Semester Aktif</p>
                    <h6 class="text-sm font-bold text-slate-800 dark:text-white"><?= (int) ($data['pagination']['total'] ?? count($summaries)) ?> asesmen dipublikasikan</h6>
                </div>

                <?php if (empty($summaries)): ?>
                    <div class="p-12 text-center">
                        <i class="ri-bar-chart-box-line text-4xl text-slate-300 dark:text-slate-600 mb-3 block"></i>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada asesmen Publish untuk ditampilkan nilainya.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-700/70 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50/70 dark:bg-slate-800/80">
                                    <th class="py-3.5 px-4">Asesmen</th>
                                    <th class="py-3.5 px-4">Kelas &amp; Mapel</th>
                                    <th class="py-3.5 px-4 text-center">Dinilai</th>
                                    <th class="py-3.5 px-4 text-right">Rata-rata</th>
                                    <th class="py-3.5 px-4 text-right">Tertinggi</th>
                                    <th class="py-3.5 px-4 text-right">Terendah</th>
                                    <th class="py-3.5 px-4 text-right">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                                <?php foreach ($summaries as $row): ?>
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/20">
                                        <td class="py-3.5 px-4">
                                            <p class="font-bold text-slate-800 dark:text-white"><?= e($row['title'] ?? '-') ?></p>
                                            <p class="text-xs text-slate-400"><?= e($row['assessment_type'] ?? '-') ?> · <?= e($row['category'] ?? '-') ?></p>
                                        </td>
                                        <td class="py-3.5 px-4 text-xs text-slate-600 dark:text-slate-300">
                                            <p class="font-semibold"><?= e($row['class_name'] ?? '-') ?></p>
                                            <p class="text-slate-400"><?= e($row['subject_name'] ?? '-') ?></p>
                                        </td>
                                        <td class="py-3.5 px-4 text-center font-bold text-slate-700 dark:text-slate-200">
                                            <?= (int) ($row['graded_count'] ?? 0) ?> siswa
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-extrabold text-emerald-600 dark:text-emerald-400">
                                            <?= $row['avg_score'] !== null ? e(number_format((float) $row['avg_score'], 2, ',', '.')) : '—' ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-semibold text-slate-700 dark:text-slate-200">
                                            <?= $row['max_score'] !== null ? e(number_format((float) $row['max_score'], 2, ',', '.')) : '—' ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-semibold text-slate-700 dark:text-slate-200">
                                            <?= $row['min_score'] !== null ? e(number_format((float) $row['min_score'], 2, ',', '.')) : '—' ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-right">
                                            <a href="<?= e(base_url('/guru/daftar-nilai/' . (int) $row['assessment_id'])) ?>"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold text-blue-600 dark:text-sky-400 bg-blue-50 dark:bg-sky-950/40 hover:bg-blue-100 dark:hover:bg-sky-950/70 transition-colors">
                                                <span>Lihat Siswa</span>
                                                <i class="ri-arrow-right-s-line"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="px-5 pb-5">
                        <?php \App\Core\View::render('layouts/pagination', ['pagination' => $data['pagination'] ?? null]); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<!-- main end -->
