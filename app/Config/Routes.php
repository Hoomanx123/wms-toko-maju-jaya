<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// File: app/Config/Routes.php
$routes->get('/', static fn () => redirect()->to('login'));
$routes->get('login', static fn () => view('auth/login', ['title' => 'Login']));
$routes->get('register', static fn () => view('auth/register', ['title' => 'Register']));
$routes->get('dashboard', static function () {
    return view('dashboard/index', [
        'total_items'        => 12,
        'total_stock'        => 340,
        'low_stock_count'    => 2,
        'today_transactions' => 5,
        'low_stock_items'    => [
            ['code' => 'BRG-001', 'name' => 'Beras 5kg', 'unit' => 'pcs', 'stock' => 3, 'min_stock' => 5, 'supplier_name' => 'PT Sumber Pangan'],
            ['code' => 'BRG-002', 'name' => 'Minyak Goreng', 'unit' => 'dus', 'stock' => 1, 'min_stock' => 4, 'supplier_name' => 'CV Makmur'],
        ],
    ]);
});
