<?php

/** @var array $assessment */
/** @var array $submission */
/** @var array $questions */
/** @var array $answers */

$assessmentId = (int) ($assessment['id'] ?? 0);
$category = (string) ($assessment['category'] ?? 'Pilihan Ganda');
$remainingSeconds = max(0, (int) ($assessment['remaining_seconds'] ?? 0));
$violationCount = (int) ($violation_count ?? 0);
$maxWarnings = (int) ($max_warnings ?? 2);
$questions = is_array($questions ?? null) ? $questions : [];
$answers = is_array($answers ?? null) ? $answers : [];

$bootstrapPayload = [
    'assessmentId' => $assessmentId,
    'category' => $category,
    'remainingSeconds' => $remainingSeconds,
    'violationCount' => $violationCount,
    'maxWarnings' => $maxWarnings,
    'saveUrl' => base_url('/siswa/assessment/' . $assessmentId . '/answer'),
    'violationUrl' => base_url('/siswa/assessment/' . $assessmentId . '/violation'),
    'submitUrl' => base_url('/siswa/assessment/' . $assessmentId . '/submit'),
    'redirectUrl' => base_url('/siswa/riwayat'),
    'violationRedirectUrl' => base_url('/siswa/riwayat?auto_finish=violation'),
    'questionIds' => array_map(static fn (array $q): int => (int) $q['question_id'], $questions),
    'answers' => (object) $answers,
];
?>

<script type="application/json" id="exam-bootstrap-data"><?= json_encode($bootstrapPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<div x-data="examRunner()" x-init="init()" class="min-h-screen bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 flex flex-col">

    <!-- Top Exam Header (Sticky) -->
    <header class="sticky top-0 z-30 bg-white/95 dark:bg-slate-800/95 backdrop-blur border-b border-slate-200 dark:border-slate-700 shadow-xs">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-700 dark:bg-sky-950/60 dark:text-sky-300">
                        <?= e($category) ?>
                    </span>
                    <span class="text-xs text-slate-500 dark:text-slate-400 truncate">
                        <?= e($assessment['subject_name'] ?? '-') ?> · Kelas <?= e($assessment['class_name'] ?? '-') ?>
                    </span>
                </div>
                <h1 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white truncate mt-0.5">
                    <?= e($assessment['title'] ?? 'Ujian') ?>
                </h1>
            </div>

            <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap justify-end">
                <!-- Indikator Peringatan Fokus -->
                <div class="flex items-center gap-1.5 text-xs font-bold px-2.5 py-1.5 rounded-xl border"
                     :class="violationCount === 0
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800'
                        : (violationCount >= maxWarnings
                            ? 'bg-rose-50 text-rose-700 border-rose-300 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-700'
                            : 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800')">
                    <i class="ri-shield-check-line"></i>
                    <span>Peringatan: <span x-text="violationCount"></span>/<span x-text="maxWarnings"></span></span>
                </div>

                <!-- Status simpan -->
                <div class="hidden md:flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1.5 rounded-lg"
                     :class="{
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300': saveState === 'saved',
                        'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300': saveState === 'saving',
                        'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300': saveState === 'error',
                        'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300': saveState === 'idle'
                     }">
                    <i :class="{
                        'ri-check-double-line': saveState === 'saved',
                        'ri-loader-4-line animate-spin': saveState === 'saving',
                        'ri-error-warning-line': saveState === 'error',
                        'ri-cloud-line': saveState === 'idle'
                    }"></i>
                    <span x-text="saveLabel"></span>
                </div>

                <!-- Server-synced countdown timer -->
                <div class="flex items-center gap-2 px-3 py-1.5 rounded-xl font-mono text-sm sm:text-base font-extrabold border"
                     :class="remainingSeconds <= 300
                        ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800'
                        : 'bg-slate-100 text-slate-800 border-slate-200 dark:bg-slate-700 dark:text-white dark:border-slate-600'">
                    <i class="ri-timer-line"></i>
                    <span x-text="formattedTimer"></span>
                </div>

                <!-- Dark/Light toggle -->
                <button type="button" @click="toggleTheme()" aria-label="Ganti tema"
                        class="w-9 h-9 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-700/60 flex items-center justify-center text-slate-600 dark:text-amber-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                    <i :class="darkMode ? 'ri-sun-line' : 'ri-moon-line'"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Banner ketika waktu habis & menunggu jitter acak 0-60 detik -->
    <div x-show="isLocked && !forceFinishedByViolation" x-cloak class="bg-amber-50 dark:bg-amber-950/60 border-b border-amber-200 dark:border-amber-800 px-4 py-3">
        <div class="max-w-6xl mx-auto flex items-center gap-3 text-xs sm:text-sm font-semibold text-amber-800 dark:text-amber-200">
            <i class="ri-loader-4-line animate-spin text-lg shrink-0"></i>
            <span x-text="autoSubmitNotice"></span>
        </div>
    </div>

    <!-- Main Exam Workspace (disembunyikan/diblur saat gerbang layar penuh atau peringatan aktif) -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 transition-all"
          :class="(!examStarted || warningModal || forceFinishedByViolation) ? 'blur-md pointer-events-none select-none' : ''">

        <!-- Kolom Soal -->
        <section class="lg:col-span-8 space-y-4">
            <?php if (empty($questions)): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-8 text-center">
                    <i class="ri-error-warning-line text-4xl text-amber-500 mb-2 block"></i>
                    <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Belum ada butir soal pada asesmen ini.</p>
                </div>
            <?php else: ?>
                <?php foreach ($questions as $idx => $q): ?>
                    <?php
                    $qid = (int) $q['question_id'];
                    $qNum = $idx + 1;
                    $qPoints = (float) ($q['points'] ?? 1);
                    $qType = (string) ($q['question_type'] ?? $category);
                    ?>
                    <article x-show="currentIndex === <?= $idx ?>" x-cloak
                             class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shadow-xs overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-700/70 flex items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800">
                            <div class="flex items-center gap-2.5">
                                <span class="px-3 py-1 rounded-lg text-xs font-extrabold bg-blue-600 text-white">
                                    Soal <?= $qNum ?> / <?= count($questions) ?>
                                </span>
                                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    Bobot: <?= e(rtrim(rtrim(number_format($qPoints, 2, ',', '.'), '0'), ',')) ?> poin
                                </span>
                            </div>
                            <span class="text-xs font-semibold md:hidden"
                                  :class="saveState === 'error' ? 'text-rose-500' : 'text-emerald-600 dark:text-emerald-400'"
                                  x-text="saveLabel"></span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-5">
                            <div class="text-sm sm:text-base leading-relaxed text-slate-800 dark:text-slate-100 whitespace-pre-line">
                                <?= e($q['question_text'] ?? '') ?>
                            </div>

                            <?php if ($qType === 'Pilihan Ganda'): ?>
                                <?php
                                $opts = [
                                    'A' => $q['option_a'] ?? null,
                                    'B' => $q['option_b'] ?? null,
                                    'C' => $q['option_c'] ?? null,
                                    'D' => $q['option_d'] ?? null,
                                    'E' => $q['option_e'] ?? null,
                                ];
                                ?>
                                <div class="space-y-2.5">
                                    <?php foreach ($opts as $letter => $optText): ?>
                                        <?php if ($optText === null || trim((string) $optText) === '') continue; ?>
                                        <label
                                            @click.prevent="if (!isLocked) selectChoice(<?= $qid ?>, '<?= $letter ?>')"
                                            class="flex items-start gap-3 p-3.5 rounded-xl border transition-all cursor-pointer select-none"
                                            :class="answers['<?= $qid ?>'] === '<?= $letter ?>'
                                                ? 'border-blue-500 bg-blue-50/80 dark:bg-sky-950/40 dark:border-sky-500 ring-1 ring-blue-500/30'
                                                : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/40'">
                                            <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-extrabold shrink-0 mt-0.5 transition-colors"
                                                  :class="answers['<?= $qid ?>'] === '<?= $letter ?>'
                                                      ? 'bg-blue-600 text-white'
                                                      : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300'">
                                                <?= $letter ?>
                                            </span>
                                            <span class="text-sm text-slate-700 dark:text-slate-200 leading-relaxed whitespace-pre-line">
                                                <?= e((string) $optText) ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="space-y-3">
                                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-400">
                                        Jawaban Anda (<?= e($qType) ?>)
                                    </label>
                                    <textarea
                                        rows="7"
                                        :disabled="isLocked"
                                        x-model="answers['<?= $qid ?>']"
                                        @input="scheduleEssaySave(<?= $qid ?>)"
                                        placeholder="Ketik jawaban Anda di sini..."
                                        class="w-full rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-4 py-3 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-60"></textarea>
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs text-slate-400 dark:text-slate-500">
                                            Jawaban tersimpan otomatis setelah berhenti mengetik.
                                        </p>
                                        <button type="button"
                                                :disabled="isLocked"
                                                @click="saveAnswerNow(<?= $qid ?>)"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-blue-700 dark:text-sky-300 bg-blue-50 dark:bg-sky-950/50 hover:bg-blue-100 dark:hover:bg-sky-950 transition-colors cursor-pointer disabled:opacity-50">
                                            <i class="ri-save-line"></i>
                                            <span>Simpan Jawaban</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Navigasi Sebelumnya / Berikutnya -->
                        <div class="px-5 py-4 border-t border-slate-100 dark:border-slate-700/70 flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-800/80">
                            <button type="button"
                                    @click="goTo(currentIndex - 1)"
                                    :disabled="currentIndex === 0"
                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 disabled:opacity-40 cursor-pointer transition-colors">
                                <i class="ri-arrow-left-s-line"></i>
                                <span>Sebelumnya</span>
                            </button>

                            <?php if ($idx < count($questions) - 1): ?>
                                <button type="button"
                                        @click="goTo(currentIndex + 1)"
                                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 cursor-pointer transition-colors">
                                    <span>Berikutnya</span>
                                    <i class="ri-arrow-right-s-line"></i>
                                </button>
                            <?php else: ?>
                                <button type="button"
                                        :disabled="isLocked"
                                        @click="openConfirmModal()"
                                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 cursor-pointer transition-colors">
                                    <i class="ri-send-plane-2-line"></i>
                                    <span>Selesai &amp; Kumpulkan</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <!-- Sidebar Navigator Soal -->
        <aside class="lg:col-span-4 space-y-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 p-5 shadow-xs space-y-4 lg:sticky lg:top-24">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Peserta</p>
                        <p class="text-sm font-bold text-slate-800 dark:text-white"><?= e($full_name ?? 'Siswa') ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Terjawab</p>
                        <p class="text-sm font-extrabold text-emerald-600 dark:text-emerald-400">
                            <span x-text="answeredCount"></span> / <?= count($questions) ?>
                        </p>
                    </div>
                </div>

                <hr class="border-slate-100 dark:border-slate-700/70">

                <div>
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400 mb-3">Navigasi Nomor Soal</p>
                    <div class="grid grid-cols-5 sm:grid-cols-8 lg:grid-cols-5 gap-2">
                        <?php foreach ($questions as $idx => $q): ?>
                            <?php $qid = (int) $q['question_id']; ?>
                            <button type="button"
                                    @click="goTo(<?= $idx ?>)"
                                    class="h-10 rounded-xl text-xs font-extrabold border transition-all cursor-pointer"
                                    :class="currentIndex === <?= $idx ?>
                                        ? 'bg-blue-600 text-white border-blue-600 ring-2 ring-blue-400/40'
                                        : (isAnswered(<?= $qid ?>)
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-700'
                                            : 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-900/60 dark:text-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700')">
                                <?= $idx + 1 ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="flex items-center gap-4 text-[11px] text-slate-500 dark:text-slate-400 pt-1">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-emerald-500 inline-block"></span> Terjawab
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-blue-600 inline-block"></span> Aktif
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded bg-slate-200 dark:bg-slate-700 inline-block"></span> Belum
                    </span>
                </div>

                <hr class="border-slate-100 dark:border-slate-700/70">

                <div class="space-y-2">
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">
                        Batas selesai: <strong class="text-slate-600 dark:text-slate-300"><?= e($assessment['end_time'] ?? '-') ?> WIT</strong>
                    </p>
                    <button type="button"
                            :disabled="isLocked"
                            @click="openConfirmModal()"
                            class="w-full py-2.5 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-emerald-600 to-teal-500 hover:from-emerald-700 hover:to-teal-600 disabled:opacity-50 transition-all shadow-sm cursor-pointer flex items-center justify-center gap-2">
                        <i class="ri-check-double-line text-base"></i>
                        <span>Kumpulkan Ujian</span>
                    </button>
                </div>
            </div>
        </aside>
    </main>

    <!-- Form POST tersembunyi untuk submit manual / fallback -->
    <form x-ref="submitForm" method="POST" action="<?= e(base_url('/siswa/assessment/' . $assessmentId . '/submit')) ?>" class="hidden">
        <?= csrf_field() ?>
    </form>

    <!-- Gerbang Awal Layar Penuh & Tata Tertib Ujian -->
    <div x-show="!examStarted && !forceFinishedByViolation" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-sm">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200 dark:border-slate-700 max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-5">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-sky-950/60 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <i class="ri-fullscreen-line text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-800 dark:text-white">Mode Pengawasan Ujian</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400"><?= e($assessment['title'] ?? 'Ujian') ?></p>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-amber-50/80 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 space-y-2 text-xs sm:text-sm text-amber-900 dark:text-amber-200">
                <p class="font-bold flex items-center gap-1.5">
                    <i class="ri-alarm-warning-line text-base"></i>
                    <span>Peraturan Layar Ujian:</span>
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Ujian dikerjakan dalam <strong>Mode Layar Penuh (Fullscreen)</strong> hingga Anda menekan <strong>Kumpulkan Ujian</strong>.</li>
                    <li>Dilarang keluar layar penuh, membuka tab baru/tab lain, atau berpindah ke jendela aplikasi lain.</li>
                    <li>Sistem mencatat setiap pelanggaran di server (maksimal <strong><?= $maxWarnings ?>x peringatan</strong>).</li>
                    <li>Jika melebihi <strong><?= $maxWarnings ?>x peringatan</strong> (pelanggaran ke-<?= $maxWarnings + 1 ?>), ujian <strong>langsung otomatis selesai dan dikumpulkan</strong> walaupun belum selesai dikerjakan.</li>
                </ul>
            </div>

            <div x-show="violationCount > 0" x-cloak class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs font-bold text-rose-700 dark:text-rose-300">
                Catatan server: Anda sudah memiliki <span x-text="violationCount"></span> dari <span x-text="maxWarnings"></span> peringatan pada sesi ujian ini.
            </div>

            <button type="button"
                    @click="enterExamFullscreen()"
                    class="w-full py-3 px-5 rounded-xl text-sm sm:text-base font-bold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-md transition-all cursor-pointer flex items-center justify-center gap-2">
                <i class="ri-fullscreen-fill text-lg"></i>
                <span>Aktifkan Layar Penuh &amp; Kerjakan Ujian</span>
            </button>
        </div>
    </div>

    <!-- Overlay Peringatan Pelanggaran (1..2) -->
    <div x-show="warningModal && !forceFinishedByViolation" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/90 backdrop-blur-sm">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border-2 border-amber-400 dark:border-amber-600 max-w-md w-full p-6 shadow-2xl space-y-4 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-100 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <i class="ri-error-warning-fill text-3xl"></i>
            </div>
            <div>
                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                    Peringatan <span x-text="violationCount"></span> / <span x-text="maxWarnings"></span>
                </span>
                <h3 class="text-lg font-extrabold text-slate-800 dark:text-white mt-2">
                    Pelanggaran Fokus Terdeteksi!
                </h3>
                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-1.5" x-text="lastViolationMessage"></p>
            </div>

            <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-xs font-semibold text-rose-700 dark:text-rose-300">
                <template x-if="violationCount >= maxWarnings">
                    <span>PERINGATAN TERAKHIR! 1 pelanggaran lagi akan langsung mengakhiri dan mengumpulkan ujian Anda secara otomatis.</span>
                </template>
                <template x-if="violationCount < maxWarnings">
                    <span>Sisa toleransi peringatan Anda tinggal <strong x-text="maxWarnings - violationCount"></strong> kali lagi.</span>
                </template>
            </div>

            <button type="button"
                    @click="resumeExamFullscreen()"
                    class="w-full py-3 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-sm cursor-pointer flex items-center justify-center gap-2">
                <i class="ri-fullscreen-line text-base"></i>
                <span>Kembali ke Layar Penuh &amp; Lanjutkan</span>
            </button>
        </div>
    </div>

    <!-- Overlay Ujian Diakhiri Otomatis (> 2x pelanggaran / ke-3) -->
    <div x-show="forceFinishedByViolation" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-rose-950/90 backdrop-blur-sm">
        <div class="bg-white dark:bg-slate-800 rounded-3xl border-2 border-rose-500 max-w-md w-full p-6 shadow-2xl space-y-4 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                <i class="ri-lock-2-fill text-3xl"></i>
            </div>
            <h3 class="text-lg font-extrabold text-rose-700 dark:text-rose-400">
                Ujian Diakhiri Otomatis
            </h3>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300" x-text="lastViolationMessage"></p>
            <div class="flex items-center justify-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 pt-1">
                <i class="ri-loader-4-line animate-spin text-base"></i>
                <span>Mengalihkan ke halaman riwayat ujian...</span>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Kumpulkan Ujian -->
    <div x-show="confirmModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="confirmModal = false" class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <i class="ri-send-plane-2-line text-xl"></i>
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-slate-800 dark:text-white">Kumpulkan Ujian?</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Jawaban tidak dapat diubah setelah dikumpulkan.</p>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 text-xs sm:text-sm text-slate-600 dark:text-slate-300 space-y-1">
                <p>Soal terjawab: <strong class="text-emerald-600 dark:text-emerald-400" x-text="answeredCount"></strong> dari <strong><?= count($questions) ?></strong> soal.</p>
                <p x-show="answeredCount < <?= count($questions) ?>" class="text-amber-600 dark:text-amber-400 font-semibold">
                    Masih ada soal yang belum dijawab. Pastikan Anda sudah memeriksa kembali.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="confirmModal = false"
                        class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="button" @click="confirmManualSubmit()" :disabled="submitting"
                        class="px-4 py-2 rounded-xl text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                    <span x-text="submitting ? 'Mengumpulkan...' : 'Ya, Kumpulkan'"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function examRunner() {
    const rawEl = document.getElementById('exam-bootstrap-data');
    const cfg = rawEl ? JSON.parse(rawEl.textContent || '{}') : {};
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    return {
        currentIndex: 0,
        remainingSeconds: Number(cfg.remainingSeconds || 0),
        answers: Object.assign({}, cfg.answers || {}),
        questionIds: Array.isArray(cfg.questionIds) ? cfg.questionIds : [],
        saveState: 'idle',
        saveLabel: 'Siap',
        confirmModal: false,
        isLocked: false,
        submitting: false,
        autoSubmitNotice: '',
        dirtyQuestionId: null,
        debounceTimer: null,
        countdownInterval: null,

        // Pengawas layar penuh & fokus
        examStarted: false,
        fullscreenSupported: false,
        enteringFullscreen: false,
        violationCount: Number(cfg.violationCount || 0),
        maxWarnings: Number(cfg.maxWarnings || 2),
        warningModal: false,
        forceFinishedByViolation: false,
        lastViolationMessage: '',
        lastViolationAt: 0,

        get answeredCount() {
            let count = 0;
            for (const qid of this.questionIds) {
                if (this.isAnswered(qid)) count++;
            }
            return count;
        },

        get formattedTimer() {
            const total = Math.max(0, Math.floor(this.remainingSeconds));
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;
            const pad = (n) => String(n).padStart(2, '0');
            return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
        },

        isAnswered(qid) {
            const v = this.answers[String(qid)];
            return typeof v === 'string' && v.trim() !== '';
        },

        isFullscreenActive() {
            return Boolean(
                document.fullscreenElement ||
                document.webkitFullscreenElement ||
                document.msFullscreenElement
            );
        },

        async requestBrowserFullscreen() {
            const el = document.documentElement;
            const fn = el.requestFullscreen || el.webkitRequestFullscreen || el.msRequestFullscreen;
            if (typeof fn !== 'function') {
                this.fullscreenSupported = false;
                return false;
            }
            this.fullscreenSupported = true;
            this.enteringFullscreen = true;
            try {
                await fn.call(el);
                return true;
            } catch (e) {
                return false;
            } finally {
                setTimeout(() => {
                    this.enteringFullscreen = false;
                }, 400);
            }
        },

        async enterExamFullscreen() {
            await this.requestBrowserFullscreen();
            this.examStarted = true;
            this.warningModal = false;
        },

        async resumeExamFullscreen() {
            await this.requestBrowserFullscreen();
            this.warningModal = false;
        },

        init() {
            this.fullscreenSupported = Boolean(
                document.documentElement.requestFullscreen ||
                document.documentElement.webkitRequestFullscreen ||
                document.documentElement.msRequestFullscreen
            );

            // Pasang pengawas pindah tab, pindah aplikasi, dan keluar layar penuh
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    this.handleFocusViolation('pindah_tab');
                }
            });

            window.addEventListener('blur', () => {
                this.handleFocusViolation('pindah_aplikasi');
            });

            const onFsChange = () => {
                if (this.examStarted && this.fullscreenSupported && !this.enteringFullscreen && !this.isFullscreenActive()) {
                    this.handleFocusViolation('keluar_fullscreen');
                }
            };
            document.addEventListener('fullscreenchange', onFsChange);
            document.addEventListener('webkitfullscreenchange', onFsChange);

            if (this.remainingSeconds <= 0) {
                this.triggerAutoSubmitWithJitter();
                return;
            }
            this.countdownInterval = setInterval(() => {
                if (this.remainingSeconds > 0) {
                    this.remainingSeconds--;
                }
                if (this.remainingSeconds <= 0) {
                    clearInterval(this.countdownInterval);
                    this.triggerAutoSubmitWithJitter();
                }
            }, 1000);
        },

        async handleFocusViolation(reason) {
            if (!this.examStarted || this.isLocked || this.submitting || this.forceFinishedByViolation || this.enteringFullscreen) {
                return;
            }

            // Cooldown 2 detik agar 1 aksi (mis. Alt+Tab yg memicu blur + visibilitychange + fullscreenchange) hanya dihitung 1x
            const now = Date.now();
            if (now - this.lastViolationAt < 2000) {
                return;
            }
            this.lastViolationAt = now;

            if (this.dirtyQuestionId !== null) {
                await this.saveAnswerNow(this.dirtyQuestionId);
            }

            try {
                const res = await fetch(cfg.violationUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({ reason })
                });
                const json = await res.json().catch(() => ({}));

                if (typeof json.count === 'number') {
                    this.violationCount = json.count;
                } else {
                    this.violationCount++;
                }

                this.lastViolationMessage = json.message || 'Anda terdeteksi meninggalkan layar ujian.';

                if (json.force_submitted || this.violationCount > this.maxWarnings) {
                    this.isLocked = true;
                    this.confirmModal = false;
                    this.warningModal = false;
                    this.forceFinishedByViolation = true;
                    if (this.countdownInterval) clearInterval(this.countdownInterval);
                    setTimeout(() => {
                        window.location.href = json.redirect || cfg.violationRedirectUrl;
                    }, 2000);
                    return;
                }

                this.confirmModal = false;
                this.warningModal = true;
            } catch (e) {
                // Fallback lokal bila jaringan sesaat terputus
                this.violationCount++;
                this.lastViolationMessage = `Peringatan ${this.violationCount} dari ${this.maxWarnings}: Dilarang meninggalkan layar ujian!`;
                if (this.violationCount > this.maxWarnings) {
                    this.isLocked = true;
                    this.forceFinishedByViolation = true;
                    this.$refs.submitForm.submit();
                    return;
                }
                this.warningModal = true;
            }
        },

        async goTo(index) {
            if (index < 0 || index >= this.questionIds.length) return;
            if (this.dirtyQuestionId !== null && !this.isLocked) {
                await this.saveAnswerNow(this.dirtyQuestionId);
            }
            this.currentIndex = index;
        },

        async selectChoice(qid, optionLetter) {
            this.answers[String(qid)] = optionLetter;
            await this.saveAnswerNow(qid);
        },

        scheduleEssaySave(qid) {
            this.dirtyQuestionId = qid;
            this.saveState = 'saving';
            this.saveLabel = 'Mengetik...';
            if (this.debounceTimer) clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => {
                this.saveAnswerNow(qid);
            }, 1200);
        },

        async saveAnswerNow(qid) {
            if (this.debounceTimer) {
                clearTimeout(this.debounceTimer);
                this.debounceTimer = null;
            }
            this.dirtyQuestionId = null;
            const answerText = typeof this.answers[String(qid)] === 'string' ? this.answers[String(qid)] : '';
            this.saveState = 'saving';
            this.saveLabel = 'Menyimpan...';

            try {
                const res = await fetch(cfg.saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({
                        question_id: qid,
                        answer_text: answerText
                    })
                });
                const json = await res.json().catch(() => ({}));
                if (res.ok && json.ok) {
                    this.saveState = 'saved';
                    this.saveLabel = 'Tersimpan';
                } else {
                    this.saveState = 'error';
                    this.saveLabel = json.message || 'Gagal menyimpan';
                    if (res.status === 403) {
                        this.isLocked = true;
                        this.autoSubmitNotice = json.message || 'Sesi ujian telah ditutup oleh server.';
                    }
                }
            } catch (e) {
                this.saveState = 'error';
                this.saveLabel = 'Koneksi terputus, coba lagi';
            }
        },

        async openConfirmModal() {
            if (this.dirtyQuestionId !== null && !this.isLocked) {
                await this.saveAnswerNow(this.dirtyQuestionId);
            }
            this.confirmModal = true;
        },

        async confirmManualSubmit() {
            if (this.submitting) return;
            this.submitting = true;
            this.isLocked = true;
            if (this.dirtyQuestionId !== null) {
                await this.saveAnswerNow(this.dirtyQuestionId);
            }
            if (this.isFullscreenActive() && document.exitFullscreen) {
                try { await document.exitFullscreen(); } catch (e) {}
            }
            this.$refs.submitForm.submit();
        },

        triggerAutoSubmitWithJitter() {
            if (this.isLocked) return;
            this.isLocked = true;
            this.confirmModal = false;
            this.warningModal = false;

            // Jeda acak 0-60 detik (AGENTS.md §8) agar 500 siswa tidak menumbuk server pada detik yang sama
            let jitterSec = Math.floor(Math.random() * 61);
            const updateMsg = () => {
                this.autoSubmitNotice = jitterSec > 0
                    ? `Waktu ujian habis! Jawaban Anda sedang antre dikumpulkan otomatis dalam ${jitterSec} detik. Jangan tutup halaman ini...`
                    : 'Mengumpulkan jawaban Anda ke server...';
            };
            updateMsg();

            const doSubmit = async () => {
                if (this.dirtyQuestionId !== null) {
                    await this.saveAnswerNow(this.dirtyQuestionId);
                }
                try {
                    const res = await fetch(cfg.submitUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-Token': csrfToken
                        }
                    });
                    const json = await res.json().catch(() => ({}));
                    window.location.href = json.redirect || cfg.redirectUrl;
                } catch (e) {
                    this.$refs.submitForm.submit();
                }
            };

            if (jitterSec <= 0) {
                doSubmit();
                return;
            }

            const jitterTimer = setInterval(() => {
                jitterSec--;
                updateMsg();
                if (jitterSec <= 0) {
                    clearInterval(jitterTimer);
                    doSubmit();
                }
            }, 1000);
        }
    };
}
</script>
