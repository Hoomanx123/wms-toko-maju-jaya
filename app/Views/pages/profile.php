<?php // File: app/Views/pages/profile.php
echo view('react/shell', [
    'ui_page'     => 'profile',
    'title'       => $title ?? 'Profil Saya',
    'active_menu' => $active_menu ?? 'profile',
]);
