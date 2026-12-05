<?php
$title       = $title ?? 'Kelola User';
$active_menu = $active_menu ?? 'users';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="users">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <input class="form-control search-control" type="search" data-search placeholder="Cari nama / email">
            <select class="form-select filter-control" data-role-filter aria-label="Filter role">
                <option value="">Semua role</option>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
            </select>
        </div>
    </div>
    <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>
    <div class="card-ui p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-ui align-middle mb-0">
                <thead><tr><th>No</th><th>Nama</th><th>Email</th><th>Role</th><th>Terdaftar</th><th>Aksi</th></tr></thead>
                <tbody data-table-body></tbody>
            </table>
        </div>
    </div>
    <div class="d-flex justify-content-end align-items-center gap-2 mt-3" data-pagination></div>
</div>
<?= $this->endSection() ?>
