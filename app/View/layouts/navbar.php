<?php
$quickMenus = [];
foreach (($sidebar ?? []) as $sItem) {
    if (isset($sItem['label'], $sItem['url'])) {
        $quickMenus[] = [
            'label' => (string) $sItem['label'],
            'url' => base_url((string) $sItem['url']),
            'icon' => (string) ($sItem['icon'] ?? 'ri-arrow-right-line'),
        ];
    }
}
?>
<!-- menu bar start -->
<div 
    x-data="{
        openDropdown: null,
        navSearch: '',
        quickMenus: <?= js_attr($quickMenus) ?>,
        notifLoaded: false,
        notifLoading: false,
        notifError: false,
        notifItems: [],
        notifSeenSig: '',
        notifDismissed: [],
        notifKeyPrefix: <?= js_attr('lms_notif_' . (string) ($role ?? 'u') . '_' . (string) ((int) \App\Core\Session::get('user_id', 0))) ?>,
        notifItemKey(n) {
            return (n.title || '') + '|' + (n.subtitle || '') + '|' + (n.url || '');
        },
        get visibleNotifs() {
            return this.notifItems.filter(n => !this.notifDismissed.includes(this.notifItemKey(n)));
        },
        get currentNotifSig() {
            return this.visibleNotifs.map(n => this.notifItemKey(n)).join('||');
        },
        get hasUnreadNotif() {
            return this.notifLoaded && this.visibleNotifs.length > 0 && this.currentNotifSig !== this.notifSeenSig;
        },
        loadStoredNotifState() {
            try {
                this.notifSeenSig = localStorage.getItem(this.notifKeyPrefix + '_seen') || '';
                const raw = localStorage.getItem(this.notifKeyPrefix + '_dismissed');
                const parsed = raw ? JSON.parse(raw) : [];
                this.notifDismissed = Array.isArray(parsed) ? parsed.slice(-50) : [];
            } catch (e) {
                this.notifSeenSig = '';
                this.notifDismissed = [];
            }
        },
        markNotifSeen() {
            this.notifSeenSig = this.currentNotifSig;
            try {
                localStorage.setItem(this.notifKeyPrefix + '_seen', this.notifSeenSig);
            } catch (e) {}
        },
        dismissNotif(n) {
            const k = this.notifItemKey(n);
            if (!this.notifDismissed.includes(k)) {
                this.notifDismissed.push(k);
                if (this.notifDismissed.length > 50) {
                    this.notifDismissed = this.notifDismissed.slice(-50);
                }
                try {
                    localStorage.setItem(this.notifKeyPrefix + '_dismissed', JSON.stringify(this.notifDismissed));
                } catch (e) {}
            }
            this.markNotifSeen();
        },
        markAllNotifsRead() {
            this.visibleNotifs.forEach(n => {
                const k = this.notifItemKey(n);
                if (!this.notifDismissed.includes(k)) {
                    this.notifDismissed.push(k);
                }
            });
            if (this.notifDismissed.length > 50) {
                this.notifDismissed = this.notifDismissed.slice(-50);
            }
            try {
                localStorage.setItem(this.notifKeyPrefix + '_dismissed', JSON.stringify(this.notifDismissed));
            } catch (e) {}
            this.markNotifSeen();
        },
        get filteredMenus() {
            const q = this.navSearch.trim().toLowerCase();
            if (!q) return this.quickMenus.slice(0, 5);
            return this.quickMenus.filter(m => m.label.toLowerCase().includes(q)).slice(0, 6);
        },
        async loadNotifications(force = false) {
            if (this.notifLoading) return;
            if (this.notifLoaded && !force) return;
            this.notifLoading = true;
            this.notifError = false;
            try {
                const res = await fetch(<?= js_attr(base_url('/notifikasi')) ?>, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                this.notifItems = Array.isArray(data.items) ? data.items : [];
                this.notifLoaded = true;
                if (this.openDropdown === 'notification') {
                    this.markNotifSeen();
                }
            } catch (e) {
                this.notifError = true;
            } finally {
                this.notifLoading = false;
            }
        },
        toggleNotifications() {
            if (this.openDropdown === 'notification') {
                this.openDropdown = null;
            } else {
                this.openDropdown = 'notification';
                if (this.notifLoaded) {
                    this.markNotifSeen();
                } else {
                    this.loadNotifications(false);
                }
            }
        }
    }"
    x-init="loadStoredNotifState(); loadNotifications(false)"
    @click.away="openDropdown = null"
    @keydown.window.escape="openDropdown = null"
    class="py-2 px-6 bg-white dark:bg-slate-800 flex items-center justify-between border-b border-slate-200 dark:border-slate-700/80 h-16 md:ml-72 sm:ml-0 z-40 relative transition-colors duration-300">
    
    <!-- Left: Sidebar Toggle & Brand Title -->
    <div class="flex items-center gap-4">
        <button 
            type="button" 
            @click="opensidebar = !opensidebar"
            class="w-10 h-10 rounded-2xl bg-slate-50 dark:bg-slate-700/50 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center transition-all cursor-pointer active:scale-95">
            <i class="ri-menu-line text-xl"></i>
        </button>

        <div class="flex items-center gap-2">
            <div class="w-8 h-8 bg-gradient-to-tr from-blue-900 via-blue-700 to-sky-500 rounded-xl flex items-center justify-center text-white shadow-xs hidden sm:flex">
                <i class="ri-node-tree text-sm"></i>
            </div>
            <h1 class="text-sm sm:text-base font-bold text-slate-800 dark:text-white truncate">
                LMS Asesmen SMP N 1 Halbar
            </h1>
        </div>
    </div>

    <!-- Right: Quick Actions & Profile -->
    <ul class="flex items-center gap-2">

        <!-- Action Toggle Dark / Light Theme -->
        <li>
            <button
                type="button"
                @click="toggleTheme()"
                :title="darkMode ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                :aria-label="darkMode ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
                class="w-10 h-10 rounded-2xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 hover:text-blue-600 dark:hover:text-amber-400 flex items-center justify-center transition-all cursor-pointer active:scale-95">
                <i x-show="!darkMode" class="ri-moon-line text-lg"></i>
                <i x-show="darkMode" x-cloak class="ri-sun-line text-lg text-amber-400"></i>
            </button>
        </li>
        
        <!-- Action Search -->
        <li class="relative">
            <button 
                type="button"
                @click="openDropdown = (openDropdown === 'search' ? null : 'search')"
                :class="{ 'bg-slate-100 dark:bg-slate-700 text-blue-600 dark:text-sky-400': openDropdown === 'search' }"
                class="w-10 h-10 rounded-2xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 hover:text-slate-700 dark:hover:text-slate-200 flex items-center justify-center transition-all cursor-pointer">
                <i class="ri-search-2-line text-lg"></i>
            </button>

            <!-- Search Popover -->
            <div
                x-cloak 
                x-show="openDropdown === 'search'"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="absolute right-0 top-14 w-72 sm:w-80 bg-white dark:bg-slate-800 p-3 rounded-2xl border border-slate-100 dark:border-slate-700 shadow-xl z-50 space-y-2.5">
                <form action="<?= e(base_url('/cari')) ?>" method="GET" class="flex items-center gap-1.5">
                    <div class="relative flex-1">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                        <input 
                            type="text"
                            name="q"
                            x-model="navSearch"
                            placeholder="Cari menu atau data..."
                            class="w-full pl-9 pr-3 py-2 bg-slate-50 dark:bg-slate-700/50 border border-slate-200 dark:border-slate-600 rounded-xl text-xs sm:text-sm text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 dark:focus:border-sky-400 font-normal">
                    </div>
                    <button type="submit" class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer shrink-0">
                        Cari
                    </button>
                </form>

                <div class="border-t border-slate-100 dark:border-slate-700/60 pt-2">
                    <p class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pintasan Menu</p>
                    <template x-if="filteredMenus.length === 0">
                        <p class="px-2 py-2 text-xs text-slate-400">Tekan Enter untuk mencari data di database.</p>
                    </template>
                    <ul class="space-y-0.5 max-h-56 overflow-y-auto">
                        <template x-for="m in filteredMenus" :key="m.url">
                            <li>
                                <a :href="m.url" class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700/60 hover:text-blue-600 dark:hover:text-sky-400 transition-colors">
                                    <i :class="m.icon" class="text-sm text-slate-400"></i>
                                    <span x-text="m.label" class="truncate"></span>
                                </a>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </li>

        <!-- Action Notification -->
        <li class="relative">
            <button 
                type="button"
                @click="toggleNotifications()"
                :class="{ 'bg-slate-100 dark:bg-slate-700 text-blue-600 dark:text-sky-400': openDropdown === 'notification' }"
                aria-label="Notifikasi"
                class="w-10 h-10 rounded-2xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 hover:text-slate-700 dark:hover:text-slate-200 flex items-center justify-center transition-all cursor-pointer relative">
                <i class="ri-notification-3-line text-lg"></i>
                <span x-cloak x-show="hasUnreadNotif" class="absolute top-2.5 right-2.5 w-2 h-2 bg-blue-600 dark:bg-sky-400 rounded-full ring-2 ring-white dark:ring-slate-800"></span>
            </button>

            <!-- Notification Popover -->
            <div
                x-cloak 
                x-show="openDropdown === 'notification'"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="absolute right-0 top-14 w-80 sm:w-96 bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 shadow-xl z-50 overflow-hidden">
                <div class="p-3.5 border-b border-slate-100 dark:border-slate-700/60 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h6 class="text-slate-800 dark:text-white font-bold text-sm">Notifikasi</h6>
                        <span x-show="notifLoaded" class="text-[11px] bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400 font-bold px-2 py-0.5 rounded-lg" x-text="visibleNotifs.length"></span>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" x-show="visibleNotifs.length > 0" @click="markAllNotifsRead()"
                                class="px-2 py-1 rounded-lg text-[11px] font-semibold text-blue-600 dark:text-sky-400 hover:bg-blue-50 dark:hover:bg-sky-950/40 cursor-pointer">
                            Tandai dibaca
                        </button>
                        <button type="button" @click="loadNotifications(true)" title="Muat ulang notifikasi"
                                class="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer">
                            <i class="ri-refresh-line text-sm" :class="{ 'animate-spin': notifLoading }"></i>
                        </button>
                    </div>
                </div>
                <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700/50">
                    <template x-if="notifLoading">
                        <div class="p-6 text-center text-xs text-slate-400">Memuat notifikasi terbaru...</div>
                    </template>
                    <template x-if="!notifLoading && notifError">
                        <div class="p-6 text-center text-xs text-rose-500">Gagal memuat notifikasi. Klik tombol muat ulang.</div>
                    </template>
                    <template x-if="!notifLoading && !notifError && visibleNotifs.length === 0">
                        <div class="p-6 text-center text-xs text-slate-400">Tidak ada notifikasi baru saat ini.</div>
                    </template>
                    <template x-for="(n, idx) in visibleNotifs" :key="notifItemKey(n)">
                        <a :href="n.url" @click="dismissNotif(n)" class="p-3.5 flex items-start gap-3 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors group">
                            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 mt-0.5"
                                 :class="{
                                     'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400': n.tone === 'rose',
                                     'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400': n.tone === 'amber',
                                     'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400': n.tone === 'emerald',
                                     'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400': n.tone === 'indigo',
                                     'bg-blue-50 dark:bg-sky-950/40 text-blue-600 dark:text-sky-400': !['rose','amber','emerald','indigo'].includes(n.tone)
                                 }">
                                <i :class="n.icon" class="text-sm"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-slate-700 dark:text-slate-200 group-hover:text-blue-600 dark:group-hover:text-sky-400 transition-colors line-clamp-2" x-text="n.title"></p>
                                <span class="text-[11px] text-slate-400 mt-1 block truncate" x-text="n.subtitle"></span>
                            </div>
                        </a>
                    </template>
                </div>
            </div>
        </li>

        <!-- Divider -->
        <div class="h-6 w-px bg-slate-200 dark:bg-slate-700 mx-1"></div>

        <!-- Profile Dropdown -->
        <li class="relative">
            <button 
                type="button"
                @click="openDropdown = (openDropdown === 'profile' ? null : 'profile')"
                class="flex items-center gap-2 p-1 rounded-2xl hover:bg-slate-100 dark:hover:bg-slate-700 transition-all cursor-pointer">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-900 via-blue-700 to-sky-500 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                    <?= e(mb_strtoupper(mb_substr((string) ($full_name ?? 'A'), 0, 1, 'UTF-8'), 'UTF-8')) ?>
                </div>
                <div class="hidden md:flex flex-col text-left pr-1">
                    <span class="text-xs font-bold text-slate-800 dark:text-white leading-tight"><?= e($full_name ?? 'User') ?></span>
                    <span class="text-[10px] font-medium text-slate-400 capitalize"><?= e($role ?? 'Guest') ?></span>
                </div>
                <i class="ri-arrow-down-s-line text-slate-400 text-sm hidden sm:block"></i>
            </button>

            <!-- Profile Popover -->
            <div
                x-cloak 
                x-show="openDropdown === 'profile'"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="absolute right-0 top-14 w-56 bg-white dark:bg-slate-800 p-2 rounded-2xl border border-slate-100 dark:border-slate-700 shadow-xl z-50">
                
                <div class="p-3 border-b border-slate-100 dark:border-slate-700/60 mb-1">
                    <p class="text-xs font-bold text-slate-800 dark:text-white"><?= htmlspecialchars($full_name ?? 'User') ?></p>
                    <p class="text-[11px] text-slate-400 capitalize mt-0.5"><?= htmlspecialchars($role ?? 'Administrator') ?></p>
                </div>

                <ul class="space-y-1 text-xs font-medium text-slate-600 dark:text-slate-300">
                    <li>
                        <a href="#" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 hover:text-blue-600 dark:hover:text-sky-400 transition-colors">
                            <i class="ri-user-3-line text-base"></i>
                            <span>Edit Profil</span>
                        </a>
                    </li>
                    <?php if (in_array((string) ($role ?? ''), ['Admin', 'Guru', 'Siswa'], true)): ?>
                    <li>
                        <a href="<?= e(base_url('/panduan')) ?>" class="flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 hover:text-blue-600 dark:hover:text-sky-400 transition-colors">
                            <i class="ri-book-open-line text-base"></i>
                            <span>Panduan Penggunaan</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="border-t border-slate-100 dark:border-slate-700/60 pt-1">
                        <form action="<?= e(base_url('/logout')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-950/30 text-rose-600 dark:text-rose-400 transition-colors cursor-pointer text-left">
                                <i class="ri-logout-box-r-line text-base"></i>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </li>

    </ul>
</div>
<!-- menu bar end -->

<?php
$currentPage = (string) ($page ?? 'Dashboard');
$currentSubpage = $subpage ?? false;
$homeUrl = match ((string) ($role ?? '')) {
    'SuperAdmin' => '/administrator/dashboard',
    'Admin' => '/admin/dashboard',
    'Guru' => '/guru/dashboard',
    'Siswa' => '/siswa/dashboard',
    default => '/',
};
$flashSuccess = get_flash('success_message');
$flashError = get_flash('error_message');
?>
<!-- title page start -->
<div class="bg-slate-50 dark:bg-slate-900/90 py-5 px-6 md:px-10 md:ml-72 sm:ml-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200/60 dark:border-slate-800 transition-colors duration-300">
    <h2 class="text-lg font-bold text-slate-800 dark:text-white capitalize">
        <?= e($currentSubpage == false ? $currentPage : $currentSubpage) ?>
    </h2>
    
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center gap-1.5 text-xs text-slate-400">
        <a href="<?= e(base_url($homeUrl)) ?>" class="hover:text-blue-600 dark:hover:text-sky-400 transition-colors">Home</a>
        <i class="ri-arrow-right-s-line text-sm"></i>
        <span class="<?= $currentSubpage ? '' : 'text-slate-700 dark:text-slate-200 font-semibold' ?> transition-colors">
            <?= e($currentPage) ?>
        </span>
        <?php if ($currentSubpage): ?>
            <i class="ri-arrow-right-s-line text-sm"></i>
            <span class="text-slate-700 dark:text-slate-200 font-semibold">
                <?= e($currentSubpage) ?>
            </span>
        <?php endif; ?>
    </nav>
</div>
<!-- title page end -->
<?php if ($flashSuccess !== null || $flashError !== null): ?>
<div x-data="{ showFlash: true }" x-show="showFlash" class="md:ml-72 px-6 md:px-10 pt-4 bg-slate-50 dark:bg-slate-900">
    <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-2xl text-sm font-medium border <?= $flashError !== null ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800' : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800' ?>">
        <div class="flex items-center gap-2">
            <i class="<?= $flashError !== null ? 'ri-error-warning-line' : 'ri-checkbox-circle-line' ?> text-lg"></i>
            <span><?= e($flashError ?? $flashSuccess) ?></span>
        </div>
        <button type="button" @click="showFlash = false" class="p-1 rounded-lg hover:bg-black/5 cursor-pointer" aria-label="Tutup notifikasi">
            <i class="ri-close-line text-lg"></i>
        </button>
    </div>
</div>
<?php endif; ?>