<?php // File: app/Views/dashboard/index.php

$title              = 'Dashboard Gudang';
$active_menu        = 'dashboard';
$total_items        = $total_items ?? 0;
$total_stock        = $total_stock ?? 0;
$low_stock_count    = $low_stock_count ?? 0;
$today_transactions = $today_transactions ?? 0;
$low_stock_items    = $low_stock_items ?? [];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card-ui h-100">
            <div class="kpi-label">Total Jenis Barang</div>
            <div class="kpi-value"><?= esc($total_items) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-ui h-100">
            <div class="kpi-label">Total Stok</div>
            <div class="kpi-value"><?= esc($total_stock) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-ui h-100 <?= $low_stock_count > 0 ? 'kpi-warning' : '' ?>">
            <div class="kpi-label">Barang Stok Menipis</div>
            <div class="kpi-value"><?= esc($low_stock_count) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card-ui h-100">
            <div class="kpi-label">Transaksi Hari Ini</div>
            <div class="kpi-value"><?= esc($today_transactions) ?></div>
        </div>
    </div>
</div>

<h2 class="h6 fw-semibold mb-3">Peringatan Stok Menipis</h2>
<div class="card-ui p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-ui align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Satuan</th>
                    <th>Stok</th>
                    <th>Stok Minimum</th>
                    <th>Supplier</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($low_stock_items)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-check-circle fs-4 d-block mb-2"></i>
                            Semua stok barang dalam kondisi aman.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($low_stock_items as $item): ?>
                        <tr>
                            <td><?= esc($item['code'] ?? '-') ?></td>
                            <td><?= esc($item['name'] ?? '-') ?></td>
                            <td><?= esc($item['unit'] ?? '-') ?></td>
                            <td class="text-danger fw-bold"><?= esc($item['stock'] ?? 0) ?></td>
                            <td><?= esc($item['min_stock'] ?? 0) ?></td>
                            <td><?= esc($item['supplier_name'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>