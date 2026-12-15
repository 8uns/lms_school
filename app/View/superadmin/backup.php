<?php

/** @var array $data */
$backups = $backups ?? [];
$formatBytes = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
};
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{ deleteFile: '' }"
      @keydown.window.escape="deleteFile = ''">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Backup & Restore Database</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Buat cadangan penuh database ke penyimpanan privat server (<code class="font-mono">storage/backups/</code>)
                </p>
            </div>
            <form method="POST" action="<?= e(base_url('/administrator/backup/create')) ?>">
                <?= csrf_field() ?>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 text-white text-sm font-bold shadow-xs cursor-pointer">
                    <i class="ri-hard-drive-3-line text-base"></i>
                    <span>Buat Backup Baru (.sql)</span>
                </button>
            </form>
        </div>

        <!-- Peringatan Privasi & Prosedur Restore Aman -->
        <div class="rounded-2xl border border-amber-200 dark:border-amber-800 bg-amber-50/80 dark:bg-amber-950/30 p-5 text-xs sm:text-sm text-amber-800 dark:text-amber-200 space-y-1.5">
            <p class="font-bold flex items-center gap-2">
                <i class="ri-shield-keyhole-line text-base"></i>
                Catatan Keamanan & Pemulihan (Restore)
            </p>
            <p>
                File backup berisi data pribadi siswa & hash kata sandi. Simpan salinan unduhan di media terenkripsi/terbatas dan <strong>jangan pernah</strong> mengunggahnya ke repositori publik.
            </p>
            <p>
                Demi keamanan integritas data, proses <strong>Restore Database</strong> penuh disarankan dilakukan melalui terminal server/MySQL CLI:
                <code class="px-2 py-0.5 rounded bg-amber-100 dark:bg-amber-900/60 font-mono text-xs">mysql -u root -p lms_school_db &lt; nama_file_backup.sql</code>
            </p>
        </div>

        <!-- Daftar File Backup -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
            <h2 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Daftar Snapshot Backup Tersimpan (<?= count($backups) ?>)</h2>
            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-700/80 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-700/40 border-b border-slate-200/80 dark:border-slate-700/80 text-[11px] font-bold text-slate-500 dark:text-slate-300 uppercase tracking-wider">
                            <th class="px-4 py-3.5">Nama File</th>
                            <th class="px-4 py-3.5">Ukuran</th>
                            <th class="px-4 py-3.5">Waktu Pembuatan (WIT)</th>
                            <th class="px-4 py-3.5 text-center w-48">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-xs sm:text-sm">
                        <?php if (empty($backups)): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-slate-400">
                                    Belum ada snapshot backup. Klik "Buat Backup Baru" untuk mencadangkan database.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($backups as $b): ?>
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-700/30">
                                    <td class="px-4 py-3.5 font-mono text-xs font-bold text-slate-800 dark:text-white"><?= e($b['filename']) ?></td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300"><?= e($formatBytes((int) $b['size'])) ?></td>
                                    <td class="px-4 py-3.5 text-slate-500 dark:text-slate-400"><?= e(date('d M Y, H:i:s', (int) $b['created_at'])) ?></td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center justify-center gap-2">
                                            <form method="POST" action="<?= e(base_url('/administrator/backup/download')) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="filename" value="<?= e($b['filename']) ?>">
                                                <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 cursor-pointer">
                                                    <i class="ri-download-line"></i> Unduh
                                                </button>
                                            </form>
                                            <button type="button" @click="deleteFile = <?= js_attr((string) $b['filename']) ?>"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer">
                                                <i class="ri-delete-bin-line"></i> Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Backup -->
    <div x-show="deleteFile !== ''" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.outside="deleteFile = ''" class="w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl p-6 space-y-4">
            <h3 class="text-base font-bold text-slate-800 dark:text-white">Hapus File Backup?</h3>
            <p class="text-sm text-slate-600 dark:text-slate-300">
                File <strong class="font-mono text-xs" x-text="deleteFile"></strong> akan dihapus permanen dari server.
            </p>
            <form method="POST" action="<?= e(base_url('/administrator/backup/delete')) ?>" class="flex justify-end gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="filename" :value="deleteFile">
                <button type="button" @click="deleteFile = ''" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold cursor-pointer">Ya, Hapus</button>
            </form>
        </div>
    </div>
</main>
