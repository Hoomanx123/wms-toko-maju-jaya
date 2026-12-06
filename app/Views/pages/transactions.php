<?php // File: app/Views/pages/transactions.php
$title       = $title ?? 'Transaksi Stok';
$active_menu = $active_menu ?? 'transactions';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-ui-page="transactions" data-stagger>
    <div>
        <h2 class="page-heading">Transaksi Stok</h2>
        <p class="page-sub"><span class="num" data-total>–</span> riwayat mutasi tercatat</p>
    </div>

    <div class="tw-grid tw-grid-cols-12 tw-gap-4">
        <div class="tw-col-span-12 lg:tw-col-span-4">
            <div class="tw-rounded-xl tw-border tw-border-slate-200/80 tw-bg-white tw-p-6">
                <div class="tw-mb-5 tw-flex tw-items-center tw-gap-3">
                    <span class="tw-grid tw-h-9 tw-w-9 tw-place-items-center tw-rounded-lg tw-bg-blue-50 tw-text-blue-600">
                        <i data-lucide="arrow-left-right" class="tw-h-4 tw-w-4"></i>
                    </span>
                    <h3 class="tw-m-0 tw-text-[15px] tw-font-semibold">Input Transaksi</h3>
                </div>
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
                    <button class="btn btn-primary-ui cta-btn w-100" type="submit">Simpan Transaksi</button>
                </form>
            </div>
        </div>

        <div class="tw-col-span-12 lg:tw-col-span-8">
            <div class="tw-mb-3 tw-flex tw-flex-wrap tw-gap-2">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 14px;">
                    <div class="field-wrap" style="margin: 0;">
                        <i data-lucide="filter" class="field-icon"></i>
                        <select class="form-select filter-control" data-filter="type" aria-label="Filter jenis transaksi"
                                style="height: 38px; border-radius: 10px; font-size: 13px;">
                            <option value="">Semua jenis</option>
                            <option value="in">Masuk</option>
                            <option value="out">Keluar</option>
                        </select>
                    </div>

                    <div style="display: flex; align-items: center; gap: 6px;">
                        <label for="filter_date_from" style="margin: 0; font-size: 12.5px; font-weight: 600; color: #64748b; white-space: nowrap;">Dari:</label>
                        <input id="filter_date_from" class="form-control filter-control" type="date" data-filter="date_from" aria-label="Tanggal mulai"
                            style="width: 148px; height: 38px; border-radius: 10px; font-size: 13px;">
                    </div>

                    <div style="display: flex; align-items: center; gap: 6px;">
                        <label for="filter_date_to" style="margin: 0; font-size: 12.5px; font-weight: 600; color: #64748b; white-space: nowrap;">Sampai:</label>
                        <input id="filter_date_to" class="form-control filter-control" type="date" data-filter="date_to" aria-label="Tanggal akhir"
                            style="width: 148px; height: 38px; border-radius: 10px; font-size: 13px;">
                    </div>
                </div>
            </div>
            <div class="alert d-none" role="alert" aria-live="polite" data-feedback></div>
            <div class="tw-overflow-hidden tw-rounded-xl tw-border tw-border-slate-200/80 tw-bg-white">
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

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/crud-ui.js') ?>" defer></script>
<?= $this->endSection() ?>