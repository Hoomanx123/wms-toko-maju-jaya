<?php // File: app/Views/partials/sidebar.php

$role        = session()->get('role');
$is_admin    = $role === 'admin';
$active_menu = $active_menu ?? '';
$user_name   = session()->get('name') ?? 'Pengguna';
$initial     = strtoupper(mb_substr(trim($user_name), 0, 1));

$item = static function (string $key, string $pattern, string $href, string $icon, string $label) use ($active_menu): string {
    $on = ($active_menu === $key || url_is($pattern));

    return '<a href="' . base_url($href) . '" class="nav-link' . ($on ? ' is-active' : '') . '"' . ($on ? ' aria-current="page"' : '') . '>'
        . '<i data-lucide="' . esc($icon, 'attr') . '"></i>'
        . '<span>' . esc($label) . '</span></a>';
};
?>
<aside class="sidebar" :class="{ 'is-open': sidebarOpen }">
    <a href="<?= base_url('dashboard') ?>" class="brand">
        <span class="brand-mark"><i data-lucide="package"></i></span>
        <span>
            <span class="brand-name">Toko Maju Jaya</span>
            <span class="brand-sub">Manajemen Gudang</span>
        </span>
    </a>

    <nav>
        <div class="nav-group">
            <?= $item('dashboard', 'dashboard*', 'dashboard', 'layout-grid', 'Dashboard') ?>
            <?= $item('items', 'items*', 'items/page', 'package', 'Data Barang') ?>
            <?= $item('transactions', 'transactions*', 'transactions/page', 'arrow-left-right', 'Transaksi Stok') ?>
        </div>

        <?php if ($is_admin): ?>
            <div class="nav-label">Menu Admin</div>
            <div class="nav-group">
                <?= $item('categories', 'categories*', 'categories/page', 'tags', 'Kategori') ?>
                <?= $item('suppliers', 'suppliers*', 'suppliers/page', 'truck', 'Supplier') ?>
                <?= $item('users', 'users*', 'users/page', 'users', 'Kelola User') ?>
            </div>
        <?php endif; ?>
    </nav>

    <div class="side-user">
        <span class="side-avatar"><?= esc($initial) ?></span>
        <span class="side-text">
            <span class="side-name"><?= esc($user_name) ?></span>
            <span class="side-role"><?= $is_admin ? 'Admin' : 'Staff Gudang' ?></span>
        </span>
    </div>
</aside>
