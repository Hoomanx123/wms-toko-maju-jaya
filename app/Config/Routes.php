<?php

use App\Models\ItemModel;
use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Halaman UI yang sudah ada.
$routes->get('/', static fn () => redirect()->to('login'));
$routes->get('login', static fn () => view('auth/login', ['title' => 'Login']));
$routes->get('register', static fn () => view('auth/register', ['title' => 'Register']));
$routes->get('dashboard', static function () {
    $items = model(ItemModel::class);
    $data  = $items->summary();
    $data['low_stock_items'] = $items->lowStock();
    $data['title'] = 'Dashboard Gudang';

    return view('dashboard/index', $data);
}, ['filter' => 'auth:web']);

$adminPage = static function (string $page, string $title, string $activeMenu) {
    if (session()->get('role') !== 'admin') {
        session()->setFlashdata('error', 'Halaman ini hanya dapat diakses Admin.');

        return redirect()->to(site_url('dashboard'));
    }

    return view('pages/' . $page, [
        'title'       => $title,
        'active_menu' => $activeMenu,
    ]);
};

// Halaman UI terpisah dari endpoint JSON agar kontrak Backend 2 tetap utuh.
$routes->get('items/page', static fn () => view('pages/items', [
    'title'       => 'Data Barang',
    'active_menu' => 'items',
]), ['filter' => 'auth:web']);
$routes->get('transactions/page', static fn () => view('pages/transactions', [
    'title'       => 'Transaksi Stok',
    'active_menu' => 'transactions',
]), ['filter' => 'auth:web']);
$routes->get('categories/page', static fn () => $adminPage('categories', 'Kategori', 'categories'), ['filter' => 'auth:web']);
$routes->get('suppliers/page', static fn () => $adminPage('suppliers', 'Supplier', 'suppliers'), ['filter' => 'auth:web']);
$routes->get('users/page', static fn () => $adminPage('users', 'Kelola User', 'users'), ['filter' => 'auth:web']);

// Auth dan endpoint publik.
$routes->get('csrf', 'Auth::csrf');
$routes->post('login', 'Auth::login');
$routes->post('register', 'Auth::register');
$routes->post('logout', 'Auth::logout');

// Endpoint untuk pengguna yang sudah login.
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('me', 'Auth::me');
    $routes->get('categories/options', 'Categories::options');
    $routes->get('suppliers/options', 'Suppliers::options');

    $routes->get('items', 'Items::index');
    $routes->get('items/low-stock', 'Items::lowStock');
    $routes->get('items/summary', 'Items::summary');
    $routes->get('items/(:num)', 'Items::show/$1');

    $routes->get('transactions', 'Transactions::index');
    $routes->get('transactions/items', 'Transactions::itemOptions');
    $routes->post('transactions', 'Transactions::store');
});

// Endpoint khusus Admin.
$routes->group('', ['filter' => ['auth', 'role:admin']], static function ($routes) {
    $routes->post('items', 'Items::create');
    $routes->post('items/(:num)/update', 'Items::update/$1');
    $routes->post('items/(:num)/delete', 'Items::delete/$1');

    $routes->get('categories', 'Categories::index');
    $routes->get('categories/(:num)', 'Categories::show/$1');
    $routes->post('categories', 'Categories::create');
    $routes->post('categories/(:num)/update', 'Categories::update/$1');
    $routes->post('categories/(:num)/delete', 'Categories::delete/$1');

    $routes->get('suppliers', 'Suppliers::index');
    $routes->get('suppliers/(:num)', 'Suppliers::show/$1');
    $routes->post('suppliers', 'Suppliers::create');
    $routes->post('suppliers/(:num)/update', 'Suppliers::update/$1');
    $routes->post('suppliers/(:num)/delete', 'Suppliers::delete/$1');

    $routes->get('users', 'Users::index');
    $routes->get('users/(:num)', 'Users::show/$1');
    $routes->post('users/(:num)/role', 'Users::updateRole/$1');
    $routes->post('users/(:num)/delete', 'Users::delete/$1');
});
