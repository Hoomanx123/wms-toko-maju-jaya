<?php // File: app/Views/pages/transactions.php
echo view('react/shell', [
    'ui_page'     => 'transactions',
    'title'       => $title ?? 'Transaksi Stok',
    'active_menu' => $active_menu ?? 'transactions',
]);
