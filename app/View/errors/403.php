<?php
$role = (string) \App\Core\Session::get('role', '');
$homePath = match ($role) {
    'SuperAdmin' => '/administrator/dashboard',
    'Admin' => '/admin/dashboard',
    'Guru' => '/guru/dashboard',
    'Siswa' => '/siswa/dashboard',
    default => '/login',
};
?>
<div class="bg-slate-100 dark:bg-slate-900 w-full min-h-screen flex flex-col items-center justify-center p-6 text-center text-slate-700 dark:text-slate-200 transition-colors duration-300">
    <h1 class="text-7xl sm:text-8xl font-extrabold text-rose-600 dark:text-rose-400">
        403 <i class="ri-file-lock-fill"></i>
    </h1>
    <h2 class="text-2xl sm:text-4xl font-bold mt-4 text-slate-800 dark:text-white">
        Akses Ditolak
    </h2>
    <p class="mt-3 text-sm text-slate-500 dark:text-slate-400 max-w-md">
        Anda tidak memiliki izin untuk mengakses halaman ini atau sesi keamanan telah kedaluwarsa.
    </p>
    <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
        <a href="<?= e(base_url($homePath)) ?>"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-xs transition-colors">
            <i class="ri-home-4-line"></i>
            <span>Kembali ke Beranda</span>
        </a>
        <button type="button" onclick="window.history.back()"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 text-sm font-semibold cursor-pointer transition-colors">
            <i class="ri-arrow-left-line"></i>
            <span>Halaman Sebelumnya</span>
        </button>
    </div>
</div>
