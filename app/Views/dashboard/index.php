<?php // File: app/Views/dashboard/index.php

$title              = 'Dashboard Gudang';
$active_menu        = 'dashboard';
$total_items        = $total_items ?? 0;
$total_stock        = $total_stock ?? 0;
$low_stock_count    = $low_stock_count ?? 0;
$today_transactions = $today_transactions ?? 0;
$low_stock_items    = $low_stock_items ?? [];
$has_low            = $low_stock_count > 0;

// Hanya untuk tampilan panel progress: urut dari yang paling kritis, maksimal 5.
$low_ranked = $low_stock_items;
usort($low_ranked, static function (array $a, array $b): int {
    $ra = (int) ($a['stock'] ?? 0) / max(1, (int) ($a['min_stock'] ?? 1));
    $rb = (int) ($b['stock'] ?? 0) / max(1, (int) ($b['min_stock'] ?? 1));

    return $ra <=> $rb;
});
$low_top  = array_slice($low_ranked, 0, 5);
$low_more = max(0, count($low_ranked) - count($low_top));

$label_cls = 'tw-text-[13px] tw-text-slate-500';
$card_cols = 'tw-col-span-12 sm:tw-col-span-6 lg:tw-col-span-3';
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div data-dashboard>

    <!-- Baris atas: 4 KPI (tilt 3D) -->
    <div class="tw-mb-4 tw-grid tw-grid-cols-12 tw-gap-4" data-stagger>

        <div class="<?= $card_cols ?>">
            <div class="atropos"><div class="atropos-scale"><div class="atropos-rotate"><div class="atropos-inner">
                <div class="card-ui">
                    <div class="tw-flex tw-items-start tw-justify-between">
                        <span class="<?= $label_cls ?>">Total Barang</span>
                        <span class="tw-grid tw-h-9 tw-w-9 tw-place-items-center tw-rounded-lg tw-bg-blue-50 tw-text-blue-600" data-atropos-offset="6">
                            <i data-lucide="package" class="tw-h-4 tw-w-4"></i>
                        </span>
                    </div>
                    <div class="num tw-mt-6 tw-text-[40px] tw-font-semibold tw-leading-none tw-tracking-tight"><span data-count="<?= (int) $total_items ?>"><?= esc($total_items) ?></span></div>
                    <div class="tw-mt-2 tw-text-xs tw-text-slate-500">Jenis barang · <span class="num"><?= esc($total_stock) ?></span> unit stok</div>
                </div>
            </div></div></div></div>
        </div>

        <div class="<?= $card_cols ?>">
            <div class="atropos"><div class="atropos-scale"><div class="atropos-rotate"><div class="atropos-inner">
                <div class="card-ui">
                    <div class="tw-flex tw-items-start tw-justify-between">
                        <span class="<?= $label_cls ?>">Stok Masuk Hari Ini</span>
                        <span class="tw-grid tw-h-9 tw-w-9 tw-place-items-center tw-rounded-lg tw-bg-emerald-50 tw-text-emerald-600" data-atropos-offset="6">
                            <i data-lucide="package-plus" class="tw-h-4 tw-w-4"></i>
                        </span>
                    </div>
                    <div class="num tw-mt-6 tw-text-[40px] tw-font-semibold tw-leading-none tw-tracking-tight"><span data-kpi="in">–</span></div>
                    <div class="tw-mt-2 tw-text-xs tw-text-slate-500">Unit barang masuk</div>
                </div>
            </div></div></div></div>
        </div>

        <div class="<?= $card_cols ?>">
            <div class="atropos"><div class="atropos-scale"><div class="atropos-rotate"><div class="atropos-inner">
                <div class="card-ui">
                    <div class="tw-flex tw-items-start tw-justify-between">
                        <span class="<?= $label_cls ?>">Stok Keluar Hari Ini</span>
                        <span class="tw-grid tw-h-9 tw-w-9 tw-place-items-center tw-rounded-lg tw-bg-amber-50 tw-text-amber-600" data-atropos-offset="6">
                            <i data-lucide="package-minus" class="tw-h-4 tw-w-4"></i>
                        </span>
                    </div>
                    <div class="num tw-mt-6 tw-text-[40px] tw-font-semibold tw-leading-none tw-tracking-tight"><span data-kpi="out">–</span></div>
                    <div class="tw-mt-2 tw-text-xs tw-text-slate-500">Unit barang keluar</div>
                </div>
            </div></div></div></div>
        </div>

        <div class="<?= $card_cols ?>">
            <div class="atropos"><div class="atropos-scale"><div class="atropos-rotate"><div class="atropos-inner">
                <div class="card-ui <?= $has_low ? 'kpi-danger' : '' ?>">
                    <div class="tw-flex tw-items-start tw-justify-between">
                        <span class="<?= $label_cls ?>">Peringatan Stok Menipis</span>
                        <span class="tw-relative tw-grid tw-h-9 tw-w-9 tw-place-items-center tw-rounded-lg <?= $has_low ? 'tw-bg-red-50 tw-text-red-600' : 'tw-bg-slate-100 tw-text-slate-500' ?>" data-atropos-offset="6">
                            <i data-lucide="triangle-alert" class="tw-h-4 tw-w-4"></i>
                            <?php if ($has_low): ?>
                                <span class="fx-pulse-dot tw-absolute -tw-right-0.5 -tw-top-0.5 tw-h-2.5 tw-w-2.5 tw-rounded-full tw-bg-red-500"></span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="num tw-mt-6 tw-text-[40px] tw-font-semibold tw-leading-none tw-tracking-tight <?= $has_low ? 'tw-text-red-600' : '' ?>"><span data-count="<?= (int) $low_stock_count ?>"><?= esc($low_stock_count) ?></span></div>
                    <div class="tw-mt-2 tw-text-xs <?= $has_low ? 'tw-text-red-600' : 'tw-text-slate-500' ?>"><?= $has_low ? 'Perlu dipesan ulang' : 'Semua stok aman' ?></div>
                </div>
            </div></div></div></div>
        </div>
    </div>

    <!-- Baris tengah: aktivitas (8) + ringkasan stok menipis (4) -->
    <div class="tw-mb-4 tw-grid tw-grid-cols-12 tw-gap-4" data-reveal>

        <div class="tw-col-span-12 lg:tw-col-span-8">
            <div class="card-ui tw-h-full tw-p-0 tw-overflow-hidden">
                <div class="tw-flex tw-flex-wrap tw-items-center tw-justify-between tw-gap-3 tw-px-6 tw-pb-4 tw-pt-5">
                    <div>
                        <h2 class="tw-m-0 tw-text-[15px] tw-font-semibold">Aktivitas Transaksi Stok Terbaru</h2>
                        <p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-slate-500"><span class="num"><?= esc($today_transactions) ?></span> transaksi tercatat hari ini</p>
                    </div>
                    <div class="tw-flex tw-items-center tw-gap-2">
                        <button type="button" class="chip is-active" data-activity-filter="all">Semua</button>
                        <button type="button" class="chip" data-activity-filter="in">Masuk</button>
                        <button type="button" class="chip" data-activity-filter="out">Keluar</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-ui align-middle mb-0">
                        <thead>
                            <tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Pencatat</th></tr>
                        </thead>
                        <tbody data-table-body data-activity-body>
                            <tr><td colspan="5" class="text-center py-5 activity-empty">Memuat aktivitas…</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="tw-border-t tw-border-slate-200/80 tw-px-6 tw-py-3 tw-text-right">
                    <a href="<?= base_url('transactions/page') ?>" class="tw-inline-flex tw-items-center tw-gap-1 tw-text-[13px] tw-font-medium tw-text-[#2563EB] tw-no-underline hover:tw-underline">
                        Lihat semua transaksi <i data-lucide="arrow-right" class="tw-h-3.5 tw-w-3.5"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="tw-col-span-12 lg:tw-col-span-4">
            <div class="card-ui tw-h-full">
                <div class="tw-mb-5 tw-flex tw-items-start tw-justify-between">
                    <div>
                        <h2 class="tw-m-0 tw-text-[15px] tw-font-semibold">Ringkasan Stok Menipis</h2>
                        <p class="tw-mb-0 tw-mt-1 tw-text-xs tw-text-slate-500">Stok dibanding batas minimum</p>
                    </div>
                    <span class="num tw-rounded-full tw-border tw-px-2.5 tw-py-0.5 tw-text-xs <?= $has_low ? 'tw-border-red-200 tw-bg-red-50 tw-text-red-600' : 'tw-border-slate-200 tw-bg-slate-50 tw-text-slate-500' ?>"><?= esc($low_stock_count) ?></span>
                </div>

                <?php if (empty($low_top)): ?>
                    <div class="tw-py-8 tw-text-center tw-text-sm tw-text-slate-500">
                        <span class="tw-mx-auto tw-mb-3 tw-grid tw-h-11 tw-w-11 tw-place-items-center tw-rounded-full tw-border tw-border-slate-200 tw-bg-slate-50 tw-text-slate-500">
                            <i data-lucide="check" class="tw-h-5 tw-w-5"></i>
                        </span>
                        Semua stok barang dalam kondisi aman.
                    </div>
                <?php else: ?>
                    <ul class="tw-m-0 tw-flex tw-list-none tw-flex-col tw-gap-5 tw-p-0">
                        <?php foreach ($low_top as $i => $row):
                            $stock = (int) ($row['stock'] ?? 0);
                            $min   = (int) ($row['min_stock'] ?? 0);
                            $pct   = min(100, (int) round($stock / max(1, $min) * 100));
                            ?>
                            <li>
                                <div class="tw-mb-2 tw-flex tw-items-baseline tw-justify-between tw-gap-3">
                                    <span class="tw-truncate tw-text-[13px] tw-font-medium"><?= esc($row['name'] ?? '-') ?></span>
                                    <span class="num tw-shrink-0 tw-text-xs tw-text-slate-500"><span class="tw-font-semibold tw-text-slate-900"><?= esc($stock) ?></span> / <?= esc($min) ?> <?= esc($row['unit'] ?? '') ?></span>
                                </div>
                                <div class="bar-track">
                                    <div class="bar-fill <?= $pct <= 50 ? 'bar-red' : 'bar-amber' ?>" style="--w: <?= $pct ?>%; --i: <?= $i ?>"></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($low_more > 0): ?>
                        <p class="tw-mb-0 tw-mt-5 tw-text-xs tw-text-slate-500">+ <span class="num"><?= esc($low_more) ?></span> barang lain di tabel bawah</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Baris bawah: tabel peringatan stok menipis (sesuai proposal) -->
    <div class="tw-mb-3 tw-mt-8 tw-flex tw-items-center tw-justify-between" data-reveal>
        <h2 class="tw-m-0 tw-text-[15px] tw-font-semibold">Peringatan Stok Menipis</h2>
    </div>
    <div class="card-ui p-0 overflow-hidden" data-reveal>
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
                <tbody data-table-body>
                    <?php if (empty($low_stock_items)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <span class="tw-mx-auto tw-mb-3 tw-grid tw-h-11 tw-w-11 tw-place-items-center tw-rounded-full tw-border tw-border-slate-200 tw-bg-slate-50 tw-text-slate-500">
                                    <i data-lucide="check" class="tw-h-5 tw-w-5"></i>
                                </span>
                                Semua stok barang dalam kondisi aman.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($low_stock_items as $item): ?>
                            <tr>
                                <td class="num"><?= esc($item['code'] ?? '-') ?></td>
                                <td><?= esc($item['name'] ?? '-') ?></td>
                                <td><?= esc($item['unit'] ?? '-') ?></td>
                                <td class="text-danger fw-bold">
                                    <span class="num tw-rounded-full tw-border tw-border-red-200 tw-bg-red-50 tw-px-2.5 tw-py-0.5"><?= esc($item['stock'] ?? 0) ?></span>
                                </td>
                                <td class="num"><?= esc($item['min_stock'] ?? 0) ?></td>
                                <td><?= esc($item['supplier_name'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/dashboard.js') ?>" defer></script>
<?= $this->endSection() ?>