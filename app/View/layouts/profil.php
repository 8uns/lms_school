<?php

/** @var array $data */
$user = is_array($user ?? null) ? $user : [];
$roleStr = (string) ($user['role'] ?? ($role ?? ''));
$usernameLabel = $roleStr === 'Siswa' ? 'NISN (Username)' : 'Username';
$classroomName = $classroomName ?? null;
?>

<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300">
    <div class="p-4 sm:p-6 lg:p-8 max-w-4xl space-y-6">

        <!-- Ringkasan Profil -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-900 via-blue-700 to-sky-500 text-white flex items-center justify-center font-extrabold text-2xl shadow-sm shrink-0">
                <?= e(mb_strtoupper(mb_substr((string) ($user['full_name'] ?? 'U'), 0, 1, 'UTF-8'), 'UTF-8')) ?>
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-extrabold text-slate-800 dark:text-white truncate"><?= e($user['full_name'] ?? '-') ?></h1>
                <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                    <span class="px-2.5 py-1 rounded-lg font-bold bg-blue-50 dark:bg-sky-950/40 text-blue-700 dark:text-sky-300">
                        <?= e($roleStr) ?>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg font-mono bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                        <?= e($user['username'] ?? '-') ?>
                    </span>
                    <?php if ($classroomName !== null): ?>
                        <span class="px-2.5 py-1 rounded-lg font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">
                            Kelas <?= e($classroomName) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Form Informasi Profil -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-6 shadow-xs space-y-4">
                <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100 dark:border-slate-700/60">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 flex items-center justify-center">
                        <i class="ri-user-3-line text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-white">Informasi Akun</h2>
                        <p class="text-xs text-slate-400">Perbarui nama tampilan Anda di sistem</p>
                    </div>
                </div>

                <form method="POST" action="<?= e(base_url('/profil/update')) ?>" class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5"><?= e($usernameLabel) ?></label>
                        <input type="text" value="<?= e($user['username'] ?? '') ?>" disabled
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900/50 text-sm font-mono text-slate-500 dark:text-slate-400 cursor-not-allowed">
                        <p class="mt-1 text-[11px] text-slate-400">Username / NISN dikelola oleh Admin sekolah.</p>
                    </div>

                    <div>
                        <label for="full_name" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Nama Lengkap *</label>
                        <input id="full_name" type="text" name="full_name" required minlength="2" maxlength="100"
                               value="<?= e($user['full_name'] ?? '') ?>"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Peran (Role)</label>
                        <input type="text" value="<?= e($roleStr) ?>" disabled
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900/50 text-sm text-slate-500 dark:text-slate-400 cursor-not-allowed">
                    </div>

                    <div class="pt-1 flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold cursor-pointer transition-colors">
                            <i class="ri-save-line"></i> Simpan Profil
                        </button>
                    </div>
                </form>
            </div>

            <!-- Form Ganti Password -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700/80 p-6 shadow-xs space-y-4"
                 x-data="{ showCur: false, showNew: false, showConf: false }">
                <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100 dark:border-slate-700/60">
                    <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <i class="ri-lock-password-line text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800 dark:text-white">Keamanan & Password</h2>
                        <p class="text-xs text-slate-400">Ganti kata sandi akun Anda secara berkala</p>
                    </div>
                </div>

                <form method="POST" action="<?= e(base_url('/profil/password')) ?>" class="space-y-4">
                    <?= csrf_field() ?>
                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Password Saat Ini *</label>
                        <div class="relative">
                            <input id="current_password" :type="showCur ? 'text' : 'password'" name="current_password" required maxlength="128"
                                   autocomplete="current-password"
                                   class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            <button type="button" @click="showCur = !showCur" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i :class="showCur ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="new_password" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Password Baru *</label>
                        <div class="relative">
                            <input id="new_password" :type="showNew ? 'text' : 'password'" name="new_password" required minlength="6" maxlength="128"
                                   autocomplete="new-password"
                                   class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            <button type="button" @click="showNew = !showNew" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i :class="showNew ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                            </button>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-400">Minimal 6 karakter, wajib ada huruf besar (A–Z), angka (0–9), dan simbol.</p>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Konfirmasi Password Baru *</label>
                        <div class="relative">
                            <input id="confirm_password" :type="showConf ? 'text' : 'password'" name="confirm_password" required minlength="6" maxlength="128"
                                   autocomplete="new-password"
                                   class="w-full pl-3.5 pr-10 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-700/50 text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            <button type="button" @click="showConf = !showConf" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                                <i :class="showConf ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                            </button>
                        </div>
                    </div>

                    <div class="pt-1 flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold cursor-pointer transition-colors">
                            <i class="ri-key-2-line"></i> Perbarui Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
