<?php

/** @var array $data */
$role = (string) ($data['role'] ?? '');
$updatedAt = (string) ($data['updated_at'] ?? '-');
$timezoneNote = (string) ($data['timezone_note'] ?? '');
$roleGuide = is_array($data['role_guide'] ?? null) ? $data['role_guide'] : [];
$commonGuide = is_array($data['common_guide'] ?? null) ? $data['common_guide'] : [];

$roleSections = is_array($roleGuide['sections'] ?? null) ? $roleGuide['sections'] : [];
$commonSections = is_array($commonGuide['sections'] ?? null) ? $commonGuide['sections'] : [];
$faqs = is_array($roleGuide['faq'] ?? null) ? $roleGuide['faq'] : [];

$dashboardUrl = match ($role) {
    'Admin' => '/admin/dashboard',
    'Guru' => '/guru/dashboard',
    'Siswa' => '/siswa/dashboard',
    default => '/',
};
?>

<!-- main start -->
<main class="md:ml-72 min-h-screen bg-slate-50 dark:bg-slate-900/90 text-slate-800 dark:text-slate-100 transition-colors duration-300"
      x-data="{
          tab: 'role',
          search: '',
          openFaq: 0
      }">
    <div class="p-4 sm:p-6 lg:p-8 space-y-6">

        <!-- Hero Header Panduan -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/70 p-6 sm:p-7 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                    <i class="<?= e($roleGuide['icon'] ?? 'ri-book-open-line') ?> text-2xl"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 dark:bg-sky-950/50 dark:text-sky-300">
                            Peran: <?= e($role) ?>
                        </span>
                        <span class="text-xs text-slate-400 dark:text-slate-500">
                            Diperbarui: <?= e($updatedAt) ?>
                        </span>
                    </div>
                    <h1 class="text-lg sm:text-2xl font-extrabold text-slate-800 dark:text-white mt-1">
                        <?= e($roleGuide['title'] ?? 'Panduan Penggunaan') ?>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                        <?= e($roleGuide['subtitle'] ?? '') ?>
                    </p>
                </div>
            </div>

            <a href="<?= e(base_url($dashboardUrl)) ?>"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-500 hover:from-blue-700 hover:to-indigo-600 shadow-sm transition-all shrink-0">
                <i class="ri-arrow-left-line text-base"></i>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

        <?php if ($timezoneNote !== ''): ?>
            <div class="p-4 rounded-2xl bg-blue-50/80 dark:bg-sky-950/30 border border-blue-200/80 dark:border-sky-800/60 text-xs sm:text-sm text-blue-800 dark:text-sky-200 flex items-center gap-3">
                <i class="ri-time-line text-lg shrink-0 text-blue-600 dark:text-sky-400"></i>
                <span><?= e($timezoneNote) ?></span>
            </div>
        <?php endif; ?>

        <!-- Tab Navigasi & Pencarian Cepat -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="inline-flex p-1 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-2xs w-full md:w-auto overflow-x-auto">
                <button type="button" @click="tab = 'role'"
                        class="flex-1 md:flex-none px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer whitespace-nowrap"
                        :class="tab === 'role'
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700/60'">
                    <i class="ri-compass-3-line mr-1"></i>
                    Panduan <?= e($role) ?> (<?= count($roleSections) ?>)
                </button>
                <button type="button" @click="tab = 'common'"
                        class="flex-1 md:flex-none px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer whitespace-nowrap"
                        :class="tab === 'common'
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700/60'">
                    <i class="ri-shield-user-line mr-1"></i>
                    Panduan Umum (<?= count($commonSections) ?>)
                </button>
                <button type="button" @click="tab = 'faq'"
                        class="flex-1 md:flex-none px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer whitespace-nowrap"
                        :class="tab === 'faq'
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700/60'">
                    <i class="ri-questionnaire-line mr-1"></i>
                    FAQ (<?= count($faqs) ?>)
                </button>
            </div>

            <div class="relative w-full md:w-72">
                <i class="ri-search-line absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" x-model="search" placeholder="Cari topik panduan..."
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl text-sm bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <!-- TAB 1: PANDUAN KHUSUS ROLE -->
        <section x-show="tab === 'role'" class="space-y-4">
            <?php if (empty($roleSections)): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    Konten panduan untuk peran ini belum tersedia.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <?php foreach ($roleSections as $sec): ?>
                        <?php
                        $steps = is_array($sec['steps'] ?? null) ? $sec['steps'] : [];
                        $tips = is_array($sec['tips'] ?? null) ? $sec['tips'] : [];
                        $searchBlob = mb_strtolower(
                            ($sec['title'] ?? '') . ' ' .
                            ($sec['summary'] ?? '') . ' ' .
                            implode(' ', $steps) . ' ' .
                            implode(' ', $tips),
                            'UTF-8'
                        );
                        ?>
                        <article x-show="search === '' || <?= js_attr($searchBlob) ?>.includes(search.toLowerCase())"
                                 class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/70 shadow-xs overflow-hidden flex flex-col">
                            <div class="p-5 border-b border-slate-100 dark:border-slate-700/70 flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-sky-950/50 text-blue-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                        <i class="<?= e($sec['icon'] ?? 'ri-booklet-line') ?> text-lg"></i>
                                    </div>
                                    <div>
                                        <h2 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white">
                                            <?= e($sec['title'] ?? '') ?>
                                        </h2>
                                        <?php if (!empty($sec['summary'])): ?>
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                                <?= e($sec['summary']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (!empty($sec['badge'])): ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-200 shrink-0">
                                        <?= e($sec['badge']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="p-5 space-y-4 flex-1">
                                <?php if (!empty($steps)): ?>
                                    <ol class="space-y-2.5 text-xs sm:text-sm text-slate-700 dark:text-slate-200">
                                        <?php foreach ($steps as $i => $step): ?>
                                            <li class="flex items-start gap-2.5">
                                                <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                                                    <?= $i + 1 ?>
                                                </span>
                                                <span class="leading-relaxed"><?= e((string) $step) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>

                                <?php if (!empty($tips)): ?>
                                    <div class="p-3.5 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/60 space-y-1.5">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300 flex items-center gap-1">
                                            <i class="ri-lightbulb-line"></i> Catatan Penting
                                        </p>
                                        <?php foreach ($tips as $tip): ?>
                                            <p class="text-xs text-amber-900 dark:text-amber-200 leading-relaxed">
                                                • <?= e((string) $tip) ?>
                                            </p>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- TAB 2: PANDUAN UMUM -->
        <section x-show="tab === 'common'" x-cloak class="space-y-4">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <?php foreach ($commonSections as $sec): ?>
                    <?php
                    $steps = is_array($sec['steps'] ?? null) ? $sec['steps'] : [];
                    $tips = is_array($sec['tips'] ?? null) ? $sec['tips'] : [];
                    $searchBlob = mb_strtolower(
                        ($sec['title'] ?? '') . ' ' .
                        ($sec['summary'] ?? '') . ' ' .
                        implode(' ', $steps) . ' ' .
                        implode(' ', $tips),
                        'UTF-8'
                    );
                    ?>
                    <article x-show="search === '' || <?= js_attr($searchBlob) ?>.includes(search.toLowerCase())"
                             class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/70 shadow-xs overflow-hidden flex flex-col">
                        <div class="p-5 border-b border-slate-100 dark:border-slate-700/70 flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                    <i class="<?= e($sec['icon'] ?? 'ri-information-line') ?> text-lg"></i>
                                </div>
                                <div>
                                    <h2 class="text-sm sm:text-base font-extrabold text-slate-800 dark:text-white">
                                        <?= e($sec['title'] ?? '') ?>
                                    </h2>
                                    <?php if (!empty($sec['summary'])): ?>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            <?= e($sec['summary']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="p-5 space-y-4 flex-1">
                            <ol class="space-y-2.5 text-xs sm:text-sm text-slate-700 dark:text-slate-200">
                                <?php foreach ($steps as $i => $step): ?>
                                    <li class="flex items-start gap-2.5">
                                        <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                                            <?= $i + 1 ?>
                                        </span>
                                        <span class="leading-relaxed"><?= e((string) $step) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                            <?php if (!empty($tips)): ?>
                                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300 space-y-1">
                                    <?php foreach ($tips as $tip): ?>
                                        <p>• <?= e((string) $tip) ?></p>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- TAB 3: FAQ / SOLUSI MASALAH -->
        <section x-show="tab === 'faq'" x-cloak class="space-y-3">
            <?php if (empty($faqs)): ?>
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    Belum ada daftar pertanyaan umum untuk peran ini.
                </div>
            <?php else: ?>
                <?php foreach ($faqs as $idx => $faq): ?>
                    <?php
                    $qText = (string) ($faq['q'] ?? '');
                    $aText = (string) ($faq['a'] ?? '');
                    $faqSearch = mb_strtolower($qText . ' ' . $aText, 'UTF-8');
                    ?>
                    <div x-show="search === '' || <?= js_attr($faqSearch) ?>.includes(search.toLowerCase())"
                         class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/70 shadow-xs overflow-hidden">
                        <button type="button"
                                @click="openFaq = (openFaq === <?= $idx ?> ? -1 : <?= $idx ?>)"
                                class="w-full px-5 py-4 flex items-center justify-between gap-3 text-left cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                            <span class="text-sm font-bold text-slate-800 dark:text-white flex items-center gap-2.5">
                                <i class="ri-question-fill text-blue-600 dark:text-sky-400 text-lg shrink-0"></i>
                                <span><?= e($qText) ?></span>
                            </span>
                            <i class="ri-arrow-down-s-line text-xl text-slate-400 transition-transform duration-200 shrink-0"
                               :class="openFaq === <?= $idx ?> ? 'rotate-180 text-blue-600 dark:text-sky-400' : ''"></i>
                        </button>
                        <div x-show="openFaq === <?= $idx ?>" x-cloak
                             class="px-5 pb-5 pt-1 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed border-t border-slate-100 dark:border-slate-700/60">
                            <?= e($aText) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

    </div>
</main>
<!-- main end -->
