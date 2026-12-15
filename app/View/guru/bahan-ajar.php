<?php

/** @var array $data */
$materials = $materials ?? [];
$assignments = $assignments ?? [];
$academicYears = $academicYears ?? [];
$selectedAyId = (int) ($selectedAyId ?? 0);
$isActiveSemester = (bool) ($isActiveSemester ?? true);
$search = (string) ($search ?? '');
$filterStatus = (string) ($filterStatus ?? '');
$stats = $stats ?? ['total' => 0, 'publish' => 0, 'draft' => 0];
$pagination = $pagination ?? null;

$flashSuccess = get_flash('success');
$flashError = get_flash('error');
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{
          openCreate: false,
          openEdit: false,
          openDelete: false,
          editItem: { id: 0, title: '', content: '', status: 'Draft', file_path: '', label: '' },
          deleteItem: { id: 0, title: '' },
          startEdit(item) {
              this.editItem = item;
              this.openEdit = true;
          },
          startDelete(item) {
              this.deleteItem = item;
              this.openDelete = true;
          }
      }">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Bahan Ajar</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Kelola materi pembelajaran & lampiran untuk siswa · <?= e($activeYear['year_name'] ?? '—') ?> (<?= e($activeYear['semester'] ?? '—') ?>)
                </p>
            </div>
            <button type="button" @click="openCreate = true"
                    <?= empty($assignments) ? 'disabled title="Belum ada penugasan mengajar pada semester aktif"' : '' ?>
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-sm">
                <i class="ri-add-line text-base"></i>
                <span>Tambah Bahan Ajar</span>
            </button>
        </div>

        <!-- Flash -->
        <?php if ($flashSuccess): ?>
            <div class="flex items-center gap-3 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm">
                <i class="ri-checkbox-circle-line text-lg shrink-0"></i>
                <span><?= e($flashSuccess) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flex items-center gap-3 p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-sm">
                <i class="ri-error-warning-line text-lg shrink-0"></i>
                <span><?= e($flashError) ?></span>
            </div>
        <?php endif; ?>

        <!-- Statistik -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-4 flex items-center gap-3.5 shadow-xs">
                <div class="w-11 h-11 rounded-xl bg-blue-100 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                    <i class="ri-book-open-line text-xl"></i>
                </div>
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Total Materi</p>
                    <p class="text-xl font-extrabold text-slate-800 dark:text-white"><?= (int) ($stats['total'] ?? 0) ?></p>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-4 flex items-center gap-3.5 shadow-xs">
                <div class="w-11 h-11 rounded-xl bg-emerald-100 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <i class="ri-global-line text-xl"></i>
                </div>
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Dipublikasikan</p>
                    <p class="text-xl font-extrabold text-slate-800 dark:text-white"><?= (int) ($stats['publish'] ?? 0) ?></p>
                </div>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-4 flex items-center gap-3.5 shadow-xs">
                <div class="w-11 h-11 rounded-xl bg-amber-100 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <i class="ri-draft-line text-xl"></i>
                </div>
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Masih Draft</p>
                    <p class="text-xl font-extrabold text-slate-800 dark:text-white"><?= (int) ($stats['draft'] ?? 0) ?></p>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="<?= e(base_url('/guru/bahan-ajar')) ?>"
              class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-4 shadow-xs flex flex-col lg:flex-row gap-3">
            <div class="flex-1 relative">
                <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari judul materi, mapel, atau kelas..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
            </div>
            <select name="ay" class="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                <?php foreach ($academicYears as $ay): ?>
                    <option value="<?= (int) $ay['id'] ?>" <?= (int) $ay['id'] === $selectedAyId ? 'selected' : '' ?>>
                        <?= e($ay['year_name']) ?> · <?= e($ay['semester']) ?><?= !empty($ay['is_active']) ? ' (Aktif)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                <option value="">Semua Status</option>
                <option value="Publish" <?= $filterStatus === 'Publish' ? 'selected' : '' ?>>Publish</option>
                <option value="Draft" <?= $filterStatus === 'Draft' ? 'selected' : '' ?>>Draft</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                    Terapkan
                </button>
                <?php if ($search !== '' || $filterStatus !== '' || !$isActiveSemester): ?>
                    <a href="<?= e(base_url('/guru/bahan-ajar')) ?>" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 text-sm font-semibold">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Daftar Materi -->
        <?php if (empty($materials)): ?>
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-10 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-700 text-slate-400 flex items-center justify-center">
                    <i class="ri-book-open-line text-2xl"></i>
                </div>
                <p class="font-bold text-slate-700 dark:text-slate-200">Belum ada bahan ajar</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    <?= empty($assignments)
                        ? 'Anda belum memiliki penugasan kelas pada semester aktif.'
                        : 'Klik tombol "Tambah Bahan Ajar" untuk membagikan materi atau lampiran ke siswa.' ?>
                </p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                <?php foreach ($materials as $m): ?>
                    <?php
                    $isPub = ($m['status'] ?? '') === 'Publish';
                    $hasFile = !empty($m['file_path']);
                    $ext = $hasFile ? strtoupper((string) pathinfo((string) $m['file_path'], PATHINFO_EXTENSION)) : '';
                    $editPayload = [
                        'id' => (int) $m['id'],
                        'title' => (string) $m['title'],
                        'content' => (string) ($m['content'] ?? ''),
                        'status' => (string) ($m['status'] ?? 'Draft'),
                        'file_path' => (string) ($m['file_path'] ?? ''),
                        'label' => (string) $m['subject_name'] . ' · ' . (string) $m['class_name'],
                    ];
                    $deletePayload = [
                        'id' => (int) $m['id'],
                        'title' => (string) $m['title'],
                    ];
                    ?>
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 shadow-xs flex flex-col justify-between overflow-hidden hover:shadow-md transition-shadow">
                        <div class="p-5 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?= $isPub
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
                                        : 'bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300' ?>">
                                        <?= $isPub ? 'Publish' : 'Draft' ?>
                                    </span>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                                        <?= e($m['class_name']) ?>
                                    </span>
                                    <?php if ($hasFile): ?>
                                        <span class="px-2 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                            <i class="ri-attachment-2"></i> <?= e($ext) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-[11px] text-slate-400 shrink-0">
                                    <?= e(date('d M Y', strtotime((string) $m['created_at']))) ?>
                                </span>
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-indigo-600 dark:text-indigo-400"><?= e($m['subject_name']) ?></p>
                                <a href="<?= e(base_url('/guru/bahan-ajar/' . (int) $m['id'])) ?>"
                                   class="block mt-0.5 text-base font-bold text-slate-800 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 line-clamp-2">
                                    <?= e($m['title']) ?>
                                </a>
                            </div>

                            <?php if (trim((string) ($m['content'] ?? '')) !== ''): ?>
                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-3">
                                    <?= e($m['content']) ?>
                                </p>
                            <?php else: ?>
                                <p class="text-xs italic text-slate-400 dark:text-slate-500">Materi berupa file lampiran.</p>
                            <?php endif; ?>

                            <div class="pt-2 flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                                <span class="inline-flex items-center gap-1" title="Jumlah siswa yang telah membuka materi">
                                    <i class="ri-eye-line text-blue-500"></i>
                                    <?= (int) ($m['view_count'] ?? 0) ?> dibaca
                                </span>
                                <span class="inline-flex items-center gap-1" title="Jumlah komentar diskusi">
                                    <i class="ri-chat-3-line text-indigo-500"></i>
                                    <?= (int) ($m['discussion_count'] ?? 0) ?> diskusi
                                </span>
                            </div>
                        </div>

                        <div class="px-5 py-3 bg-slate-50/80 dark:bg-slate-900/40 border-t border-slate-100 dark:border-slate-700/70 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <a href="<?= e(base_url('/guru/bahan-ajar/' . (int) $m['id'])) ?>"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white transition-colors">
                                    <i class="ri-folder-open-line"></i> Detail
                                </a>
                                <?php if ($hasFile): ?>
                                    <a href="<?= e(base_url('/guru/bahan-ajar/' . (int) $m['id'] . '/download')) ?>"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700"
                                       title="Unduh lampiran">
                                        <i class="ri-download-line"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-1">
                                <form method="POST" action="<?= e(base_url('/guru/bahan-ajar/status/' . (int) $m['id'])) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border transition-colors <?= $isPub
                                                ? 'border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/40'
                                                : 'border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' ?>"
                                            title="<?= $isPub ? 'Tarik ke Draft' : 'Publikasikan' ?>">
                                        <?= $isPub ? 'Draft' : 'Publish' ?>
                                    </button>
                                </form>
                                <button type="button" @click="startEdit(<?= js_attr($editPayload) ?>)"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40"
                                        title="Edit">
                                    <i class="ri-edit-line text-base"></i>
                                </button>
                                <button type="button" @click="startDelete(<?= js_attr($deletePayload) ?>)"
                                        class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40"
                                        title="Hapus">
                                    <i class="ri-delete-bin-line text-base"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php include dirname(__DIR__) . '/layouts/pagination.php'; ?>
        <?php endif; ?>
    </div>

    <!-- Modal Tambah Bahan Ajar -->
    <div x-show="openCreate" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="openCreate = false" class="w-full max-w-xl bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-800 dark:text-white">Tambah Bahan Ajar</h2>
                <button type="button" @click="openCreate = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>
            <form method="POST" action="<?= e(base_url('/guru/bahan-ajar/store')) ?>" enctype="multipart/form-data" class="p-6 space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Kelas & Mata Pelajaran *</label>
                    <select name="teacher_assignment_id" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                        <option value="">-- Pilih Kelas & Mapel --</option>
                        <?php foreach ($assignments as $a): ?>
                            <option value="<?= (int) $a['id'] ?>"><?= e($a['subject_name']) ?> · <?= e($a['class_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Judul Materi *</label>
                    <input type="text" name="title" required maxlength="200" placeholder="Contoh: Bab 1 — Bilangan Bulat dan Operasinya"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Isi / Ringkasan Materi</label>
                    <textarea name="content" rows="5" placeholder="Tulis penjelasan materi, langkah belajar, atau tautan pendukung..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Lampiran File (Opsional)</label>
                    <input type="file" name="attachment" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.webp"
                           class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:bg-blue-50 dark:file:bg-blue-950/50 file:text-blue-700 dark:file:text-blue-300 file:font-semibold">
                    <p class="mt-1 text-[11px] text-slate-400">Maks. 10 MB (PDF, Word, PPT, Excel, atau gambar).</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Status Publikasi</label>
                    <select name="status" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                        <option value="Publish">Publish (Langsung tampil ke siswa)</option>
                        <option value="Draft">Draft (Simpan dulu)</option>
                    </select>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="openCreate = false" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">Simpan Materi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Bahan Ajar -->
    <div x-show="openEdit" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="openEdit = false" class="w-full max-w-xl bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-white">Edit Bahan Ajar</h2>
                    <p class="text-xs text-slate-400" x-text="editItem.label"></p>
                </div>
                <button type="button" @click="openEdit = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>
            <form method="POST" :action="`<?= e(base_url('/guru/bahan-ajar/update/')) ?>${editItem.id}`" enctype="multipart/form-data" class="p-6 space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Judul Materi *</label>
                    <input type="text" name="title" required maxlength="200" x-model="editItem.title"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Isi / Ringkasan Materi</label>
                    <textarea name="content" rows="5" x-model="editItem.content"
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Ganti Lampiran File (Opsional)</label>
                    <input type="file" name="attachment" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.webp"
                           class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:bg-blue-50 dark:file:bg-blue-950/50 file:text-blue-700 dark:file:text-blue-300 file:font-semibold">
                    <template x-if="editItem.file_path">
                        <label class="mt-2 inline-flex items-center gap-2 text-xs text-rose-600 dark:text-rose-400 cursor-pointer">
                            <input type="checkbox" name="remove_file" value="1" class="rounded border-slate-300">
                            <span>Hapus file lampiran saat ini</span>
                        </label>
                    </template>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Status Publikasi</label>
                    <select name="status" x-model="editItem.status"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                        <option value="Publish">Publish</option>
                        <option value="Draft">Draft</option>
                    </select>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="openEdit = false" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus -->
    <div x-show="openDelete" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div @click.outside="openDelete = false" class="w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl p-6 space-y-4">
            <h3 class="text-base font-bold text-slate-800 dark:text-white">Hapus Bahan Ajar?</h3>
            <p class="text-sm text-slate-600 dark:text-slate-300">
                Materi <strong x-text="deleteItem.title"></strong> beserta file lampiran, jejak baca, dan diskusinya akan dihapus permanen.
            </p>
            <form method="POST" :action="`<?= e(base_url('/guru/bahan-ajar/delete/')) ?>${deleteItem.id}`" class="flex justify-end gap-2">
                <?= csrf_field() ?>
                <button type="button" @click="openDelete = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">Ya, Hapus</button>
            </form>
        </div>
    </div>
</main>
