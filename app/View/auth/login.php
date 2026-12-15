<?php
$resolvedBg = parse_url(base_url('/assets/images/foto-sekolah2.png'), PHP_URL_PATH);
$schoolBgUrl = is_string($resolvedBg) && $resolvedBg !== '' ? $resolvedBg : '/assets/images/foto-sekolah2.png';
$resolvedLogo = parse_url(base_url('/assets/images/logo-tutwuri.png'), PHP_URL_PATH);
$logoUrl = is_string($resolvedLogo) && $resolvedLogo !== '' ? $resolvedLogo : '/assets/images/logo-tutwuri.png';
?>
<div>
    <div class="min-h-screen flex items-center justify-center p-4 transition-colors duration-300 relative overflow-hidden bg-slate-900">

        <!-- Background Foto Sekolah dengan Efek Blur -->
        <img
            src="<?= e($schoolBgUrl) ?>"
            alt="SMP Negeri 1 Halmahera Barat"
            aria-hidden="true"
            class="absolute inset-0 w-full h-full object-cover object-center scale-105 blur-xs sm:blur-sm select-none pointer-events-none"
        >
        <!-- Overlay Adaptif Light / Dark Mode agar kartu login kontras dan nyaman dibaca -->
        <div class="absolute inset-0 bg-gradient-to-br from-blue-950/55 via-slate-900/45 to-sky-900/50 dark:from-slate-950/80 dark:via-slate-900/75 dark:to-slate-950/85 transition-colors duration-300"></div>

        <!-- Tombol Manual Toggle Theme -->
        <button
            @click="toggleTheme()"
            type="button"
            title="Ganti Tema"
            class="absolute top-5 right-5 z-20 cursor-pointer bg-white/90 dark:bg-slate-800/90 backdrop-blur-md text-slate-700 dark:text-slate-200 hover:text-blue-600 dark:hover:text-sky-400 p-3 rounded-2xl shadow-lg border border-white/40 dark:border-slate-700 transition-all duration-300 active:scale-95 flex items-center gap-2 text-sm font-semibold">
            <span x-show="!darkMode" class="flex items-center gap-2">
                <i class="ri-moon-line text-lg"></i>
                <span class="hidden sm:inline">Dark Mode</span>
            </span>
            <span x-show="darkMode" x-cloak class="flex items-center gap-2">
                <i class="ri-sun-line text-lg text-amber-400"></i>
                <span class="hidden sm:inline">Light Mode</span>
            </span>
        </button>

        <!-- Card Login -->
        <div class="relative z-10 bg-white/95 dark:bg-slate-800/95 backdrop-blur-md p-8 sm:p-10 shadow-2xl dark:shadow-black/60 rounded-2xl w-full max-w-md border border-white/60 dark:border-slate-700/70 transition-colors duration-300">

            <!-- Header -->
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-white dark:bg-slate-700/70 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-md border border-slate-100 dark:border-slate-600 p-2">
                    <img src="<?= e($logoUrl) ?>" alt="Logo Tut Wuri Handayani" class="w-full h-full object-contain">
                </div>
                <h2 class="font-bold text-2xl text-slate-800 dark:text-white transition-colors">Login LMS SMPN 1 HALBAR</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 transition-colors">Masukkan akun untuk mengakses sistem</p>
            </div>

            <!-- Form -->
            <div>
                <form action="<?= e(base_url('/login')) ?>" method="POST" class="space-y-5">
                    <?= csrf_field() ?>

                    <!-- Input Username -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2 transition-colors">Username</label>
                        <div class="relative">
                            <i class="ri-account-circle-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 text-lg"></i>
                            <input
                                required
                                type="text"
                                name="username"
                                maxlength="50"
                                autocomplete="username"
                                placeholder="Masukkan username..."
                                class="w-full h-11 pl-10 pr-4 bg-slate-50 dark:bg-slate-700/50 border border-slate-300 dark:border-slate-600 rounded-2xl text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 dark:focus:border-sky-400 transition-all font-normal"
                            >
                        </div>
                    </div>

                    <!-- Input Password -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2 transition-colors">Password</label>
                        <div class="relative">
                            <i class="ri-lock-password-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 text-lg"></i>
                            <input
                                required
                                type="password"
                                name="password"
                                maxlength="128"
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="w-full h-11 pl-10 pr-4 bg-slate-50 dark:bg-slate-700/50 border border-slate-300 dark:border-slate-600 rounded-2xl text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 dark:focus:border-sky-400 transition-all font-normal"
                            >
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        class="cursor-pointer bg-gradient-to-r from-blue-900 via-blue-700 to-sky-500 hover:from-blue-950 hover:via-blue-800 hover:to-sky-600 w-full rounded-2xl text-white font-bold text-sm h-12 mt-2 transition-all duration-300 shadow-md shadow-blue-600/20 hover:shadow-lg active:scale-[0.98] flex items-center justify-center gap-2">
                        <span>Sign In</span>
                        <i class="ri-arrow-right-line text-lg"></i>
                    </button>

                </form>
            </div>

        </div>
    </div>
</div>
