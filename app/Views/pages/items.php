<?php
$title       = $title ?? 'Data Barang';
$active_menu = $active_menu ?? 'items';
$isAdmin     = session()->get('role') === 'admin';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="items" data-is-admin="<?= $isAdmin ? 'true' : 'false' ?>">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex flex-wrap gap-2">
            <select class="form-select filter-control" data-category-filter aria-label="Filter kategori">
                <option value="">Semua kategori</option>
            </select>
            <input class="form-control search-control" type="search" data-search placeholder="Cari kode / nama barang">
        </div>
        <?php if ($isAdmin): ?>
            <button type="button" class="btn btn-primary-ui" data-action="add">
                <i class="bi bi-plus-lg"></i> Tambah Barang
            </button>
        <?php endif; ?>
    </div>

    <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>
    <div class="card-ui p-0 overflow-hidden">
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
    <div class="d-flex justify-content-end align-items-center gap-2 mt-3" data-pagination></div>
    <div data-modal-root></div>
</div>
<?= $this->endSection() ?>
