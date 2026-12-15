<?php
$school_name = 'SMPN 1 HALBAR';
$full_school_name = 'SMP Negeri 1 Halmahera Barat';
$portal_title = 'Asesmen SMPN 1 HALBAR';

$publicDir = dirname(__DIR__, 3) . '/public';
$styleVer = (int) (@filemtime($publicDir . '/assets/css/style.css') ?: 1);
$alpineVer = (int) (@filemtime($publicDir . '/assets/js/alpine.min.js') ?: 1);

$assetPath = static function (string $path): string {
    $resolved = parse_url(base_url($path), PHP_URL_PATH);
    return is_string($resolved) && $resolved !== '' ? $resolved : $path;
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coming Soon — <?= e($portal_title) ?></title>
    <script>
        (function () {
            var saved = null;
            try {
                saved = localStorage.getItem('theme');
            } catch (e) {}
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>
    <link rel="icon" type="image/png" href="<?= e($assetPath('/assets/images/logo-tutwuri.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e($assetPath('/assets/images/logo-tutwuri.png')) ?>">
    <link rel="stylesheet" href="<?= e($assetPath('/assets/css/remixicon/remixicon.css')) ?>">
    <link rel="stylesheet" href="<?= e($assetPath('/assets/css/style.css')) ?>?v=<?= $styleVer ?>">
    <script defer src="<?= e($assetPath('/assets/js/alpine.min.js')) ?>?v=<?= $alpineVer ?>"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>
<body class="antialiased selection:bg-blue-600 selection:text-white">

<div
    x-data="{
        darkMode: document.documentElement.classList.contains('dark'),
        toggleTheme() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            try {
                localStorage.setItem('theme', this.darkMode ? 'dark' : 'light');
            } catch (e) {}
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
            <span x-show="!darkMode" class="flex items-center gap-2">
                <i class="ri-moon-line text-lg"></i>
                <span class="hidden sm:inline">Dark Mode</span>
            </span>
            <span x-show="darkMode" x-cloak class="flex items-center gap-2">
                <i class="ri-sun-line text-lg text-amber-400"></i>
                <span class="hidden sm:inline">Light Mode</span>
            </span>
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
                Website Asesmen <?= e($school_name) ?>
            </h1>

            <p class="text-sm text-slate-500 dark:text-slate-400 mt-2 leading-relaxed transition-colors">
                Halaman asesmen ujian <?= e($full_school_name) ?> sedang dalam tahap pengembangan. Jadwal rilis belum ditentukan.
            </p>

            <div class="mt-7 pt-5 border-t border-slate-100 dark:border-slate-700/60 text-xs text-slate-400 dark:text-slate-500">
                <?= e($school_name) ?>
            </div>

        </div>
    </div>
</div>

</body>
</html>
