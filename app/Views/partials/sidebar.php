<?php // File: app/Views/partials/sidebar.php

$role = session()->get('role');
$active_menu = $active_menu ?? '';

$is_active = static fn (string $key, string $pattern): string =>
    ($active_menu === $key || url_is($pattern)) ? 'active' : '';
?>
<aside class="sidebar">
    <div class="sidebar-brand">Toko Maju Jaya</div>

    <nav>
        <a href="<?= base_url('dashboard') ?>" class="sidebar-item <?= $is_active('dashboard', 'dashboard*') ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="<?= base_url('items/page') ?>" class="sidebar-item <?= $is_active('items', 'items*') ?>">
            <i class="bi bi-box-seam"></i> Data Barang
        </a>
        <a href="<?= base_url('transactions/page') ?>" class="sidebar-item <?= $is_active('transactions', 'transactions*') ?>">
            <i class="bi bi-arrow-left-right"></i> Transaksi Stok
        </a>

        <?php if ($role === 'admin'): ?>
            <div class="sidebar-label">Admin</div>
            <a href="<?= base_url('categories/page') ?>" class="sidebar-item <?= $is_active('categories', 'categories*') ?>">
                <i class="bi bi-tags"></i> Kategori
            </a>
            <a href="<?= base_url('suppliers/page') ?>" class="sidebar-item <?= $is_active('suppliers', 'suppliers*') ?>">
                <i class="bi bi-truck"></i> Supplier
            </a>
            <a href="<?= base_url('users/page') ?>" class="sidebar-item <?= $is_active('users', 'users*') ?>">
                <i class="bi bi-people"></i> Kelola User
            </a>
        <?php endif; ?>
    </nav>
</aside>