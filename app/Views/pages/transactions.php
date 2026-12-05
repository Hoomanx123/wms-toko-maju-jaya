<?php
$title       = $title ?? 'Transaksi Stok';
$active_menu = $active_menu ?? 'transactions';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="transactions">
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card-ui">
                <h2 class="h6 fw-semibold mb-3">Input Transaksi</h2>
                <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>
                <form data-transaction-form>
                    <div class="mb-3">
                        <label class="form-label" for="transaction-type">Jenis Transaksi</label>
                        <select class="form-select" id="transaction-type" name="type" required>
                            <option value="in">Barang Masuk</option>
                            <option value="out">Barang Keluar</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="transaction-item">Barang</label>
                        <select class="form-select" id="transaction-item" name="item_id" required>
                            <option value="">Pilih barang</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="transaction-quantity">Jumlah</label>
                        <input class="form-control" id="transaction-quantity" name="quantity" type="number" min="1" step="1" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="transaction-date">Tanggal</label>
                        <input class="form-control" id="transaction-date" name="transaction_date" type="date" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="transaction-notes">Catatan (opsional)</label>
                        <textarea class="form-control" id="transaction-notes" name="notes" rows="2" maxlength="255" placeholder="Mis. nomor nota supplier"></textarea>
                    </div>
                    <button class="btn btn-primary-ui w-100" type="submit">Simpan Transaksi</button>
                </form>
            </div>
        </div>
        <div class="col-lg-8">
            <h2 class="h6 fw-semibold mb-3">Riwayat Mutasi</h2>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <select class="form-select filter-control" data-filter="type" aria-label="Filter jenis transaksi">
                    <option value="">Semua jenis</option>
                    <option value="in">Masuk</option>
                    <option value="out">Keluar</option>
                </select>
                <input class="form-control filter-control" type="date" data-filter="date_from" aria-label="Tanggal mulai">
                <input class="form-control filter-control" type="date" data-filter="date_to" aria-label="Tanggal akhir">
            </div>
            <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>
            <div class="card-ui p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-ui align-middle mb-0">
                        <thead>
                            <tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Pencatat</th><th>Catatan</th></tr>
                        </thead>
                        <tbody data-table-body></tbody>
                    </table>
                </div>
            </div>
            <div class="d-flex justify-content-end align-items-center gap-2 mt-3" data-pagination></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
