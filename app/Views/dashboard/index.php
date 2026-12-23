<?php // File: app/Views/dashboard/index.php
$dashboardPayload = [
    'total_items'         => (int) ($total_items ?? 0),
    'total_stock'         => (int) ($total_stock ?? 0),
    'low_stock_count'     => (int) ($low_stock_count ?? 0),
    'expired_count'       => (int) ($expired_count ?? 0),
    'expiring_soon_count' => (int) ($expiring_soon_count ?? 0),
    'today_transactions'  => (int) ($today_transactions ?? 0),
    'today_in'            => (int) ($today_in ?? 0),
    'today_out'           => (int) ($today_out ?? 0),
    'low_stock_items'     => array_values($low_stock_items ?? []),
    'expiring_items'      => array_values($expiring_items ?? []),
];

if (isset($total_inventory_value)) {
    $dashboardPayload['total_inventory_value'] = (float) $total_inventory_value;
}
if (isset($total_potential_revenue)) {
    $dashboardPayload['total_potential_revenue'] = (float) $total_potential_revenue;
}

echo view('react/shell', [
    'ui_page'     => 'dashboard',
    'title'       => $title ?? 'Dashboard Gudang',
    'active_menu' => 'dashboard',
    'dashboard'   => $dashboardPayload,
]);
