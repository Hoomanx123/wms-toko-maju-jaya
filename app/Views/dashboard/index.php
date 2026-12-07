<?php // File: app/Views/dashboard/index.php

$title              = 'Dashboard Gudang';
$active_menu        = 'dashboard';
$total_items        = $total_items ?? 0;
$total_stock        = $total_stock ?? 0;
$low_stock_count    = $low_stock_count ?? 0;
$today_transactions = $today_transactions ?? 0;
$low_stock_items    = $low_stock_items ?? [];
$has_low            = $low_stock_count > 0;

$user_name  = trim((string) (session()->get('name') ?? ''));
$first_name = $user_name !== '' ? explode(' ', $user_name)[0] : '';

// Hanya untuk tampilan panel "Perlu dipesan ulang": urut dari yang paling kritis, maksimal 5.
$low_ranked = $low_stock_items;
usort($low_ranked, static function (array $a, array $b): int {
    $ra = (int) ($a['stock'] ?? 0) / max(1, (int) ($a['min_stock'] ?? 1));
    $rb = (int) ($b['stock'] ?? 0) / max(1, (int) ($b['min_stock'] ?? 1));

    return $ra <=> $rb;
});
$low_top  = array_slice($low_ranked, 0, 5);
$low_more = max(0, count($low_ranked) - count($low_top));
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="dash" data-dashboard>

    <header class="dash-head">
        <div>
            <h1 class="dash-title" data-greeting data-name="<?= esc($first_name, 'attr') ?>">Dashboard Gudang</h1>
            <p class="dash-date" data-today></p>
        </div>
        <a href="<?= base_url('transactions/page') ?>" class="btn-soft">
            <i data-lucide="plus"></i> Catat transaksi
        </a>
    </header>

    <div class="dash-grid" data-stagger>

        <!-- Peringatan: elemen utama halaman -->
        <div class="atropos"><div class="atropos-scale"><div class="atropos-rotate"><div class="atropos-inner">
        <section class="panel panel-alert" aria-labelledby="reorder-title">
            <?php if ($has_low): ?><div class="hazard" aria-hidden="true"></div><?php endif; ?>

            <div class="alert-head">
                <div>
                    <h2 class="panel-title" id="reorder-title">Perlu dipesan ulang</h2>
                    <p class="panel-sub">Stok sudah di batas minimum atau kurang</p>
                </div>
                <div>
                    <p class="alert-count <?= $has_low ? 'is-hot' : '' ?>" data-count="<?= (int) $low_stock_count ?>"><?= esc($low_stock_count) ?></p>
                    <span class="alert-count-label">barang</span>
                </div>
            </div>

            <?php if (empty($low_top)): ?>
                <div class="all-clear">
                    <span class="tick"><i data-lucide="check"></i></span>
                    <strong>Semua stok aman</strong>
                    Barang yang mencapai batas minimum akan muncul di sini.
                </div>
            <?php else: ?>
                <ul class="reorder">
                    <?php foreach ($low_top as $r => $row):
                        $stock  = (int) ($row['stock'] ?? 0);
                        $min    = (int) ($row['min_stock'] ?? 0);
                        $pct    = min(100, (int) round($stock / max(1, $min) * 100));
                        $filled = $stock > 0 ? (int) ceil($pct / 10) : 0;
                        $short  = max(0, $min - $stock);
                        ?>
                        <li style="--r: <?= $r ?>">
                            <span class="nm"><?= esc($row['name'] ?? '-') ?><small class="num"><?= esc($row['code'] ?? '') ?></small></span>
                            <span class="qty">
                                <?php if ($stock === 0): ?>
                                    <span class="short">Habis</span>
                                <?php else: ?>
                                    <b class="num"><?= esc($stock) ?></b> / <span class="num"><?= esc($min) ?></span> <?= esc($row['unit'] ?? '') ?>
                                    <?php if ($short > 0): ?><span class="short">(kurang <?= esc($short) ?>)</span><?php endif; ?>
                                <?php endif; ?>
                            </span>
                            <div class="gauge <?= $pct <= 50 ? 'is-crit' : '' ?>" role="img" aria-label="Stok <?= esc($stock, 'attr') ?> dari minimum <?= esc($min, 'attr') ?>">
                                <?php for ($k = 0; $k < 10; $k++): ?>
                                    <i class="<?= $k < $filled ? 'on' : '' ?>" style="--k: <?= $k ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="alert-foot">
                    <a href="#stok-menipis" class="link-arrow">
                        <?= $low_more > 0 ? 'Lihat ' . esc($low_more) . ' barang lain di tabel bawah' : 'Lihat tabel lengkap' ?>
                        <i data-lucide="arrow-down"></i>
                    </a>
                </div>
            <?php endif; ?>
        </section>
        </div></div></div></div>

        <div class="atropos"><div class="atropos-scale"><div class="atropos-rotate"><div class="atropos-inner">
        <section class="panel ledger" aria-labelledby="ledger-title">
            <div class="panel-head">
                <div>
                    <h2 class="panel-title" id="ledger-title">Ringkasan stok</h2>
                    <p class="panel-sub">Posisi gudang dan pergerakan hari ini</p>
                </div>
            </div>

            <div class="ledger-row">
                <div class="ledger-label">Total barang</div>
                <div class="ledger-val" data-count="<?= (int) $total_items ?>"><?= esc($total_items) ?></div>
                <div class="ledger-note"><span class="num"><?= esc($total_stock) ?></span> unit tersimpan di gudang</div>
            </div>
            <div class="ledger-row">
                <div class="ledger-label">Masuk hari ini</div>
                <div class="ledger-val is-in"><span class="sign">+</span><span data-kpi="in">–</span></div>
                <div class="ledger-note">Unit barang masuk</div>
            </div>
            <div class="ledger-row">
                <div class="ledger-label">Keluar hari ini</div>
                <div class="ledger-val"><span class="sign">−</span><span data-kpi="out">–</span></div>
                <div class="ledger-note">Unit barang keluar</div>
            </div>

            <div class="flow-wrap">
                <div class="flow" data-flow role="img" aria-label="Perbandingan barang masuk dan keluar hari ini">
                    <span class="flow-in" data-flow-in></span>
                    <span class="flow-out" data-flow-out></span>
                </div>
                <div class="flow-legend">
                    <span class="k-in">Masuk <b class="num" data-flow-in-pct>–</b></span>
                    <span class="k-out">Keluar <b class="num" data-flow-out-pct>–</b></span>
                </div>
            </div>
        </section>
        </div></div></div></div>
    </div>

        <!-- Aktivitas terbaru -->
        <section class="panel panel-wide" aria-labelledby="activity-title" data-reveal>
            <div class="panel-head">
                <div>
                    <h2 class="panel-title" id="activity-title">Aktivitas transaksi terbaru</h2>
                    <p class="panel-sub"><span class="num"><?= esc($today_transactions) ?></span> transaksi tercatat hari ini</p>
                </div>
                <div class="head-tools">
                    <div class="seg" data-seg data-idx="0" role="group" aria-label="Filter jenis transaksi">
                        <span class="seg-thumb" aria-hidden="true"></span>
                        <button type="button" class="is-active" data-activity-filter="all">Semua</button>
                        <button type="button" data-activity-filter="in">Masuk</button>
                        <button type="button" data-activity-filter="out">Keluar</button>
                    </div>
                    <button type="button" class="icon-action" data-refresh aria-label="Muat ulang data">
                        <i data-lucide="refresh-cw"></i>
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-ui align-middle mb-0">
                    <thead>
                        <tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Pencatat</th></tr>
                    </thead>
                    <tbody data-activity-body>
                        <tr><td colspan="5" class="activity-empty">Memuat aktivitas…</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="panel-foot">
                <a href="<?= base_url('transactions/page') ?>" class="link-arrow">
                    Lihat semua transaksi <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </section>

        <!-- Tabel peringatan stok menipis (sesuai proposal) -->
        <section class="panel panel-wide" id="stok-menipis" aria-labelledby="low-title" data-reveal>
            <div class="panel-head">
                <div>
                    <h2 class="panel-title" id="low-title">Peringatan stok menipis</h2>
                    <p class="panel-sub">Daftar lengkap barang yang perlu dipesan ulang</p>
                </div>
                <span class="count-flag num <?= $has_low ? '' : 'is-zero' ?>"><?= esc($low_stock_count) ?></span>
            </div>
            <div class="table-responsive">
                <table class="table table-ui align-middle mb-0 tbl-center-3-5">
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
                                <td colspan="6" class="p-0">
                                    <div class="all-clear">
                                        <span class="tick"><i data-lucide="check"></i></span>
                                        <strong>Semua stok aman</strong>
                                        Belum ada barang yang mencapai batas minimum.
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($low_stock_items as $item): ?>
                                <tr>
                                    <td class="num"><?= esc($item['code'] ?? '-') ?></td>
                                    <td class="fw-medium"><?= esc($item['name'] ?? '-') ?></td>
                                    <td><?= esc($item['unit'] ?? '-') ?></td>
                                    <td><span class="stock-pill num"><?= esc($item['stock'] ?? 0) ?></span></td>
                                    <td class="num"><?= esc($item['min_stock'] ?? 0) ?></td>
                                    <td><?= esc($item['supplier_name'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/dashboard.js') ?>" defer></script>
<?= $this->endSection() ?>
