<?php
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
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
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
    <title><?= e(app_name()) ?></title>
</head>

<body
    x-data="{
        opensidebar: false,
        darkMode: document.documentElement.classList.contains('dark'),
        toggleTheme() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            try {
                localStorage.setItem('theme', this.darkMode ? 'dark' : 'light');
            } catch (e) {}
        }
    }"
    class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 transition-colors duration-300">
