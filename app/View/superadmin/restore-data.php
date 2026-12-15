<?php

/** @var array $data */
$tab = (string) ($tab ?? 'users');
$search = (string) ($search ?? '');
$counts = $counts ?? ['users' => 0, 'classrooms' => 0, 'subjects' => 0, 'academic_years' => 0];
$records = $records ?? [];
$pagination = $pagination ?? null;

$tabs = [
    'users' => ['label' => 'Pengguna', 'icon' => 'ri-user-line'],
    'classrooms' => ['label' => 'Kelas', 'icon' => 'ri-home-6-line'],
    'subjects' => ['label' => 'Mata Pelajaran', 'icon' => 'ri-book-2-line'],
    'academic_years' => ['label' => 'Tahun Ajaran', 'icon' => 'ri-calendar-line'],
];
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{
          confirmModal: false,
          restoreEntity: '',
          restoreId: 0,
          restoreLabel: '',
          askRestore(entity, id, label) {
              this.restoreEntity = entity;
              this.restoreId = id;
              this.restoreLabel = label;
              this.confirmModal = true;
          }
      }"
      @keydown.window.escape="confirmModal = false">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Restore Deleted Data</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Pulihkan data yang dihapus lunak (soft delete) kembali ke status aktif
            </p>
        </div>

        <!-- Tabs Entitas -->
        <div class="flex flex-wrap gap-2">
            <?php foreach ($tabs as $key => $meta): ?>
                <?php $active = ($tab === $key); ?>
                <a href="<?= e(base_url('/administrator/restore?tab=' . $key)) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold border transition-colors <?= $active
                       ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                       : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700' ?>">
                    <i class="<?= e($meta['icon']) ?>"></i>
                    <span><?= e($meta['label']) ?></span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] <?= $active ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300' ?>">
                        <?= (int) ($counts[$key] ?? 0) ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Pencarian & Tabel -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs space-y-4">
            <form method="GET" action="<?= e(base_url('/administrator/restore')) ?>" class="flex flex-col sm:flex-row gap-2">
                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                <div class="flex-1 relative">
                    <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari data terhapus..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100">
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer">Cari</button>
                <?php if ($search !== ''): ?>
                    <a href="<?= e(base_url('/administrator/restore?tab=' . $tab)) ?>" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 text-sm font-semibold">Reset</a>
                <?php endif; ?>
            </form>

            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-700/80 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-700/40 border-b border-slate-200/80 dark:border-slate-700/80 text-[11px] font-bold text-slate-500 dark:text-slate-300 uppercase tracking-wider">
                            <th class="px-4 py-3.5 w-16 text-center">ID</th>
                            <?php if ($tab === 'users'): ?>
                                <th class="px-4 py-3.5">Username</th>
                                <th class="px-4 py-3.5">Nama Lengkap</th>
                                <th class="px-4 py-3.5">Role</th>
                            <?php elseif ($tab === 'classrooms'): ?>
                                <th class="px-4 py-3.5">Nama Kelas</th>
                            <?php elseif ($tab === 'subjects'): ?>
                                <th class="px-4 py-3.5">Nama Mata Pelajaran</th>
                            <?php else: ?>
                                <th class="px-4 py-3.5">Tahun Ajaran</th>
                                <th class="px-4 py-3.5">Semester</th>
                            <?php endif; ?>
                            <th class="px-4 py-3.5 text-center w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-xs sm:text-sm">
                        <?php if (empty($records)): ?>
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400">Tidak ada data terhapus pada kategori ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($records as $row): ?>
                                <?php
                                $rid = (int) ($row['id'] ?? 0);
                                $rLabel = match ($tab) {
                                    'users' => (string) ($row['full_name'] ?? '') . ' (' . (string) ($row['username'] ?? '') . ')',
                                    'classrooms' => 'Kelas ' . (string) ($row['class_name'] ?? ''),
                                    'subjects' => (string) ($row['subject_name'] ?? ''),
                                    default => (string) ($row['year_name'] ?? '') . ' - ' . (string) ($row['semester'] ?? ''),
                                };
                                ?>
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-700/30">
                                    <td class="px-4 py-3.5 text-center text-slate-400 font-mono">#<?= $rid ?></td>
                                    <?php if ($tab === 'users'): ?>
                                        <td class="px-4 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300"><?= e($row['username'] ?? '-') ?></td>
                                        <td class="px-4 py-3.5 font-bold text-slate-800 dark:text-white"><?= e($row['full_name'] ?? '-') ?></td>
                                        <td class="px-4 py-3.5"><span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-700"><?= e($row['role'] ?? '-') ?></span></td>
                                    <?php elseif ($tab === 'classrooms'): ?>
                                        <td class="px-4 py-3.5 font-bold text-slate-800 dark:text-white"><?= e($row['class_name'] ?? '-') ?></td>
                                    <?php elseif ($tab === 'subjects'): ?>
                                        <td class="px-4 py-3.5 font-bold text-slate-800 dark:text-white"><?= e($row['subject_name'] ?? '-') ?></td>
                                    <?php else: ?>
                                        <td class="px-4 py-3.5 font-bold text-slate-800 dark:text-white"><?= e($row['year_name'] ?? '-') ?></td>
                                        <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300"><?= e($row['semester'] ?? '-') ?></td>
                                    <?php endif; ?>
                                    <td class="px-4 py-3.5 text-center">
                                        <button type="button"
                                                @click="askRestore(<?= js_attr($tab) ?>, <?= $rid ?>, <?= js_attr($rLabel) ?>)"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 cursor-pointer">
                                            <i class="ri-reply-line"></i> Pulihkan
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php include dirname(__DIR__) . '/layouts/pagination.php'; ?>
        </div>
    </div>

    <!-- Modal Konfirmasi Restore -->
    <div x-show="confirmModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.outside="confirmModal = false" class="w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl p-6 space-y-4">
            <h3 class="text-base font-bold text-slate-800 dark:text-white">Pulihkan Data?</h3>
            <p class="text-sm text-slate-600 dark:text-slate-300">
                Data <strong x-text="restoreLabel"></strong> akan dikembalikan ke status aktif.
            </p>
            <form method="POST" action="<?= e(base_url('/administrator/restore/run')) ?>" class="flex justify-end gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="entity" :value="restoreEntity">
                <input type="hidden" name="id" :value="restoreId">
                <button type="button" @click="confirmModal = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold cursor-pointer">Ya, Pulihkan</button>
            </form>
        </div>
    </div>
</main>
