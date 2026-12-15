<?php

/**
 * @var array $data
 *
 * Halaman "Kelola Soal" — daftar soal per mata pelajaran, kelas, dan tahun ajaran (role Guru).
 */
$questions = is_array($data['questions'] ?? null) ? $data['questions'] : [];
$stats = is_array($data['stats'] ?? null) ? $data['stats'] : null;
$totalSoal = $stats !== null ? (int) ($stats['total'] ?? 0) : count($questions);
$totalPG   = $stats !== null ? (int) ($stats['pg'] ?? 0) : count(array_filter($questions, static fn ($q) => ($q['question_type'] ?? '') === 'Pilihan Ganda'));
$totalNonPG = $stats !== null ? (int) ($stats['non_pg'] ?? 0) : ($totalSoal - $totalPG);

$subjectId   = (int) ($data['subject_id'] ?? 0);
$classroomId = (int) ($data['classroom_id'] ?? 0);
$ayId        = (int) ($data['academic_year_id'] ?? 0);

$subjName = !empty($stats['subject_name']) ? (string) $stats['subject_name'] : (string) ($questions[0]['subject_name'] ?? '');
$subj = $subjName !== '' ? e($subjName) : '#' . $subjectId;

$clsName = !empty($stats['class_name']) ? (string) $stats['class_name'] : (string) ($questions[0]['class_name'] ?? '');
$cls = $clsName !== '' ? e($clsName) : '#' . $classroomId;

$ay = e((string) ($data['ay_label'] ?? ''));
?>

<!-- main start -->
<main
    class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
    x-data="{
        search: '',
        filterType: '',
        modaladd: false,
        modaledit: false,
        modaldel: false,
        formSoal: {
            id: '',
            question_type: 'Pilihan Ganda',
            question_text: '',
            option_A: '',
            option_B: '',
            option_C: '',
            option_D: '',
            option_E: '',
            correct_answer: 'A'
        },
        delTarget: { id: '', question_text: '' },
        openAddModal() {
            this.formSoal = {
                id: '',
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
        },
        openEditModal(item) {
            this.formSoal = {
                id: item.id,
                question_type: item.question_type || 'Pilihan Ganda',
                question_text: item.question_text || '',
                option_A: item.option_a || '',
                option_B: item.option_b || '',
                option_C: item.option_c || '',
                option_D: item.option_d || '',
                option_E: item.option_e || '',
                correct_answer: item.correct_answer || 'A'
            };
            this.modaledit = true;
        }
    }"
    @keydown.window.escape="modaladd = false; modaledit = false; modaldel = false">

    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- 1. STATS CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 sm:gap-6">

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-blue-200 dark:hover:border-blue-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Total Soal</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white"><?= $totalSoal ?></h3>
                    <p class="text-xs text-blue-600 dark:text-sky-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-questionnaire-line"></i>
                        <span><?= $subj ?> · Kelas <?= $cls ?></span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <i class="ri-questionnaire-line text-2xl"></i>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-blue-200 dark:hover:border-blue-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Pilihan Ganda</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white"><?= $totalPG ?></h3>
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold mt-2 flex items-center gap-1">
                        <i class="ri-checkbox-circle-line"></i>
                        <span>Penilaian Otomatis</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="ri-list-check-2 text-2xl"></i>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 sm:p-6 flex items-center justify-between shadow-xs transition-colors hover:border-blue-200 dark:hover:border-blue-900/50">
                <div>
                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider block mb-1">Esai / Portofolio / Proyek</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-amber-600 dark:text-amber-400"><?= $totalNonPG ?></h3>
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

            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">

                <div class="flex items-center gap-3 w-full lg:w-auto">
                    <a href="<?= e(base_url('/guru/bank-soal/ay/' . $ayId)) ?>"
                       title="Kembali ke Bank Soal"
                       class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 hover:bg-blue-50 hover:text-blue-600 flex items-center justify-center shrink-0 transition-colors">
                        <i class="ri-arrow-left-line text-lg"></i>
                    </a>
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
                    <form method="GET" action="<?= e(base_url("/guru/bank-soal/subject/{$subjectId}/class/{$classroomId}/ay/{$ayId}")) ?>" class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                        <select name="type" onchange="this.form.submit()" class="w-full sm:w-40 px-3 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <option value="" <?= ($data['filter_type'] ?? '') === '' ? 'selected' : '' ?>>Semua Tipe</option>
                            <option value="Pilihan Ganda" <?= ($data['filter_type'] ?? '') === 'Pilihan Ganda' ? 'selected' : '' ?>>Pilihan Ganda</option>
                            <option value="Esai" <?= ($data['filter_type'] ?? '') === 'Esai' ? 'selected' : '' ?>>Esai</option>
                            <option value="Portofolio" <?= ($data['filter_type'] ?? '') === 'Portofolio' ? 'selected' : '' ?>>Portofolio</option>
                            <option value="Proyek" <?= ($data['filter_type'] ?? '') === 'Proyek' ? 'selected' : '' ?>>Proyek</option>
                        </select>

                        <div class="relative w-full sm:w-52">
                            <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 text-base"></i>
                            <input
                                type="text"
                                name="q"
                                value="<?= e($data['search'] ?? '') ?>"
                                placeholder="Cari butir soal..."
                                class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-normal" />
                        </div>

                        <button type="submit" class="w-full sm:w-auto px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 text-xs font-bold cursor-pointer shrink-0">
                            Cari
                        </button>
                    </form>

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
                            <tr class="bg-slate-50/80 dark:bg-slate-700/40 border-b border-slate-200/80 dark:border-slate-700/80 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="px-4 py-3.5 w-14">No</th>
                                <th class="px-6 py-3.5 text-left">Pertanyaan / Soal</th>
                                <th class="px-4 py-3.5 w-28">Tipe</th>
                                <th class="px-4 py-3.5 text-left w-64">Opsi Jawaban</th>
                                <th class="px-4 py-3.5 w-20">Kunci</th>
                                <th class="px-4 py-3.5 w-56">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-xs sm:text-sm">
                            <?php if (!empty($questions)): ?>
                                <?php $no = ((int) ($data['pagination']['offset'] ?? 0)) + 1; ?>
                                <?php foreach ($questions as $val): ?>
                                    <?php
                                    $qText     = (string) ($val['question_text'] ?? '');
                                    $qType     = (string) ($val['question_type'] ?? 'Tidak diketahui');
                                    $isPG      = ($qType === 'Pilihan Ganda');
                                    $isLocked  = !empty($val['is_locked']);
                                    $kodeTipe  = $isPG ? 'PG' : $qType;
                                    $itemPayload = [
                                        'id' => (string) $val['id'],
                                        'question_type' => $qType,
                                        'question_text' => $qText,
                                        'option_a' => (string) ($val['option_a'] ?? ''),
                                        'option_b' => (string) ($val['option_b'] ?? ''),
                                        'option_c' => (string) ($val['option_c'] ?? ''),
                                        'option_d' => (string) ($val['option_d'] ?? ''),
                                        'option_e' => (string) ($val['option_e'] ?? ''),
                                        'correct_answer' => (string) ($val['correct_answer'] ?? 'A'),
                                    ];
                                    ?>
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-700/30 transition-colors">

                                        <td class="px-4 py-4 font-medium text-slate-400 dark:text-slate-500">
                                            <?= $no++; ?>
                                        </td>

                                        <td class="px-6 py-4 text-left font-bold text-slate-800 dark:text-white">
                                            <span class="line-clamp-3 break-words" title="<?= e($qText) ?>">
                                                <?= e($qText) ?>
                                            </span>
                                            <?php if ($isLocked): ?>
                                                <span class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300">
                                                    <i class="ri-lock-line"></i> Terkunci (dipakai di ujian)
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="px-4 py-4">
                                            <?php if ($isPG): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 border border-blue-100 dark:border-sky-900/50">
                                                    <?= e($kodeTipe) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50">
                                                    <?= e($kodeTipe) ?>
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
                                                    <?= e((string) $val['correct_answer']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-xs text-slate-400 dark:text-slate-500">—</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="px-4 py-4">
                                            <div class="flex items-center justify-center gap-1 flex-wrap">
                                                <?php if (!$isLocked): ?>
                                                    <button
                                                        type="button"
                                                        @click="openEditModal(<?= js_attr($itemPayload) ?>)"
                                                        title="Ubah soal"
                                                        class="cursor-pointer px-2.5 py-1.5 rounded-xl text-slate-500 dark:text-slate-400 hover:text-amber-600 dark:hover:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/30 active:scale-95 transition-all flex items-center gap-1 font-semibold text-xs">
                                                        <i class="ri-pencil-line text-base"></i>
                                                        <span>Ubah</span>
                                                    </button>
                                                <?php else: ?>
                                                    <button
                                                        type="button"
                                                        disabled
                                                        title="Soal terkunci, gunakan tombol Salin untuk membuat versi baru"
                                                        class="cursor-not-allowed opacity-40 px-2.5 py-1.5 rounded-xl text-slate-400 flex items-center gap-1 font-semibold text-xs">
                                                        <i class="ri-lock-line text-base"></i>
                                                        <span>Terkunci</span>
                                                    </button>
                                                <?php endif; ?>

                                                <form action="<?= e(base_url('/guru/bank-soal/duplicate/' . (int) $val['id'])) ?>" method="POST" class="inline">
                                                    <?= csrf_field() ?>
                                                    <button
                                                        type="submit"
                                                        title="Salin sebagai soal baru"
                                                        class="cursor-pointer px-2.5 py-1.5 rounded-xl text-slate-500 dark:text-slate-400 hover:text-blue-600 dark:hover:text-sky-400 hover:bg-blue-50 dark:hover:bg-sky-950/30 active:scale-95 transition-all flex items-center gap-1 font-semibold text-xs">
                                                        <i class="ri-file-copy-line text-base"></i>
                                                        <span>Salin</span>
                                                    </button>
                                                </form>

                                                <?php if (!$isLocked): ?>
                                                    <button
                                                        type="button"
                                                        @click="delTarget = <?= js_attr(['id' => (string) $val['id'], 'question_text' => mb_substr($qText, 0, 80, 'UTF-8')]) ?>; modaldel = true"
                                                        title="Hapus soal"
                                                        class="cursor-pointer px-2.5 py-1.5 rounded-xl text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 active:scale-95 transition-all flex items-center gap-1 font-semibold text-xs">
                                                        <i class="ri-delete-bin-line text-base"></i>
                                                        <span>Hapus</span>
                                                    </button>
                                                <?php endif; ?>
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

                <?php \App\Core\View::render('layouts/pagination', ['pagination' => $data['pagination'] ?? null]); ?>

                <div class="mt-3 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400 dark:text-slate-500">
                    <span>Soal yang sudah dipakai pada asesmen Publish terkunci otomatis — gunakan tombol Salin untuk membuat versi baru.</span>
                    <span class="font-semibold text-slate-500 dark:text-slate-400">Total <?= $totalSoal ?> Soal Terdaftar</span>
                </div>
            </div>

        </div>

    </div>

    <!-- MODAL TAMBAH & EDIT SOAL -->
    <?php foreach (['add' => ['show' => 'modaladd', 'title' => 'Tambah Butir Soal Baru', 'btn' => 'Simpan Soal'], 'edit' => ['show' => 'modaledit', 'title' => 'Ubah Butir Soal', 'btn' => 'Perbarui Soal']] as $mode => $cfg): ?>
    <div
        x-show="<?= $cfg['show'] ?>"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true">

        <div x-show="<?= $cfg['show'] ?>" x-transition.opacity.duration.200ms @click="<?= $cfg['show'] ?> = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>

        <div class="relative min-h-screen flex items-center justify-center p-4 sm:p-6">
            <div x-show="<?= $cfg['show'] ?>" x-transition @click.stop class="w-full max-w-2xl bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-xl overflow-hidden">

                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-700/60 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                            <i class="<?= $mode === 'add' ? 'ri-file-add-line' : 'ri-pencil-line' ?> text-xl"></i>
                        </div>
                        <div>
                            <h4 class="text-sm sm:text-base font-bold text-slate-800 dark:text-white"><?= $cfg['title'] ?></h4>
                            <p class="text-xs text-slate-400 dark:text-slate-500"><?= $subj ?> · Kelas <?= $cls ?> <?= $ay !== '' ? '· T.A. ' . $ay : '' ?></p>
                        </div>
                    </div>
                    <button type="button" @click="<?= $cfg['show'] ?> = false" class="w-9 h-9 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700/60 flex items-center justify-center cursor-pointer">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <form
                    <?= $mode === 'add' ? 'action="' . e(base_url('/guru/bank-soal/store')) . '"' : ':action="\'' . e(base_url('/guru/bank-soal/update')) . '/\' + formSoal.id"' ?>
                    method="POST"
                    class="p-5 sm:p-6 space-y-5 max-h-[80vh] overflow-y-auto">
                    <?= csrf_field() ?>

                    <input type="hidden" name="subject_id" value="<?= $subjectId ?>">
                    <input type="hidden" name="class_id" value="<?= $classroomId ?>">
                    <input type="hidden" name="academic_year_id" value="<?= $ayId ?>">

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Tipe Soal</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <?php foreach (['Pilihan Ganda', 'Esai', 'Portofolio', 'Proyek'] as $qTypeOpt): ?>
                                <label
                                    @click="formSoal.question_type = '<?= $qTypeOpt ?>'"
                                    :class="formSoal.question_type === '<?= $qTypeOpt ?>'
                                        ? 'border-blue-500 bg-blue-50/70 dark:bg-sky-950/40 text-blue-700 dark:text-sky-300'
                                        : 'border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/40 text-slate-600 dark:text-slate-300'"
                                    class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer transition-all text-xs font-bold">
                                    <input type="radio" name="question_type" value="<?= $qTypeOpt ?>" x-model="formSoal.question_type" class="text-blue-600">
                                    <span><?= $qTypeOpt ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                            Pertanyaan / Butir Soal <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            name="question_text"
                            rows="3"
                            required
                            x-model="formSoal.question_text"
                            placeholder="Tuliskan pertanyaan atau instruksi soal di sini..."
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20"></textarea>
                    </div>

                    <div x-show="formSoal.question_type === 'Pilihan Ganda'" x-transition class="space-y-4 pt-1 border-t border-slate-100 dark:border-slate-700/60">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-3">
                            <?php foreach (['A', 'B', 'C', 'D', 'E'] as $opt): ?>
                                <?php $isRequired = in_array($opt, ['A', 'B', 'C', 'D'], true); ?>
                                <div class="<?= $opt === 'E' ? 'sm:col-span-2' : '' ?>">
                                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1.5">
                                        Opsi <?= $opt ?> <?= $isRequired ? '<span class="text-red-500">*</span>' : '<span class="text-slate-400 font-normal">(Opsional)</span>' ?>
                                    </label>
                                    <input
                                        type="text"
                                        name="option_<?= $opt ?>"
                                        :required="formSoal.question_type === 'Pilihan Ganda' && <?= $isRequired ? 'true' : 'false' ?>"
                                        x-model="formSoal.option_<?= $opt ?>"
                                        placeholder="Isi pilihan jawaban <?= $opt ?>..."
                                        class="w-full px-3.5 py-2 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20" />
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="sm:w-1/2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                                Kunci Jawaban Benar <span class="text-red-500">*</span>
                            </label>
                            <select name="correct_answer" x-model="formSoal.correct_answer" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <option value="A">Opsi A</option>
                                <option value="B">Opsi B</option>
                                <option value="C">Opsi C</option>
                                <option value="D">Opsi D</option>
                                <option value="E">Opsi E</option>
                            </select>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-700/60 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5">
                        <button type="button" @click="<?= $cfg['show'] ?> = false" class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-slate-600 dark:text-slate-200 text-xs sm:text-sm font-semibold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl bg-gradient-to-r from-blue-900 via-blue-700 to-sky-500 hover:from-blue-950 hover:via-blue-800 hover:to-sky-600 text-white text-xs sm:text-sm font-bold shadow-xs cursor-pointer">
                            <i class="ri-save-line text-base"></i>
                            <span><?= $cfg['btn'] ?></span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- MODAL HAPUS SOAL -->
    <div x-show="modaldel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 sm:p-8 max-w-md w-full shadow-xl border border-slate-100 dark:border-slate-700/80" @click.away="modaldel = false">
            <div class="text-center mb-6">
                <div class="w-12 h-12 bg-rose-50 dark:bg-rose-950/40 text-rose-500 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="ri-delete-bin-line text-2xl"></i>
                </div>
                <h6 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white mb-2">Hapus Butir Soal?</h6>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 line-clamp-2" x-text="delTarget.question_text"></p>
            </div>
            <div class="flex items-center gap-3">
                <form :action="'<?= e(base_url('/guru/bank-soal/delete')) ?>/' + delTarget.id" method="POST" class="flex-1">
                    <?= csrf_field() ?>
                    <button type="submit" class="w-full font-bold cursor-pointer bg-gradient-to-r from-rose-600 to-red-500 text-white py-2.5 px-4 rounded-xl text-xs sm:text-sm">
                        Ya, Hapus
                    </button>
                </form>
                <button type="button" @click="modaldel = false" class="flex-1 font-bold cursor-pointer bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 py-2.5 px-4 rounded-xl text-xs sm:text-sm">
                    Batal
                </button>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
