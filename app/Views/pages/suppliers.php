<?php // File: app/Views/pages/suppliers.php
$title       = $title ?? 'Supplier';
$active_menu = $active_menu ?? 'suppliers';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="suppliers" data-stagger>
    <div class="tw-flex tw-flex-wrap tw-items-end tw-justify-between tw-gap-4">
        <div>
            <h2 class="page-heading">Supplier</h2>
            <p class="page-sub"><span class="num" data-total>–</span> supplier terdaftar</p>
        </div>
        <button type="button" class="btn btn-primary-ui cta-btn" data-action="add">
            <i data-lucide="plus"></i> Tambah Supplier
        </button>
    </div>

    <div class="field-wrap tw-w-fit">
        <i data-lucide="search" class="field-icon"></i>
        <input class="form-control search-control" type="search" data-search placeholder="Cari nama / telepon supplier">
    </div>

    <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>

    <div class="tw-overflow-hidden tw-rounded-xl tw-border tw-border-slate-200/80 tw-bg-white">
        <div class="table-responsive">
            <table class="table table-ui align-middle mb-0">
                <thead><tr><th>No</th><th>Nama Supplier</th><th>Telepon</th><th>Alamat</th><th>Jumlah Barang</th><th>Aksi</th></tr></thead>
                <tbody data-table-body></tbody>
            </table>
        </div>
    </div>
    <div class="d-flex justify-content-end align-items-center gap-2" data-pagination></div>
    <div data-modal-root></div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/crud-ui.js') ?>" defer></script>
<?= $this->endSection() ?>