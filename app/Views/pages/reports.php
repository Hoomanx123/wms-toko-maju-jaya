<?php // File: app/Views/pages/reports.php
echo view('react/shell', [
    'ui_page'     => 'reports',
    'title'       => $title ?? 'Laporan Gudang',
    'active_menu' => $active_menu ?? 'reports',
]);
