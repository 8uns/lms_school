<?php

/** @var array $data */
$assessments = is_array($data['assessments'] ?? null) ? $data['assessments'] : [];
$assignments = is_array($data['assignments'] ?? null) ? $data['assignments'] : [];
$academicYears = is_array($data['academic_years'] ?? null) ? $data['academic_years'] : [];
$activeYearId = (int) ($data['active_year_id'] ?? 0);
$selectedAyId = (int) ($data['selected_ay_id'] ?? $activeYearId);
$isActiveSemester = (bool) ($data['is_active_semester'] ?? true);
$scope = (string) ($data['scope'] ?? 'all');
$stats = is_array($data['assessment_stats'] ?? null) ? $data['assessment_stats'] : null;
$totalAsesmen = $stats !== null ? (int) ($stats['total'] ?? 0) : count($assessments);
$totalPublish = $stats !== null ? (int) ($stats['publish'] ?? 0) : count(array_filter($assessments, static fn ($a) => ($a['status'] ?? '') === 'Publish'));
$totalDraft = $stats !== null ? (int) ($stats['draft'] ?? 0) : ($totalAsesmen - $totalPublish);

$buildScopeUrl = static function (string $targetScope) use ($selectedAyId, $data): string {
    $params = [];
    if ($selectedAyId > 0) {
        $params['ay'] = (string) $selectedAyId;
    }
    if ($targetScope !== 'all') {
        $params['scope'] = $targetScope;
    }
    if (!empty($data['filter_status'])) {
        $params['status'] = (string) $data['filter_status'];
    }
    if (!empty($data['search'])) {
        $params['q'] = (string) $data['search'];
    }
    $url = base_url('/guru/daftar-asesmen');
    return empty($params) ? $url : $url . '?' . http_build_query($params);
};
?>

<!-- main start -->
<main
    class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
    x-data="{
        search: '',
        filterStatus: '',
        modaladd: false,
        modaledit: false,
        modaldel: false,
        editData: { id: '', title: '', assessment_type: 'Formatif', start_time: '', duration_minutes: 60 },
        delData: { id: '', title: '' },
        openEdit(item) {
            this.editData = {
                id: item.id,
                title: item.title,
                assessment_type: item.assessment_type || 'Formatif',
                start_time: (item.start_time || '').replace(' ', 'T').slice(0, 16),
                duration_minutes: item.duration_minutes || 60
            };
            this.modaledit = true;
        }
    }"
    @keydown.window.escape="modaladd = false; modaledit = false; modaldel = false">

    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- STATS CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 flex items-center justify-between shadow-xs">
                <div>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Asesmen</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white mt-1"><?= $totalAsesmen ?></h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center">
                    <i class="ri-file-list-3-line text-2xl"></i>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 flex items-center justify-between shadow-xs">
                <div>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Sudah Publish</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1"><?= $totalPublish ?></h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <i class="ri-checkbox-circle-line text-2xl"></i>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 flex items-center justify-between shadow-xs">
                <div>
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Draft</span>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-amber-600 dark:text-amber-400 mt-1"><?= $totalDraft ?></h3>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <i class="ri-draft-line text-2xl"></i>
                </div>
            </div>
        </div>

        <!-- HEADER & FILTER -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-700/60 flex flex-col xl:flex-row items-start xl:items-center justify-between gap-4">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full xl:w-auto">
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white">
                            Daftar Asesmen <?= $isActiveSemester ? 'Semester Aktif' : '(Riwayat Semester)' ?>
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">
                            Zona waktu server: WIT (UTC+9) · Urutan prioritas berlangsung &amp; draft terbaru
                        </p>
                    </div>
                    <?php if (!empty($academicYears)): ?>
                        <select onchange="window.location.href = this.value"
                                aria-label="Pilih Tahun Ajaran dan Semester"
                                class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <?php foreach ($academicYears as $ay): ?>
                                <?php
                                $ayId = (int) $ay['id'];
                                $ayUrl = base_url('/guru/daftar-asesmen') . '?' . http_build_query(['ay' => (string) $ayId]);
                                $ayLabel = ($ay['year_name'] ?? '-') . ' - ' . ($ay['semester'] ?? '-') . ($ayId === $activeYearId ? ' (Aktif)' : ' (Riwayat)');
                                ?>
                                <option value="<?= e($ayUrl) ?>" <?= $selectedAyId === $ayId ? 'selected' : '' ?>>
                                    T.A. <?= e($ayLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>
                <div class="flex flex-col sm:flex-row items-center gap-3 w-full xl:w-auto">
                    <form method="GET" action="<?= e(base_url('/guru/daftar-asesmen')) ?>" class="flex flex-col sm:flex-row items-center gap-2 w-full sm:w-auto">
                        <?php if ($selectedAyId > 0): ?>
                            <input type="hidden" name="ay" value="<?= $selectedAyId ?>">
                        <?php endif; ?>
                        <?php if ($scope !== 'all'): ?>
                            <input type="hidden" name="scope" value="<?= e($scope) ?>">
                        <?php endif; ?>
                        <select name="status" onchange="this.form.submit()" class="w-full sm:w-36 px-3 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200">
                            <option value="" <?= ($data['filter_status'] ?? '') === '' ? 'selected' : '' ?>>Semua Status</option>
                            <option value="Draft" <?= ($data['filter_status'] ?? '') === 'Draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="Publish" <?= ($data['filter_status'] ?? '') === 'Publish' ? 'selected' : '' ?>>Publish</option>
                        </select>
                        <div class="relative w-full sm:w-52">
                            <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="q" value="<?= e($data['search'] ?? '') ?>" placeholder="Cari asesmen..." class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        </div>
                        <button type="submit" class="w-full sm:w-auto px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 text-xs font-bold cursor-pointer shrink-0">
                            Cari
                        </button>
                    </form>
                    <button type="button" @click="modaladd = true" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-blue-900 via-blue-700 to-sky-500 hover:from-blue-950 hover:via-blue-800 hover:to-sky-600 text-white text-xs sm:text-sm font-bold shadow-xs cursor-pointer shrink-0">
                        <i class="ri-add-line text-base"></i>
                        <span>Buat Asesmen</span>
                    </button>
                </div>
            </div>

            <!-- Bar Tab Filter Rentang Waktu -->
            <div class="px-5 sm:px-6 pt-4 pb-1 flex flex-wrap items-center justify-between gap-2">
                <div class="inline-flex flex-wrap items-center gap-1.5">
                    <?php
                    $scopeTabs = [
                        'all' => ['label' => 'Semua', 'icon' => 'ri-list-unordered', 'count' => (int) ($stats['total'] ?? 0)],
                        'ongoing' => ['label' => 'Sedang Berlangsung', 'icon' => 'ri-live-line', 'count' => (int) ($stats['ongoing'] ?? 0)],
                        'today' => ['label' => 'Hari Ini', 'icon' => 'ri-calendar-check-line', 'count' => (int) ($stats['today'] ?? 0)],
                        'upcoming' => ['label' => 'Akan Datang', 'icon' => 'ri-calendar-schedule-line', 'count' => (int) ($stats['upcoming'] ?? 0)],
                        'past' => ['label' => 'Selesai', 'icon' => 'ri-checkbox-multiple-line', 'count' => (int) ($stats['past'] ?? 0)],
                    ];
                    ?>
                    <?php foreach ($scopeTabs as $sKey => $sTab): ?>
                        <?php $isAct = ($scope === $sKey); ?>
                        <a href="<?= e($buildScopeUrl($sKey)) ?>"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors border <?= $isAct
                               ? 'bg-blue-600 text-white border-blue-600 shadow-2xs'
                               : 'bg-slate-50 dark:bg-slate-700/40 text-slate-600 dark:text-slate-300 border-slate-200/80 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700' ?>">
                            <i class="<?= e($sTab['icon']) ?>"></i>
                            <span><?= e($sTab['label']) ?></span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] <?= $isAct ? 'bg-white/20 text-white' : 'bg-slate-200/70 dark:bg-slate-600 text-slate-600 dark:text-slate-200' ?>">
                                <?= $sTab['count'] ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if (!$isActiveSemester): ?>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                        <i class="ri-history-line"></i> Riwayat Semester Sebelumnya
                    </span>
                <?php endif; ?>
            </div>

            <div class="p-5 sm:p-6 space-y-4">
                <?php if (empty($assessments)): ?>
                    <div class="text-center py-12 text-slate-400 dark:text-slate-500">
                        <i class="ri-inbox-line text-4xl block mb-2 opacity-60"></i>
                        <p class="text-sm font-medium">Belum ada asesmen dibuat pada semester aktif.</p>
                        <p class="text-xs mt-1">Klik tombol "Buat Asesmen" untuk menjadwalkan ujian baru.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($assessments as $a): ?>
                        <?php
                        $isDraft = ($a['status'] ?? 'Draft') === 'Draft';
                        ?>
                        <div class="bg-slate-50/60 dark:bg-slate-700/30 rounded-2xl border border-slate-200/70 dark:border-slate-700 p-5 transition-all hover:border-blue-300 dark:hover:border-sky-700">
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $isDraft ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' ?>">
                                            <?= e($a['status']) ?>
                                        </span>
                                        <?php if (!empty($a['is_ongoing'])): ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300">
                                                <span class="w-1.5 h-1.5 rounded-full bg-current animate-ping"></span>
                                                Berlangsung
                                            </span>
                                        <?php endif; ?>
                                        <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400">
                                            <?= e($a['category']) ?>
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-200/70 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                            <?= e($a['assessment_type']) ?>
                                        </span>
                                    </div>
                                    <h5 class="text-base font-bold text-slate-800 dark:text-white"><?= e($a['title']) ?></h5>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        <?= e($a['subject_name']) ?> · Kelas <strong><?= e($a['class_name']) ?></strong>
                                        · <strong><?= (int) $a['item_count'] ?></strong> soal
                                        · <strong><?= (int) $a['duration_minutes'] ?></strong> menit
                                    </p>
                                    <p class="text-xs text-slate-400 dark:text-slate-400">
                                        <i class="ri-calendar-schedule-line"></i>
                                        Mulai: <span class="font-semibold text-slate-600 dark:text-slate-300"><?= e($a['start_time'] ?? '-') ?></span>
                                        — Selesai: <span class="font-semibold text-slate-600 dark:text-slate-300"><?= e($a['end_time'] ?? '-') ?> WIT</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2 flex-wrap shrink-0">
                                    <a href="<?= e(base_url('/guru/daftar-asesmen/soal/' . (int) $a['id'])) ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 inline-flex items-center gap-1.5 shadow-xs">
                                        <i class="ri-list-check-2"></i>
                                        <span><?= $isDraft ? 'Kelola Soal & Publish' : 'Lihat Soal' ?></span>
                                    </a>

                                    <?php if ($isDraft): ?>
                                        <button type="button" @click="openEdit(<?= js_attr(['id' => (string) $a['id'], 'title' => (string) $a['title'], 'assessment_type' => (string) $a['assessment_type'], 'start_time' => (string) $a['start_time'], 'duration_minutes' => (int) $a['duration_minutes']]) ?>)" class="px-3 py-2 rounded-xl text-xs font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 cursor-pointer inline-flex items-center gap-1">
                                            <i class="ri-edit-line"></i> Ubah
                                        </button>
                                        <button type="button" @click="delData = <?= js_attr(['id' => (string) $a['id'], 'title' => (string) $a['title']]) ?>; modaldel = true" class="px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 cursor-pointer inline-flex items-center gap-1">
                                            <i class="ri-delete-bin-line"></i> Hapus
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= e(base_url('/guru/monitoring-ujian/' . (int) $a['id'])) ?>" class="px-3 py-2 rounded-xl text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 inline-flex items-center gap-1">
                                            <i class="ri-live-line"></i> Monitoring (<?= (int) $a['submission_count'] ?>)
                                        </a>
                                        <a href="<?= e(base_url('/guru/daftar-nilai/' . (int) $a['id'])) ?>" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 bg-slate-200/70 dark:bg-slate-700 hover:bg-slate-200 inline-flex items-center gap-1">
                                            <i class="ri-file-chart-line"></i> Nilai
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php \App\Core\View::render('layouts/pagination', ['pagination' => $data['pagination'] ?? null]); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- MODAL BUAT ASESMEN -->
    <div x-show="modaladd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs overflow-y-auto">
        <form action="<?= e(base_url('/guru/daftar-asesmen/store')) ?>" method="POST" class="w-full max-w-lg" @click.away="modaladd = false">
            <?= csrf_field() ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl border border-slate-100 dark:border-slate-700">
                <div class="flex justify-between items-center pb-4 border-b border-slate-100 dark:border-slate-700 mb-5">
                    <h6 class="font-bold text-base sm:text-lg text-slate-800 dark:text-white">Buat Asesmen Baru</h6>
                    <button type="button" @click="modaladd = false" class="p-2 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-400 hover:text-slate-600 cursor-pointer"><i class="ri-close-line text-lg"></i></button>
                </div>

                <div class="space-y-4 mb-6">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Penugasan (Mapel &amp; Kelas)</label>
                        <select required name="teacher_assignment_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                            <option value="">-- Pilih Mapel &amp; Kelas --</option>
                            <?php foreach ($assignments as $asg): ?>
                                <option value="<?= (int) $asg['id'] ?>"><?= e($asg['subject_name'] . ' — Kelas ' . $asg['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Judul Asesmen</label>
                        <input required type="text" name="title" placeholder="Contoh: Ulangan Harian Bab 1" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Tipe Asesmen</label>
                            <select required name="assessment_type" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                                <option value="Awal">Awal</option>
                                <option value="Formatif" selected>Formatif</option>
                                <option value="Sumatif">Sumatif</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Kategori Soal</label>
                            <select required name="category" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                                <option value="Pilihan Ganda">Pilihan Ganda</option>
                                <option value="Esai">Esai</option>
                                <option value="Portofolio">Portofolio</option>
                                <option value="Proyek">Proyek</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Waktu Mulai (WIT)</label>
                            <input required type="datetime-local" name="start_time" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Durasi (Menit)</label>
                            <input required type="number" min="1" max="1440" value="60" name="duration_minutes" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-900 via-blue-700 to-sky-500 text-white font-bold text-sm cursor-pointer">
                    Simpan Draft &amp; Pilih Soal
                </button>
            </div>
        </form>
    </div>

    <!-- MODAL EDIT DRAFT ASESMEN -->
    <div x-show="modaledit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <form :action="'<?= e(base_url('/guru/daftar-asesmen/update')) ?>/' + editData.id" method="POST" class="w-full max-w-lg" @click.away="modaledit = false">
            <?= csrf_field() ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl border border-slate-100 dark:border-slate-700">
                <div class="flex justify-between items-center pb-4 border-b border-slate-100 dark:border-slate-700 mb-5">
                    <h6 class="font-bold text-base sm:text-lg text-slate-800 dark:text-white">Ubah Draft Asesmen</h6>
                    <button type="button" @click="modaledit = false" class="p-2 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-400 cursor-pointer"><i class="ri-close-line text-lg"></i></button>
                </div>
                <div class="space-y-4 mb-6">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Judul Asesmen</label>
                        <input required type="text" name="title" x-model="editData.title" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Tipe Asesmen</label>
                        <select required name="assessment_type" x-model="editData.assessment_type" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                            <option value="Awal">Awal</option>
                            <option value="Formatif">Formatif</option>
                            <option value="Sumatif">Sumatif</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Waktu Mulai (WIT)</label>
                            <input required type="datetime-local" name="start_time" x-model="editData.start_time" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Durasi (Menit)</label>
                            <input required type="number" min="1" max="1440" name="duration_minutes" x-model="editData.duration_minutes" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 text-sm text-slate-800 dark:text-slate-100">
                        </div>
                    </div>
                </div>
                <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-500 text-white font-bold text-sm cursor-pointer">
                    Perbarui Draft
                </button>
            </div>
        </form>
    </div>

    <!-- MODAL HAPUS DRAFT -->
    <div x-show="modaldel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 sm:p-8 max-w-md w-full shadow-xl border border-slate-100 dark:border-slate-700" @click.away="modaldel = false">
            <div class="text-center mb-6">
                <div class="w-12 h-12 bg-rose-50 dark:bg-rose-950/40 text-rose-500 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="ri-delete-bin-line text-2xl"></i>
                </div>
                <h6 class="text-base font-bold text-slate-800 dark:text-white mb-2">Hapus Draft Asesmen?</h6>
                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="delData.title"></p>
            </div>
            <div class="flex gap-3">
                <form :action="'<?= e(base_url('/guru/daftar-asesmen/delete')) ?>/' + delData.id" method="POST" class="flex-1">
                    <?= csrf_field() ?>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs sm:text-sm cursor-pointer">Ya, Hapus</button>
                </form>
                <button type="button" @click="modaldel = false" class="flex-1 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs sm:text-sm cursor-pointer">Batal</button>
            </div>
        </div>
    </div>
</main>
<!-- main end -->
