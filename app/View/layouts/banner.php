<?php
$isError = isset($error_message) && $error_message !== '';
$bannerMessage = $isError ? (string) $error_message : (string) ($success_message ?? '');
?>
<?php if ($bannerMessage !== ''): ?>
<div x-data="{ open: true }" x-show="open" class="<?= $isError ? 'bg-rose-700' : 'bg-emerald-700' ?> px-4 py-3 text-white flex items-center justify-between gap-3 sm:px-6 lg:px-8">
    <p class="text-sm font-medium">
        <span><?= e($bannerMessage) ?></span>
    </p>
    <button type="button" @click="open = false" class="-mr-1 flex p-1.5 rounded-md hover:bg-black/20 focus:outline-none focus:ring-2 focus:ring-white cursor-pointer" aria-label="Tutup pesan">
        <i class="ri-close-line text-lg"></i>
    </button>
</div>
<?php endif; ?>
