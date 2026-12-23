<?php // File: app/Views/pages/users.php
echo view('react/shell', [
    'ui_page'     => 'users',
    'title'       => $title ?? 'Kelola User',
    'active_menu' => $active_menu ?? 'users',
]);
