<?php
$school_name = 'SMPN 1 HALBAR';
$full_school_name = 'SMP Negeri 1 Halmahera Barat';
$portal_title = 'Asesmen SMPN 1 HALBAR';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coming Soon — <?= e($portal_title) ?></title>
    <script>
        (function () {
            const saved = localStorage.getItem('theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>
    <link rel="stylesheet" href="<?= e(base_url('/assets/css/remixicon/remixicon.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('/assets/css/style.css')) ?>">
    <script type="module" src="<?= e(base_url('/assets/js/alpine.min.js')) ?>"></script>
</head>
<body class="antialiased selection:bg-blue-600 selection:text-white">

<div 
    x-data="{ 
        darkMode: document.documentElement.classList.contains('dark'),
        toggleTheme() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            localStorage.setItem('theme', this.darkMode ? 'dark' : 'light');
        }
    }"
>
    <div class="bg-slate-100 dark:bg-slate-900 min-h-screen flex items-center justify-center p-4 transition-colors duration-300 relative">

        <!-- Tombol Manual Toggle Theme -->
        <button 
            @click="toggleTheme()" 
            type="button" 
            title="Ganti Tema"
            class="absolute top-5 right-5 cursor-pointer bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-sky-400 p-3 rounded-2xl shadow-md border border-slate-200 dark:border-slate-700 transition-all duration-300 active:scale-95 flex items-center gap-2 text-sm font-semibold">
            <template x-if="!darkMode">
                <div class="flex items-center gap-2">
                    <i class="ri-moon-line text-lg"></i>
                    <span class="hidden sm:inline">Dark Mode</span>
                </div>
            </template>
            <template x-if="darkMode">
                <div class="flex items-center gap-2">
                    <i class="ri-sun-line text-lg text-amber-400"></i>
                    <span class="hidden sm:inline">Light Mode</span>
                </div>
            </template>
        </button>

        <!-- Card Coming Soon -->
        <div class="bg-white dark:bg-slate-800 p-8 sm:p-10 shadow-xl dark:shadow-black/50 rounded-2xl w-full max-w-md border border-slate-100 dark:border-slate-700/60 transition-colors duration-300 text-center">

            <div class="w-14 h-14 bg-gradient-to-tr from-blue-900 via-blue-700 to-sky-500 text-white rounded-2xl flex items-center justify-center mx-auto mb-5 shadow-lg shadow-blue-500/20">
                <i class="ri-tools-line text-2xl"></i>
            </div>

            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-sky-400 border border-blue-200/70 dark:border-sky-800/60 mb-3">
                <i class="ri-time-line"></i>
                Coming Soon
            </span>

            <h1 class="font-bold text-2xl text-slate-800 dark:text-white transition-colors">
                Website Asesmen <?= htmlspecialchars($school_name, ENT_QUOTES, 'UTF-8') ?>
            </h1>

            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 leading-relaxed transition-colors">
                Halaman asesmen ujian <?= htmlspecialchars($full_school_name, ENT_QUOTES, 'UTF-8') ?> sedang dalam tahap pengembangan. Jadwal rilis belum ditentukan.
            </p>

            <div class="mt-7 pt-5 border-t border-slate-100 dark:border-slate-700/60 text-xs text-slate-400 dark:text-slate-500">
                <?= htmlspecialchars($school_name, ENT_QUOTES, 'UTF-8') ?>
            </div>

        </div>
    </div>
</div>

</body>
</html>