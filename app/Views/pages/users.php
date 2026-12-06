<?php // File: app/Views/pages/users.php
$title       = $title ?? 'Kelola User';
$active_menu = $active_menu ?? 'users';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="users" data-stagger>
    <div>
        <h2 class="page-heading">Kelola User</h2>
        <p class="page-sub"><span class="num" data-total>–</span> pengguna terdaftar</p>
    </div>

    <div class="tw-flex tw-flex-wrap tw-gap-2">
        <div class="field-wrap">
            <i data-lucide="search" class="field-icon"></i>
            <input class="form-control search-control" type="search" data-search placeholder="Cari nama / email">
        </div>
        <div class="field-wrap">
            <i data-lucide="shield-check" class="field-icon"></i>
            <select class="form-select filter-control" data-role-filter aria-label="Filter role">
                <option value="">Semua role</option>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
            </select>
        </div>
    </div>

    <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>

    <div class="tw-overflow-hidden tw-rounded-xl tw-border tw-border-slate-200/80 tw-bg-white">
        <div class="table-responsive">
            <table class="table table-ui align-middle mb-0">
                <thead><tr><th>No</th><th>Nama</th><th>Email</th><th>Role</th><th>Terdaftar</th><th>Aksi</th></tr></thead>
                <tbody data-table-body></tbody>
            </table>
        </div>
    </div>
    <div class="d-flex justify-content-end align-items-center gap-2" data-pagination></div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/crud-ui.js') ?>" defer></script>
<?= $this->endSection() ?>