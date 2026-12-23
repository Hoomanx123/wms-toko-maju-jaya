<?php // File: app/Views/auth/login.php
echo view('react/shell', [
    'ui_page' => 'login',
    'title'   => $title ?? 'Login',
]);
