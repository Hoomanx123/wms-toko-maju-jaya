<?php // File: app/Views/pages/items.php
echo view('react/shell', [
    'ui_page'     => 'items',
    'title'       => $title ?? 'Data Barang',
    'active_menu' => $active_menu ?? 'items',
]);
