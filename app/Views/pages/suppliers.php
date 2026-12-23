<?php // File: app/Views/pages/suppliers.php
echo view('react/shell', [
    'ui_page'     => 'suppliers',
    'title'       => $title ?? 'Supplier',
    'active_menu' => $active_menu ?? 'suppliers',
]);
