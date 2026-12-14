<?php // File: app/Views/pages/categories.php
$title       = $title ?? 'Kategori';
$active_menu = $active_menu ?? 'categories';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="categories" data-stagger>
    <div class="tw-flex tw-flex-wrap tw-items-end tw-justify-between tw-gap-4">
        <div>
            <h2 class="page-heading">Kategori Barang</h2>
            <p class="page-sub"><span class="num" data-total>–</span> kategori terdaftar</p>
        </div>
        <button type="button" class="btn-soft" data-action="add">
            <i data-lucide="plus"></i> Tambah Kategori   <!-- atau: Tambah Supplier -->
        </button>
    </div>

    <div class="field-wrap tw-w-fit">
        <i data-lucide="search" class="field-icon"></i>
        <input class="form-control search-control" type="search" data-search placeholder="Cari kategori">
    </div>

    <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>

    <div class="tw-overflow-hidden tw-rounded-xl tw-border tw-border-slate-200/80 tw-bg-white">
        <div class="table-responsive">
            <table class="table table-ui align-middle mb-0">
                <thead><tr><th>No</th><th>Nama Kategori</th><th>Keterangan</th><th>Jumlah Barang</th><th>Aksi</th></tr></thead>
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