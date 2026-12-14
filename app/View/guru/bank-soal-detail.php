<?php

/**
 * @var array $data
 *
 * Halaman "Kelola Soal" — daftar soal per mata pelajaran, kelas, dan tahun ajaran (role Guru).
 */
$questions = is_array($data['questions'] ?? null) ? $data['questions'] : [];
$totalSoal = count($questions);
$totalPG   = count(array_filter($questions, static fn ($q) => ($q['question_type'] ?? '') === 'Pilihan Ganda'));
$totalEsai = $totalSoal - $totalPG;

$subjectId   = htmlspecialchars((string) ($data['subject_id'] ?? ''));
$classroomId = htmlspecialchars((string) ($data['classroom_id'] ?? ''));
$ayId        = htmlspecialchars((string) ($data['academic_year_id'] ?? ''));

$subj = !empty($questions[0]['subject_name'])
    ? htmlspecialchars((string) $questions[0]['subject_name'])
    : '#' . htmlspecialchars((string) ($data['subject_id'] ?? '0'));

$cls = !empty($questions[0]['class_name'])
    ? htmlspecialchars((string) $questions[0]['class_name'])
    : '#' . htmlspecialchars((string) ($data['classroom_id'] ?? '0'));

$ay = htmlspecialchars((string) ($data['ay_label'] ?? ''));
?>

<!-- main start -->
<main
    class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
    x-data="{
        search: '',
        modaladd: false,
        formSoal: {
            question_type: 'Pilihan Ganda',
            question_text: '',
            option_A: '',
            option_B: '',
            option_C: '',
            option_D: '',
            option_E: '',
            correct_answer: 'A'
        },
        openAddModal() {
            this.formSoal = {
                question_type: 'Pilihan Ganda',
                question_text: '',
                option_A: '',
                option_B: '',
                option_C: '',
                option_D: '',
                option_E: '',
                correct_answer: 'A'
            };
            this.modaladd = true;
        }
    }"
    @keydown.window.escape="modaladd = false">

    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- 1. STATS CARDS (Selaras dengan Dashboard Mini bank-soal.php) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 sm:gap-6">

            <!-- CARD 1: TOTAL SOAL -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-blue-200 dark:hover:border-blue-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Total Soal</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white">
                        <?= $totalSoal ?>
                    </h3>
                    <p class="text-xs text-blue-600 dark:text-sky-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-questionnaire-line"></i>
                        <span><?= $subj ?> · Kelas <?= $cls ?></span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <i class="ri-questionnaire-line text-2xl"></i>
                </div>
            </div>

            <!-- CARD 2: PILIHAN GANDA -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-blue-200 dark:hover:border-blue-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Pilihan Ganda</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white">
                        <?= $totalPG ?>
                    </h3>
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-checkbox-circle-line"></i>
                        <span>Penilaian Otomatis</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="ri-list-check-2 text-2xl"></i>
                </div>
            </div>

            <!-- CARD 3: ESAI / PROYEK -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-blue-200 dark:hover:border-blue-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Esai / Proyek</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-amber-600 dark:text-amber-400">
                        <?= $totalEsai ?>
                    </h3>
                    <p class="text-xs text-amber-600 dark:text-amber-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-edit-box-line"></i>
                        <span>Koreksi Manual Guru</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <i class="ri-file-edit-line text-2xl"></i>
                </div>
            </div>

        </div>

        <!-- 2. CONTAINER UTAMA -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs transition-colors overflow-hidden">

            <!-- HEADER SECTION: INFO MAPEL/KELAS/TA + SEARCH + TAMBAH -->
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">

                <div class="flex items-center gap-3 w-full lg:w-auto">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                        <i class="ri-book-open-line text-2xl"></i>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 block">
                            T.A. <?= $ay !== '' ? $ay : 'Aktif' ?>
                        </span>
                        <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white">
                            Kelola Soal · <?= $subj ?> (Kelas <?= $cls ?>)
                        </h3>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto">
                    <div class="relative w-full sm:w-64">
                        <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 text-base"></i>
                        <input
                            type="text"
                            x-model="search"
                            placeholder="Cari butir soal..."
                            class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-normal" />
                    </div>

                    <button
                        type="button"
                        @click="openAddModal()"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-gradient-to-r from-blue-900 via-blue-700 to-sky-500 hover:from-blue-950 hover:via-blue-800 hover:to-sky-600 text-white text-xs sm:text-sm font-bold shadow-xs hover:shadow-md cursor-pointer transition-all active:scale-95 shrink-0">
                        <i class="ri-add-line text-base"></i>
                        <span>Tambah Soal</span>
                    </button>
                </div>

            </div>

            <!-- TABLE SECTION -->
            <div class="p-5 sm:p-6">
                <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-700/80 rounded-2xl">
                    <table class="w-full text-center border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-700/40 border-b border-slate-200/80 dark:border-slate-700/80 text-[11px] font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider">
                                <th class="px-4 py-3.5 w-16">No</th>
                                <th class="px-6 py-3.5 text-left">Pertanyaan / Soal</th>
                                <th class="px-4 py-3.5 w-28">Tipe</th>
                                <th class="px-4 py-3.5 text-left w-64">Opsi Jawaban</th>
                                <th class="px-4 py-3.5 w-24">Kunci</th>
                                <th class="px-4 py-3.5 w-44">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-xs sm:text-sm">
                            <?php if (!empty($questions)): ?>
                                <?php $no = 1; ?>
                                <?php foreach ($questions as $val): ?>
                                    <?php
                                    $qText     = (string) ($val['question_text'] ?? '');
                                    $qType     = (string) ($val['question_type'] ?? 'Tidak diketahui');
                                    $isPG      = ($qType === 'Pilihan Ganda');
                                    $kodeTipe  = $isPG ? 'PG' : $qType;
                                    $searchKey = mb_strtolower($qText . ' ' . $qType, 'UTF-8');
                                    ?>
                                    <tr
                                        class="hover:bg-slate-50/60 dark:hover:bg-slate-700/30 transition-colors"
                                        x-show="search === '' || <?= js_attr($searchKey) ?>.includes(search.toLowerCase())">

                                        <td class="px-4 py-4 font-medium text-slate-400 dark:text-slate-500">
                                            <?= $no++; ?>
                                        </td>

                                        <td class="px-6 py-4 text-left font-bold text-slate-800 dark:text-white">
                                            <span class="line-clamp-2" title="<?= htmlspecialchars($qText) ?>">
                                                <?= htmlspecialchars($qText) ?>
                                            </span>
                                        </td>

                                        <td class="px-4 py-4">
                                            <?php if ($isPG): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 border border-blue-100 dark:border-sky-900/50">
                                                    <?= htmlspecialchars($kodeTipe) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50">
                                                    <?= htmlspecialchars($kodeTipe) ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="px-4 py-4 text-left">
                                            <?php if ($isPG && !empty($val['option_a'])): ?>
                                                <ul class="space-y-1 text-xs">
                                                    <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                                                        <?php $txt = (string) ($val['option_' . strtolower($opt)] ?? ''); ?>
                                                        <?php if ($txt !== ''): ?>
                                                            <li class="flex items-start gap-1.5 text-slate-600 dark:text-slate-300">
                                                                <span class="font-bold text-slate-400 dark:text-slate-500 shrink-0"><?= $opt ?>.</span>
                                                                <span class="break-words"><?= e($txt) ?></span>
                                                            </li>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-400 dark:text-slate-500">—</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="px-4 py-4 font-medium">
                                            <?php if ($isPG && !empty($val['correct_answer'])): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50">
                                                    <?= htmlspecialchars((string) $val['correct_answer']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-400 dark:text-slate-500">—</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="px-4 py-4">
                                            <div class="flex items-center justify-center gap-1">
                                                <button
                                                    type="button"
                                                    title="Ubah soal (belum tayang)"
                                                    class="cursor-pointer px-2.5 py-1.5 rounded-xl text-slate-500 dark:text-slate-400 hover:text-blue-600 dark:hover:text-sky-400 hover:bg-blue-50 dark:hover:bg-sky-950/30 active:scale-95 transition-all flex items-center gap-1 font-semibold text-xs">
                                                    <i class="ri-pencil-line text-base"></i>
                                                    <span>Ubah</span>
                                                </button>
                                                <button
                                                    type="button"
                                                    title="Hapus soal (belum tayang)"
                                                    class="cursor-pointer px-2.5 py-1.5 rounded-xl text-slate-500 dark:text-slate-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 active:scale-95 transition-all flex items-center gap-1 font-semibold text-xs">
                                                    <i class="ri-delete-bin-line text-base"></i>
                                                    <span>Hapus</span>
                                                </button>
                                            </div>
                                        </td>

                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-4 py-12 text-slate-400 dark:text-slate-500 text-center">
                                        <i class="ri-inbox-line text-4xl block mb-2 opacity-60"></i>
                                        Belum ada soal untuk kombinasi mata pelajaran, kelas, dan tahun ajaran ini.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER INFO (Selaras dengan bank-soal.php) -->
                <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400 dark:text-slate-500">
                    <span>Menampilkan seluruh butir soal pada mata pelajaran & kelas terpilih</span>
                    <span class="font-semibold text-slate-500 dark:text-slate-400">Total <?= $totalSoal ?> Soal Terdaftar</span>
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL TAMBAH SOAL (HTML + ALPINE.JS) -->
    <div
        x-show="modaladd"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-tambah-soal-title">

        <!-- Backdrop -->
        <div
            x-show="modaladd"
            x-transition.opacity.duration.200ms
            @click="modaladd = false"
            class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>

        <!-- Dialog Wrapper -->
        <div class="relative min-h-screen flex items-center justify-center p-4 sm:p-6">
            <div
                x-show="modaladd"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                @click.stop
                class="w-full max-w-2xl bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-xl overflow-hidden">

                <!-- Modal Header -->
                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-700/60 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                            <i class="ri-file-add-line text-xl"></i>
                        </div>
                        <div>
                            <h4 id="modal-tambah-soal-title" class="text-sm sm:text-base font-bold text-slate-800 dark:text-white">
                                Tambah Butir Soal Baru
                            </h4>
                            <p class="text-xs text-slate-400 dark:text-slate-500">
                                <?= $subj ?> · Kelas <?= $cls ?> <?= $ay !== '' ? '· T.A. ' . $ay : '' ?>
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="modaladd = false"
                        aria-label="Tutup modal"
                        class="w-9 h-9 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60 flex items-center justify-center cursor-pointer transition-colors">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <!-- Modal Form -->
                <form
                    action="<?= e(base_url('/guru/bank-soal/store')) ?>"
                    method="POST"
                    class="p-5 sm:p-6 space-y-5 max-h-[80vh] overflow-y-auto">
                    <?= csrf_field() ?>

                    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
                    <input type="hidden" name="class_id" value="<?= $classroomId ?>">
                    <input type="hidden" name="academic_year_id" value="<?= $ayId ?>">

                    <!-- Tipe Soal -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                            Tipe Soal
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                @click="formSoal.question_type = 'Pilihan Ganda'"
                                :class="formSoal.question_type === 'Pilihan Ganda'
                                    ? 'border-blue-500 bg-blue-50/70 dark:bg-sky-950/40 text-blue-700 dark:text-sky-300'
                                    : 'border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/40 text-slate-600 dark:text-slate-300'"
                                class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition-all">
                                <input
                                    type="radio"
                                    name="question_type"
                                    value="Pilihan Ganda"
                                    x-model="formSoal.question_type"
                                    class="text-blue-600 focus:ring-blue-500">
                                <div>
                                    <span class="block text-xs sm:text-sm font-bold">Pilihan Ganda</span>
                                    <span class="block text-[11px] opacity-80">Opsi A–E & kunci jawaban</span>
                                </div>
                            </label>

                            <label
                                @click="formSoal.question_type = 'Esai'"
                                :class="formSoal.question_type === 'Esai'
                                    ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300'
                                    : 'border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/40 text-slate-600 dark:text-slate-300'"
                                class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition-all">
                                <input
                                    type="radio"
                                    name="question_type"
                                    value="Esai"
                                    x-model="formSoal.question_type"
                                    class="text-amber-600 focus:ring-amber-500">
                                <div>
                                    <span class="block text-xs sm:text-sm font-bold">Esai / Proyek</span>
                                    <span class="block text-[11px] opacity-80">Jawaban uraian / penilaian manual</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Teks Pertanyaan -->
                    <div>
                        <label for="question_text" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                            Pertanyaan / Butir Soal <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            id="question_text"
                            name="question_text"
                            rows="3"
                            required
                            x-model="formSoal.question_text"
                            placeholder="Tuliskan pertanyaan atau instruksi soal di sini..."
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"></textarea>
                    </div>

                    <!-- Blok Opsi & Kunci Jawaban (Khusus Pilihan Ganda) -->
                    <div
                        x-show="formSoal.question_type === 'Pilihan Ganda'"
                        x-transition.opacity.duration.150ms
                        class="space-y-4 pt-1 border-t border-slate-100 dark:border-slate-700/60">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-3">
                            <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                                <?php $isRequired = in_array($opt, ['A', 'B', 'C', 'D'], true); ?>
                                <div class="<?= $opt === 'E' ? 'sm:col-span-2' : '' ?>">
                                    <label
                                        for="option_<?= $opt ?>"
                                        class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">
                                        Opsi <?= $opt ?> <?= $isRequired ? '<span class="text-red-500">*</span>' : '<span class="text-slate-400 font-normal">(Opsional)</span>' ?>
                                    </label>
                                    <input
                                        type="text"
                                        id="option_<?= $opt ?>"
                                        name="option_<?= $opt ?>"
                                        :required="formSoal.question_type === 'Pilihan Ganda' && <?= $isRequired ? 'true' : 'false' ?>"
                                        x-model="formSoal.option_<?= $opt ?>"
                                        placeholder="Isi pilihan jawaban <?= $opt ?>..."
                                        class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" />
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Kunci Jawaban -->
                        <div class="sm:w-1/2">
                            <label for="correct_answer" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                                Kunci Jawaban Benar <span class="text-red-500">*</span>
                            </label>
                            <select
                                id="correct_answer"
                                name="correct_answer"
                                x-model="formSoal.correct_answer"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer">
                                <option value="A">Opsi A</option>
                                <option value="B">Opsi B</option>
                                <option value="C">Opsi C</option>
                                <option value="D">Opsi D</option>
                                <option value="E">Opsi E</option>
                            </select>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-700/60 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="modaladd = false"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs sm:text-sm font-semibold cursor-pointer transition-all">
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-gradient-to-r from-blue-900 via-blue-700 to-sky-500 hover:from-blue-950 hover:via-blue-800 hover:to-sky-600 text-white text-xs sm:text-sm font-bold shadow-xs hover:shadow-md cursor-pointer transition-all active:scale-95">
                            <i class="ri-save-line text-base"></i>
                            <span>Simpan Soal</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</main>
<!-- main end -->