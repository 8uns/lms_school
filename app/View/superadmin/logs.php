<?php
/**
 * @var array $data
 */
?>

<?php
$rawLogs = $data['logs'] ?? [];
$logStats = is_array($data['log_stats'] ?? null) ? $data['log_stats'] : ['info' => 0, 'warning' => 0, 'danger' => 0];
$normalizedLogs = [];
foreach ($rawLogs as $row) {
    $actionText = (string) ($row['action'] ?? '-');
    $derivedLevel = 'info';
    if (str_starts_with($actionText, 'EXAM_FORCE_SUBMIT:') || stripos($actionText, 'error') !== false) {
        $derivedLevel = 'danger';
    } elseif (stripos($actionText, 'gagal') !== false || stripos($actionText, 'hapus') !== false || str_starts_with($actionText, 'EXAM_VIOLATION:')) {
        $derivedLevel = 'warning';
    }
    $userLabel = trim((string) ($row['full_name'] ?? ''));
    if ($userLabel === '') {
        $userLabel = (string) ($row['username'] ?? $row['user'] ?? 'Tamu / Sistem');
    } elseif (!empty($row['username'])) {
        $userLabel .= ' (' . $row['username'] . ')';
    }
    $normalizedLogs[] = [
        'id' => (string) ($row['id'] ?? ''),
        'timestamp' => (string) ($row['created_at'] ?? $row['timestamp'] ?? '-'),
        'user' => $userLabel,
        'action' => $actionText,
        'level' => (string) ($row['level'] ?? $derivedLevel),
        'ip_address' => (string) ($row['ip_address'] ?? '-'),
        'details' => (string) ($row['user_agent'] ?? $row['details'] ?? '-'),
    ];
}
?>
<!-- main start -->
<div class="ml-0 md:ml-72 sm:ml-0 bg-slate-50 dark:bg-slate-900/90 min-h-screen transition-colors duration-300"
    x-data="{ 
        search: '',
        filterLevel: '',
        modaldetail: false,
        logdata: { id: '', timestamp: '', user: '', action: '', level: '', ip_address: '', details: '' }
    }"
    @keydown.window.escape="modaldetail = false;">

    <div class="p-4 sm:p-6 lg:p-8">
        <div class="grid grid-cols-1 gap-6">
            
            <!-- Cards Ringkasan Log -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Aktivitas Normal</span>
                        <h4 class="text-2xl font-bold text-gray-800 dark:text-white mt-1">
                            <?= (int) ($logStats['info'] ?? 0) ?>
                        </h4>
                    </div>
                    <div class="w-12 h-12 bg-blue-50 dark:bg-sky-950/50 text-blue-600 dark:text-sky-400 rounded-2xl flex items-center justify-center shrink-0">
                        <i class="ri-information-line text-xl"></i>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Peringatan</span>
                        <h4 class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">
                            <?= (int) ($logStats['warning'] ?? 0) ?>
                        </h4>
                    </div>
                    <div class="w-12 h-12 bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 rounded-2xl flex items-center justify-center shrink-0">
                        <i class="ri-alert-line text-xl"></i>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-700/60 shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Error / Bahaya</span>
                        <h4 class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1">
                            <?= (int) ($logStats['danger'] ?? 0) ?>
                        </h4>
                    </div>
                    <div class="w-12 h-12 bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 rounded-2xl flex items-center justify-center shrink-0">
                        <i class="ri-error-warning-line text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Main Table Card -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700/60 shadow-xs">
                <div>

                    <!-- Header Section & Filter Controls -->
                    <div class="font-bold py-8 px-10 border-b border-gray-200 dark:border-slate-700 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 rounded-2xl flex items-center justify-center shrink-0">
                                <i class="ri-terminal-window-line text-lg"></i>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Pemantauan Sistem</span>
                                <h6 class="text-base font-bold text-gray-800 dark:text-white">Log Aktivitas Sistem</h6>
                            </div>
                        </div>

                        <!-- Action Controls: Filter & Search Server-Side -->
                        <form method="GET" action="<?= e(base_url('/administrator/logs')) ?>" class="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto">
                            <div class="relative w-full sm:w-44">
                                <select
                                    name="level"
                                    onchange="this.form.submit()"
                                    class="w-full bg-gray-50 dark:bg-slate-700/40 border border-gray-200 dark:border-slate-700 rounded-2xl py-2 px-4 text-sm text-gray-700 dark:text-slate-200 font-normal focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer">
                                    <option value="" <?= ($data['filter_level'] ?? '') === '' ? 'selected' : '' ?>>Semua Level</option>
                                    <option value="info" <?= ($data['filter_level'] ?? '') === 'info' ? 'selected' : '' ?>>Info</option>
                                    <option value="warning" <?= ($data['filter_level'] ?? '') === 'warning' ? 'selected' : '' ?>>Warning</option>
                                    <option value="danger" <?= ($data['filter_level'] ?? '') === 'danger' ? 'selected' : '' ?>>Danger/Error</option>
                                </select>
                            </div>

                            <div class="relative w-full sm:w-64">
                                <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-base"></i>
                                <input
                                    type="text"
                                    name="q"
                                    value="<?= e($data['search'] ?? '') ?>"
                                    placeholder="Cari user / aktivitas / IP..."
                                    class="w-full pl-10 pr-4 py-2 bg-gray-50 dark:bg-slate-700/40 border border-gray-200 dark:border-slate-700 rounded-2xl text-sm focus:outline-none focus:bg-white dark:focus:bg-slate-700 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-normal text-gray-700 dark:text-slate-200"
                                />
                            </div>
                            <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer transition-colors">
                                Cari
                            </button>
                        </form>
                    </div>

                    <!-- Table Section -->
                    <div class="px-10 py-6">
                        <div class="overflow-x-auto bg-white dark:bg-slate-800/80 border border-gray-300 dark:border-slate-700 rounded-2xl text-gray-600 dark:text-slate-300 shadow-2xs">
                            <table class="w-full text-center border-collapse">
                                <thead>
                                    <tr class="h-16 bg-gray-50/50 dark:bg-slate-700/40 border-b border-gray-200 dark:border-slate-700 text-xs font-bold text-gray-500 dark:text-slate-400 uppercase tracking-wider">
                                        <th class="px-4 w-16">No</th>
                                        <th class="px-6 text-left">Waktu</th>
                                        <th class="px-6 text-left">Pengguna</th>
                                        <th class="px-6 text-left">Aktivitas / Pesan</th>
                                        <th class="px-6 text-center">Level</th>
                                        <th class="px-6 text-left">IP Address</th>
                                        <th class="px-4 w-28">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-slate-700/60 text-sm">
                                    <?php $no = ((int) ($data['pagination']['offset'] ?? 0)) + 1; ?>
                                    <?php if (!empty($normalizedLogs)): ?>
                                        <?php foreach ($normalizedLogs as $log): ?>
                                            <?php
                                                $levelLower = strtolower($log['level']);
                                                $badgeClass = 'bg-gray-100 dark:bg-slate-700/60 text-gray-700 dark:text-slate-200';
                                                if ($levelLower === 'info') $badgeClass = 'bg-blue-50 dark:bg-sky-950/50 text-blue-600 dark:text-sky-300 border border-blue-100 dark:border-sky-800/60';
                                                elseif ($levelLower === 'warning') $badgeClass = 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-300 border border-amber-100 dark:border-amber-800/60';
                                                elseif (in_array($levelLower, ['danger', 'error'], true)) $badgeClass = 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-300 border border-rose-100 dark:border-rose-800/60';
                                            ?>
                                            <tr class="h-16 hover:bg-gray-50/80 dark:hover:bg-slate-700/30 transition-colors">
                                                <td class="px-4 py-2 font-medium text-gray-400"><?= $no++; ?></td>
                                                <td class="px-6 py-2 text-left font-medium text-gray-500 dark:text-slate-400 whitespace-nowrap">
                                                    <?= e($log['timestamp']); ?>
                                                </td>
                                                <td class="px-6 py-2 text-left font-bold text-gray-800 dark:text-white">
                                                    <?= e($log['user']); ?>
                                                </td>
                                                <td class="px-6 py-2 text-left font-medium text-gray-700 dark:text-slate-200 max-w-xs truncate">
                                                    <?= e($log['action']); ?>
                                                </td>
                                                <td class="px-6 py-2 text-center">
                                                    <span class="inline-block px-3 py-1 rounded-2xl text-xs font-semibold <?= $badgeClass ?>">
                                                        <?= strtoupper(e($log['level'])); ?>
                                                    </span>
                                                </td>
                                                <td class="px-6 py-2 text-left">
                                                    <code class="text-xs bg-gray-100 dark:bg-slate-700/60 px-2.5 py-1 rounded-lg text-gray-600 dark:text-slate-300 font-mono"><?= e($log['ip_address']); ?></code>
                                                </td>
                                                <td class="px-4 py-2">
                                                    <div class="flex items-center justify-center">
                                                        <!-- Tombol Detail Log -->
                                                        <button
                                                            @click="
                                                                logdata = <?= js_attr($log) ?>;
                                                                modaldetail = true;
                                                            "
                                                            type="button" 
                                                            title="Lihat Detail Log"
                                                            class="cursor-pointer px-2.5 py-1.5 rounded-xl text-gray-600 dark:text-slate-300 hover:text-blue-600 dark:hover:text-sky-400 hover:bg-blue-50 dark:hover:bg-sky-950/40 active:scale-95 transition-all flex items-center gap-1 font-semibold text-xs border border-transparent hover:border-blue-200 dark:hover:border-sky-800/60">
                                                            <i class="ri-eye-line text-base"></i>
                                                            <span>Detail</span>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="px-4 py-12 text-gray-400 text-center">
                                                <i class="ri-inbox-line text-4xl block mb-2 text-gray-300 dark:text-slate-600"></i>
                                                Belum ada catatan log sistem.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php \App\Core\View::render('layouts/pagination', ['pagination' => $data['pagination'] ?? null]); ?>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- START MODAL DETAIL LOG -->
    <div 
        class="fixed inset-0 h-screen w-screen bg-black/50 backdrop-blur-xs left-0 top-0 z-50 flex items-center justify-center p-4" 
        x-cloak 
        x-show="modaldetail"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0">
        
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-8 max-w-lg w-full shadow-xl" @click.away="modaldetail = false">
            <div class="flex justify-between items-center mb-6 pb-4 border-b border-gray-100 dark:border-slate-700/60">
                <div>
                    <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">Rincian Log</span>
                    <h6 class="font-bold text-lg text-gray-800 dark:text-white" x-text="'Log ID #' + logdata.id"></h6>
                </div>
                <button @click="modaldetail = false" type="button" class="cursor-pointer text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 bg-gray-100 dark:bg-slate-700/60 hover:bg-gray-200 dark:hover:bg-slate-700 rounded-xl p-2 transition-all">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>

            <div class="space-y-4 mb-8 text-sm">
                <div class="grid grid-cols-3 gap-2 pb-3 border-b border-gray-100 dark:border-slate-700/60">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Waktu</span>
                    <span class="col-span-2 font-medium text-gray-800 dark:text-white" x-text="logdata.timestamp"></span>
                </div>

                <div class="grid grid-cols-3 gap-2 pb-3 border-b border-gray-100 dark:border-slate-700/60">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Pengguna</span>
                    <span class="col-span-2 font-bold text-gray-800 dark:text-white" x-text="logdata.user"></span>
                </div>

                <div class="grid grid-cols-3 gap-2 pb-3 border-b border-gray-100 dark:border-slate-700/60">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Level</span>
                    <div class="col-span-2">
                        <span class="inline-block px-3 py-0.5 rounded-xl text-xs font-bold"
                              :class="{
                                  'bg-blue-50 dark:bg-sky-950/50 text-blue-600 dark:text-sky-300': logdata.level.toLowerCase() === 'info',
                                  'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-300': logdata.level.toLowerCase() === 'warning',
                                  'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-300': ['danger','error'].includes(logdata.level.toLowerCase())
                              }"
                              x-text="logdata.level.toUpperCase()"></span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 pb-3 border-b border-gray-100 dark:border-slate-700/60">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">IP Address</span>
                    <div class="col-span-2">
                        <code class="text-xs bg-gray-100 dark:bg-slate-700/60 px-2.5 py-1 rounded-lg text-gray-600 dark:text-slate-300 font-mono" x-text="logdata.ip_address"></code>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 pb-3 border-b border-gray-100 dark:border-slate-700/60">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Aktivitas</span>
                    <span class="col-span-2 font-semibold text-gray-800 dark:text-white" x-text="logdata.action"></span>
                </div>

                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-400 block mb-2">Detail Payload / Keterangan</span>
                    <div class="bg-gray-50 dark:bg-slate-700/40 border border-gray-200 dark:border-slate-700 rounded-2xl p-4 text-xs font-mono text-gray-700 dark:text-slate-200 whitespace-pre-wrap break-all max-h-40 overflow-y-auto" x-text="logdata.details"></div>
                </div>
            </div>

            <div>
                <button @click="modaldetail = false" type="button" class="cursor-pointer bg-gray-100 dark:bg-slate-700/60 hover:bg-gray-200 dark:hover:bg-slate-700 text-gray-700 dark:text-slate-200 w-full rounded-2xl py-3 px-5 transition-all font-bold text-sm">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    <!-- END MODAL DETAIL LOG -->

</div>
<!-- main end -->