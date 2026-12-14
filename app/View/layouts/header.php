<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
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

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
    <title>LMS SMP N 1 Halbar</title>
</head>

<body
    x-data="{
        opensidebar: false,
        darkMode: document.documentElement.classList.contains('dark'),
        toggleTheme() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            localStorage.setItem('theme', this.darkMode ? 'dark' : 'light');
        }
    }"
    class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 transition-colors duration-300">
