<?php

/** @var array $data */
$sessions = $sessions ?? [];
$totalActive = (int) ($totalActive ?? 0);
$roleCounts = $roleCounts ?? ['SuperAdmin' => 0, 'Admin' => 0, 'Guru' => 0, 'Siswa' => 0];
$filterRole = (string) ($filterRole ?? '');
$pagination = $pagination ?? null;
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{
          confirmModal: false,
          scope: 'all',
          targetRole: '',
          targetHash: '',
          confirmTitle: '',
          confirmDesc: '',
          askConfirm(scope, title, desc, role = '', hash = '') {
              this.scope = scope;
              this.targetRole = role;
              this.targetHash = hash;
              this.confirmTitle = title;
              this.confirmDesc = desc;
              this.confirmModal = true;
          }
      }"
      @keydown.window.escape="confirmModal = false">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Header & Aksi Massal -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white">Force Logout User</h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Pantau sesi login aktif dan akhiri sesi secara paksa saat darurat keamanan atau setelah ujian selesai
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="askConfirm('role', 'Force Logout Semua Siswa?', 'Seluruh siswa yang sedang login akan langsung dikeluarkan dari sistem.', 'Siswa')"
                        class="px-3.5 py-2 rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 hover:bg-amber-100 text-xs font-bold cursor-pointer">
                    Logout Semua Siswa
                </button>
                <button type="button"
                        @click="askConfirm('role', 'Force Logout Semua Guru?', 'Seluruh guru yang sedang login akan langsung dikeluarkan dari sistem.', 'Guru')"
                        class="px-3.5 py-2 rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 hover:bg-blue-100 text-xs font-bold cursor-pointer">
                    Logout Semua Guru
                </button>
                <button type="button"
                        @click="askConfirm('all', 'Force Logout Semua Pengguna Lain?', 'Seluruh sesi aktif (Admin, Guru, Siswa, dan sesi lain) akan diakhiri. Sesi Anda saat ini tetap aman.')"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5">
                    <i class="ri-shut-down-line text-sm"></i>
                    <span>Logout Semua (Kecuali Saya)</span>
                </button>
            </div>
        </div>

        <!-- Ringkasan Sesi per Role -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <a href="<?= e(base_url('/administrator/logout-force')) ?>"
               class="p-4 rounded-2xl border bg-white dark:bg-slate-800 <?= $filterRole === '' ? 'border-blue-400 dark:border-blue-600 ring-1 ring-blue-500/30' : 'border-slate-100 dark:border-slate-700/80' ?> shadow-xs">
                <p class="text-[11px] font-bold uppercase text-slate-400">Total Sesi Aktif</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1"><?= $totalActive ?></p>
            </a>
            <?php foreach (['Siswa' => 'emerald', 'Guru' => 'blue', 'Admin' => 'amber', 'SuperAdmin' => 'purple'] as $rName => $color): ?>
                <a href="<?= e(base_url('/administrator/logout-force?role=' . $rName)) ?>"
                   class="p-4 rounded-2xl border bg-white dark:bg-slate-800 <?= $filterRole === $rName ? 'border-blue-400 dark:border-blue-600 ring-1 ring-blue-500/30' : 'border-slate-100 dark:border-slate-700/80' ?> shadow-xs">
                    <p class="text-[11px] font-bold uppercase text-slate-400"><?= e($rName) ?></p>
                    <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1"><?= (int) ($roleCounts[$rName] ?? 0) ?></p>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Tabel Sesi Aktif -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-5 shadow-xs">
            <div class="overflow-x-auto border border-slate-200/80 dark:border-slate-700/80 rounded-2xl">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-700/40 border-b border-slate-200/80 dark:border-slate-700/80 text-[11px] font-bold text-slate-500 dark:text-slate-300 uppercase tracking-wider">
                            <th class="px-4 py-3.5">Pengguna</th>
                            <th class="px-4 py-3.5">Username</th>
                            <th class="px-4 py-3.5">Role</th>
                            <th class="px-4 py-3.5">Aktivitas Terakhir (WIT)</th>
                            <th class="px-4 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 text-xs sm:text-sm">
                        <?php if (empty($sessions)): ?>
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400">Tidak ada sesi aktif pada filter ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sessions as $s): ?>
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-700/30">
                                    <td class="px-4 py-3.5 font-bold text-slate-800 dark:text-white">
                                        <?= e($s['full_name']) ?>
                                        <?php if (!empty($s['is_current'])): ?>
                                            <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Sesi Anda</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-300"><?= e($s['username']) ?></td>
                                    <td class="px-4 py-3.5">
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200"><?= e($s['role']) ?></span>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-500 dark:text-slate-400">
                                        <?= e(date('d M Y, H:i:s', (int) $s['last_activity'])) ?>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <?php if (!empty($s['is_current'])): ?>
                                            <span class="text-xs text-slate-400">—</span>
                                        <?php else: ?>
                                            <button type="button"
                                                    @click="askConfirm('single', 'Akhiri Sesi Pengguna?', <?= js_attr('Keluarkan ' . (string) $s['full_name'] . ' (' . (string) $s['role'] . ') dari sistem sekarang?') ?>, '', <?= js_attr((string) $s['hash']) ?>)"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 cursor-pointer">
                                                <i class="ri-logout-box-r-line"></i> Keluarkan
                                            </button>
                                        <?php endif; ?>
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

    <!-- Modal Konfirmasi Force Logout -->
    <div x-show="confirmModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
        <div @click.outside="confirmModal = false" class="w-full max-w-md bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-xl p-6 space-y-4">
            <h3 class="text-base font-bold text-slate-800 dark:text-white" x-text="confirmTitle"></h3>
            <p class="text-sm text-slate-600 dark:text-slate-300" x-text="confirmDesc"></p>
            <form method="POST" action="<?= e(base_url('/administrator/logout-force/run')) ?>" class="flex justify-end gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="scope" :value="scope">
                <input type="hidden" name="target_role" :value="targetRole">
                <input type="hidden" name="session_hash" :value="targetHash">
                <button type="button" @click="confirmModal = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-600 dark:text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold cursor-pointer">Ya, Akhiri Sesi</button>
            </form>
        </div>
    </div>
</main>
