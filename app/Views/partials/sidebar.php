<?php // File: app/Views/partials/sidebar.php

$role        = session()->get('role');
$is_admin    = $role === 'admin';
$active_menu = $active_menu ?? '';

$base    = 'tw-group tw-relative tw-flex tw-items-center tw-gap-3 tw-rounded-lg tw-px-3 tw-py-2.5 tw-text-[13.5px] tw-no-underline tw-transition-all tw-duration-300 tw-ease-[cubic-bezier(0.16,1,0.3,1)]';
$on_cls  = 'tw-bg-white/10 tw-font-medium tw-text-white';
$off_cls = 'tw-text-slate-400 hover:tw-bg-white/5 hover:tw-text-white hover:tw-translate-x-0.5';

$item = static function (string $key, string $pattern, string $href, string $icon, string $label) use ($active_menu, $base, $on_cls, $off_cls): string {
    $on = ($active_menu === $key || url_is($pattern));

    return '<a href="' . base_url($href) . '" class="' . $base . ' ' . ($on ? $on_cls : $off_cls) . '"' . ($on ? ' aria-current="page"' : '') . '>'
        . ($on ? '<span class="tw-absolute tw-bottom-2 tw-left-0 tw-top-2 tw-w-0.5 tw-rounded-full tw-bg-[#2563EB]"></span>' : '')
        . '<i data-lucide="' . esc($icon, 'attr') . '" class="tw-h-4 tw-w-4 tw-shrink-0 ' . ($on ? 'tw-text-blue-400' : '') . '"></i>'
        . '<span>' . esc($label) . '</span></a>';
};
?>
<aside class="sidebar tw-fixed tw-inset-y-0 tw-left-0 tw-z-30 tw-flex tw-h-screen tw-w-[260px] tw-shrink-0 -tw-translate-x-full tw-flex-col tw-overflow-y-auto tw-border-r tw-border-white/5 tw-bg-[#0F172A] tw-px-3.5 tw-py-5 tw-text-slate-200 tw-transition-transform tw-duration-300 lg:tw-sticky lg:tw-top-0 lg:tw-translate-x-0"
       :class="{ 'is-open !tw-translate-x-0': sidebarOpen }">
    <a href="<?= base_url('dashboard') ?>" class="tw-mb-8 tw-flex tw-items-center tw-gap-3 tw-px-3 tw-no-underline" style="text-decoration: none !important;">
        <span class="tw-grid tw-h-8 tw-w-8 tw-shrink-0 tw-place-items-center tw-rounded-lg tw-bg-[#2563EB] tw-text-white">
            <i data-lucide="package" class="tw-h-4 tw-w-4"></i>
        </span>
        <span class="tw-text-[15px] tw-font-semibold tw-tracking-tight tw-text-white">Toko Maju Jaya</span>
    </a>

    <nav class="tw-flex tw-flex-col tw-gap-1">
        <?= $item('dashboard', 'dashboard*', 'dashboard', 'layout-grid', 'Dashboard') ?>
        <?= $item('items', 'items*', 'items/page', 'package', 'Data Barang') ?>
        <?= $item('transactions', 'transactions*', 'transactions/page', 'arrow-left-right', 'Transaksi Stok') ?>

        <?php if ($is_admin): ?>
            <div class="tw-mb-1 tw-mt-6 tw-flex tw-items-center tw-gap-2 tw-border-t tw-border-white/10 tw-px-3 tw-pt-5 tw-text-xs tw-font-medium tw-text-slate-500">
                <i data-lucide="shield-check" class="tw-h-3.5 tw-w-3.5"></i> Menu Admin
            </div>
            <?= $item('categories', 'categories*', 'categories/page', 'tags', 'Kategori') ?>
            <?= $item('suppliers', 'suppliers*', 'suppliers/page', 'truck', 'Supplier') ?>
            <?= $item('users', 'users*', 'users/page', 'users', 'Kelola User') ?>
        <?php endif; ?>
    </nav>

    <div class="tw-mt-auto tw-rounded-xl tw-border tw-border-white/10 tw-bg-white/5 tw-p-3.5">
        <div class="tw-flex tw-items-center tw-gap-2 tw-text-[13px] tw-font-medium tw-text-white">
            <i data-lucide="<?= $is_admin ? 'shield-check' : 'user-round' ?>" class="tw-h-4 tw-w-4 tw-text-blue-400"></i>
            <?= $is_admin ? 'Akses Admin' : 'Akses Staff Gudang' ?>
        </div>
        <p class="tw-mb-0 tw-mt-1 tw-text-xs tw-leading-relaxed tw-text-slate-400">
            <?= $is_admin ? 'Kelola master data dan pengguna.' : 'Catat transaksi dan pantau stok.' ?>
        </p>
    </div>
</aside>