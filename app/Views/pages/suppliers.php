<?php
$title       = $title ?? 'Supplier';
$active_menu = $active_menu ?? 'suppliers';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="suppliers">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <input class="form-control search-control" type="search" data-search placeholder="Cari nama / telepon supplier">
        <button type="button" class="btn btn-primary-ui" data-action="add"><i class="bi bi-plus-lg"></i> Tambah Supplier</button>
    </div>
    <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>
    <div class="card-ui p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-ui align-middle mb-0">
                <thead><tr><th>No</th><th>Nama Supplier</th><th>Telepon</th><th>Alamat</th><th>Jumlah Barang</th><th>Aksi</th></tr></thead>
                <tbody data-table-body></tbody>
            </table>
        </div>
    </div>
    <div class="d-flex justify-content-end align-items-center gap-2 mt-3" data-pagination></div>
    <div data-modal-root></div>
</div>
<?= $this->endSection() ?>
