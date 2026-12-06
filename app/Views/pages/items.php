<?php // File: app/Views/pages/items.php
$title       = $title ?? 'Data Barang';
$active_menu = $active_menu ?? 'items';
$isAdmin     = session()->get('role') === 'admin';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="items" data-is-admin="<?= $isAdmin ? 'true' : 'false' ?>" data-stagger>
    <div class="tw-flex tw-flex-wrap tw-items-end tw-justify-between tw-gap-4">
        <div>
            <h2 class="page-heading">Data Barang</h2>
            <p class="page-sub"><span class="num" data-total>–</span> barang terdaftar</p>
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-primary-ui cta-btn" data-action="add">
                <i data-lucide="plus"></i> Tambah Barang
            </button>
        <?php endif; ?>
    </div>

    <div class="tw-flex tw-flex-wrap tw-gap-2">
        <div class="field-wrap">
            <i data-lucide="tags" class="field-icon"></i>
            <select class="form-select filter-control" data-category-filter aria-label="Filter kategori">
                <option value="">Semua kategori</option>
            </select>
        </div>
        <div class="field-wrap">
            <i data-lucide="search" class="field-icon"></i>
            <input class="form-control search-control" type="search" data-search placeholder="Cari kode / nama barang">
        </div>
    </div>

    <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>

    <div class="tw-overflow-hidden tw-rounded-xl tw-border tw-border-slate-200/80 tw-bg-white">
        <div class="table-responsive">
            <table class="table table-ui align-middle mb-0">
                <thead>
                    <tr>
                        <th>No</th><th>Kode</th><th>Nama</th><th>Kategori</th><th>Supplier</th>
                        <th>Satuan</th><th>Stok</th><th>Stok Min</th><th>Harga Beli</th><th>Harga Jual</th>
                        <?php if ($isAdmin): ?><th>Aksi</th><?php endif; ?>
                    </tr>
                </thead>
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