<?php // File: app/Views/pages/categories.php
echo view('react/shell', [
    'ui_page'     => 'categories',
    'title'       => $title ?? 'Kategori',
    'active_menu' => $active_menu ?? 'categories',
]);
