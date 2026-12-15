<?php

/** @var array $data */
$assessment = $data['assessment'] ?? [];
$items = is_array($data['items'] ?? null) ? $data['items'] : [];
$availableQuestions = is_array($data['available_questions'] ?? null) ? $data['available_questions'] : [];
$isDraft = ($assessment['status'] ?? 'Draft') === 'Draft';
$totalPoints = array_reduce($items, static fn ($sum, $it) => $sum + (float) ($it['points'] ?? 0), 0.0);
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{ modalAddSoal: false, modalPublish: false, searchBank: '' }"
      @keydown.window.escape="modalAddSoal = false; modalPublish = false">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- HEADER INFO ASESMEN -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <a href="<?= e(base_url('/guru/daftar-asesmen')) ?>" class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-blue-50 hover:text-blue-600 flex items-center justify-center shrink-0">
                    <i class="ri-arrow-left-line text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $isDraft ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' ?>">
                            <?= e($assessment['status'] ?? 'Draft') ?>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400">
                            <?= e($assessment['category'] ?? '-') ?>
                        </span>
                        <span class="text-xs text-slate-400">
                            <?= e(($assessment['subject_name'] ?? '-') . ' · Kelas ' . ($assessment['class_name'] ?? '-')) ?>
                        </span>
                    </div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-800 dark:text-white"><?= e($assessment['title'] ?? 'Asesmen') ?></h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Jadwal: <strong><?= e($assessment['start_time'] ?? '-') ?></strong> s/d <strong><?= e($assessment['end_time'] ?? '-') ?> WIT</strong>
                        (<?= (int) ($assessment['duration_minutes'] ?? 0) ?> menit) · Total <strong><?= count($items) ?></strong> soal (<?= number_format($totalPoints, 2) ?> poin)
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                <?php if ($isDraft): ?>
                    <button type="button" @click="modalAddSoal = true" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="ri-add-line"></i> Pilih dari Bank Soal
                    </button>
                    <button type="button"
                            @click="modalPublish = true"
                            <?= count($items) < 1 ? 'disabled title="Tambahkan minimal 1 soal terlebih dahulu"' : '' ?>
                            class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                        <i class="ri-send-plane-fill"></i> Publish Asesmen
                    </button>
                <?php else: ?>
                    <a href="<?= e(base_url('/guru/monitoring-ujian/' . (int) $assessment['id'])) ?>" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-1.5">
                        <i class="ri-live-line"></i> Monitoring Ujian
                    </a>
                    <a href="<?= e(base_url('/guru/daftar-nilai/' . (int) $assessment['id'])) ?>" class="px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs sm:text-sm font-bold inline-flex items-center gap-1.5">
                        <i class="ri-file-chart-line"></i> Daftar Nilai
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- DAFTAR SOAL DALAM ASESMEN -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60 flex items-center justify-between">
                <h4 class="text-base font-bold text-slate-800 dark:text-white">Daftar Soal dalam Asesmen</h4>
                <span class="text-xs font-semibold text-slate-400">Nilai akhir skala 0–100 dihitung proporsional dari bobot poin</span>
            </div>

            <div class="p-5 sm:p-6 space-y-4">
                <?php if (empty($items)): ?>
                    <div class="text-center py-12 text-slate-400 dark:text-slate-500">
                        <i class="ri-questionnaire-line text-4xl block mb-2 opacity-60"></i>
                        <p class="text-sm font-medium">Belum ada soal yang dimasukkan ke asesmen ini.</p>
                        <p class="text-xs mt-1">Klik "Pilih dari Bank Soal" untuk menambahkan soal bertipe <strong><?= e($assessment['category'] ?? '') ?></strong>.</p>
                    </div>
                <?php else: ?>
                    <?php $no = 1; ?>
                    <?php foreach ($items as $it): ?>
                        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-700 p-4 sm:p-5 bg-slate-50/40 dark:bg-slate-700/20 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="w-7 h-7 rounded-lg bg-blue-100 dark:bg-sky-950/60 text-blue-700 dark:text-sky-400 text-xs font-extrabold flex items-center justify-center shrink-0"><?= $no++ ?></span>
                                    <div class="space-y-2 min-w-0">
                                        <p class="text-sm font-semibold text-slate-800 dark:text-white whitespace-pre-line break-words"><?= e($it['question_text']) ?></p>
                                        <?php if (($it['question_type'] ?? '') === 'Pilihan Ganda'): ?>
                                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs">
                                                <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                                                    <?php $optVal = (string) ($it['option_' . strtolower($opt)] ?? ''); ?>
                                                    <?php if ($optVal !== ''): ?>
                                                        <?php $isKey = strtoupper((string) ($it['correct_answer'] ?? '')) === $opt; ?>
                                                        <li class="px-2.5 py-1.5 rounded-lg border <?= $isKey ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 font-bold' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300' ?>">
                                                            <span><?= $opt ?>.</span> <?= e($optVal) ?> <?= $isKey ? '✓' : '' ?>
                                                        </li>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <?php if ($isDraft): ?>
                                        <form action="<?= e(base_url('/guru/daftar-asesmen/soal/' . (int) $assessment['id'] . '/points/' . (int) $it['item_id'])) ?>" method="POST" class="flex items-center gap-1.5">
                                            <?= csrf_field() ?>
                                            <label class="text-[11px] text-slate-400 font-semibold">Poin:</label>
                                            <input type="number" step="0.5" min="0.5" max="999" name="points" value="<?= e($it['points']) ?>" class="w-20 px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-xs font-bold text-center">
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 text-xs font-bold cursor-pointer hover:bg-blue-100">Simpan</button>
                                        </form>
                                        <form action="<?= e(base_url('/guru/daftar-asesmen/soal/' . (int) $assessment['id'] . '/remove/' . (int) $it['item_id'])) ?>" method="POST">
                                            <?= csrf_field() ?>
                                            <button type="submit" title="Keluarkan soal" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer"><i class="ri-delete-bin-line text-base"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="px-3 py-1 rounded-lg bg-blue-50 dark:bg-sky-950/40 text-blue-700 dark:text-sky-300 text-xs font-bold">
                                            <?= e($it['points']) ?> Poin
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($isDraft): ?>
    <!-- MODAL PILIH SOAL DARI BANK SOAL -->
    <div x-show="modalAddSoal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto">
        <form action="<?= e(base_url('/guru/daftar-asesmen/soal/' . (int) $assessment['id'] . '/add')) ?>" method="POST" class="w-full max-w-3xl" @click.away="modalAddSoal = false">
            <?= csrf_field() ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-xl border border-slate-100 dark:border-slate-700 space-y-4">
                <div class="flex justify-between items-center pb-3 border-b border-slate-100 dark:border-slate-700">
                    <div>
                        <h6 class="font-bold text-base text-slate-800 dark:text-white">Pilih Soal dari Bank Soal</h6>
                        <p class="text-xs text-slate-400">Hanya menampilkan soal bertipe <strong><?= e($assessment['category']) ?></strong> untuk mapel <?= e($assessment['subject_name']) ?></p>
                    </div>
                    <button type="button" @click="modalAddSoal = false" class="p-2 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-400 cursor-pointer"><i class="ri-close-line text-lg"></i></button>
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <input type="text" x-model="searchBank" placeholder="Cari soal di bank soal..." class="flex-1 px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-xs sm:text-sm">
                    <div class="flex items-center gap-2 shrink-0">
                        <label class="text-xs font-bold text-slate-500 dark:text-slate-400">Bobot default:</label>
                        <input type="number" name="points" step="0.5" min="0.5" max="999" value="1" class="w-20 px-2.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-xs sm:text-sm font-bold text-center">
                    </div>
                </div>

                <div class="max-h-80 overflow-y-auto border border-slate-200 dark:border-slate-700 rounded-xl divide-y divide-slate-100 dark:divide-slate-700">
                    <?php if (empty($availableQuestions)): ?>
                        <div class="p-8 text-center text-xs text-slate-400">
                            Tidak ada soal bertipe <strong><?= e($assessment['category']) ?></strong> yang tersedia di Bank Soal Anda.
                            <a href="<?= e(base_url('/guru/bank-soal/subject/' . (int) $assessment['subject_id'] . '/class/' . (int) $assessment['classroom_id'] . '/ay/' . (int) $assessment['academic_year_id'])) ?>" class="block mt-2 text-blue-600 dark:text-sky-400 font-bold hover:underline">
                                Buat soal di Bank Soal terlebih dahulu →
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($availableQuestions as $bq): ?>
                            <label
                                x-show="searchBank === '' || <?= js_attr(mb_strtolower((string) $bq['question_text'], 'UTF-8')) ?>.includes(searchBank.toLowerCase())"
                                class="flex items-start gap-3 p-3.5 hover:bg-slate-50 dark:hover:bg-slate-700/40 cursor-pointer">
                                <input type="checkbox" name="question_ids[]" value="<?= (int) $bq['id'] ?>" class="mt-1 rounded text-blue-600">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 line-clamp-2"><?= e($bq['question_text']) ?></p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        Kelas <?= e($bq['class_name'] ?? '-') ?> · <?= e(($bq['year_name'] ?? '-') . ' ' . ($bq['semester'] ?? '')) ?>
                                        <?= !empty($bq['correct_answer']) ? ' · Kunci: ' . e($bq['correct_answer']) : '' ?>
                                    </p>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalAddSoal = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold cursor-pointer">Batal</button>
                    <button type="submit" <?= empty($availableQuestions) ? 'disabled' : '' ?> class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white text-xs font-bold cursor-pointer">Tambahkan Soal Terpilih</button>
                </div>
            </div>
        </form>
    </div>
    <!-- MODAL KONFIRMASI PUBLISH ASESMEN -->
    <div x-show="modalPublish" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.outside="modalPublish = false" class="w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl p-6 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-11 h-11 rounded-xl bg-emerald-100 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="ri-send-plane-fill text-xl"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Publikasikan Asesmen?</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Setelah berstatus <strong>Publish</strong>, daftar soal, bobot poin, dan jadwal tidak dapat diubah lagi.
                    </p>
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/80 dark:border-slate-700 p-3.5 text-xs space-y-1.5 text-slate-600 dark:text-slate-300">
                <p><span class="text-slate-400">Judul:</span> <strong class="text-slate-800 dark:text-white"><?= e($assessment['title'] ?? '-') ?></strong></p>
                <p><span class="text-slate-400">Kelas & Mapel:</span> <strong><?= e(($assessment['subject_name'] ?? '-') . ' · Kelas ' . ($assessment['class_name'] ?? '-')) ?></strong></p>
                <p><span class="text-slate-400">Jadwal:</span> <strong><?= e($assessment['start_time'] ?? '-') ?> s/d <?= e($assessment['end_time'] ?? '-') ?> WIT</strong> (<?= (int) ($assessment['duration_minutes'] ?? 0) ?> menit)</p>
                <p><span class="text-slate-400">Jumlah Soal:</span> <strong><?= count($items) ?> soal</strong> (<?= number_format($totalPoints, 2) ?> poin)</p>
            </div>

            <form action="<?= e(base_url('/guru/daftar-asesmen/publish/' . (int) $assessment['id'])) ?>" method="POST" class="flex items-center justify-end gap-2 pt-1">
                <?= csrf_field() ?>
                <button type="button" @click="modalPublish = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-slate-700 dark:text-slate-200 text-xs sm:text-sm font-semibold cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="ri-check-line text-base"></i> Ya, Publikasikan
                </button>
            </form>
        </div>
    </div>

    <?php endif; ?>
</main>
<!-- main end -->
