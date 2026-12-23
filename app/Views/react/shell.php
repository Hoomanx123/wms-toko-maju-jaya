<?php
use App\Libraries\AvatarService;
use App\Models\UserModel;

helper('vite');

$uiPage     = $ui_page ?? 'dashboard';
$pageTitle  = $title ?? 'Dashboard';
$activeMenu = $active_menu ?? $uiPage;
$baseUrl    = rtrim(base_url('/'), '/') . '/';

$userId = session()->get('user_id');
$user   = null;
if ($userId) {
    $avatarPath = model(UserModel::class)->getAvatarPath((int) $userId);
    $user       = [
        'id'         => (int) $userId,
        'name'       => (string) (session()->get('name') ?? 'Pengguna'),
        'email'      => (string) (session()->get('email') ?? ''),
        'role'       => (string) (session()->get('role') ?? 'staff'),
        'avatar_url' => AvatarService::buildUrl($avatarPath),
    ];
}

$flashErrors = session()->getFlashdata('errors');
$flash = [
    'success' => session()->getFlashdata('success'),
    'error'   => session()->getFlashdata('error'),
    'errors'  => is_array($flashErrors) ? array_values($flashErrors) : [],
];

$registrationOpen = filter_var(env('auth.allowRegistration', false), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;

$bootstrap = [
    'baseUrl'          => $baseUrl,
    'page'             => $uiPage,
    'title'            => $pageTitle,
    'active'           => $activeMenu,
    'user'             => $user,
    'flash'            => $flash,
    'dashboard'        => $dashboard ?? null,
    'registrationOpen' => $registrationOpen,
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base-url" content="<?= esc($baseUrl, 'attr') ?>">
    <title><?= esc($pageTitle) ?> — Maju Jaya WMS</title>
    <meta name="description" content="Sistem informasi manajemen gudang Toko Maju Jaya untuk memantau stok barang, transaksi masuk dan keluar, peringatan stok menipis, tanggal kadaluarsa, serta laporan inventaris.">
    <meta name="theme-color" content="#0F172A">
    <link rel="icon" type="image/svg+xml" href="<?= esc(base_url('favicon.svg'), 'attr') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= esc(base_url('favicon-32x32.png'), 'attr') ?>">
    <link rel="alternate icon" href="<?= esc(base_url('favicon.ico'), 'attr') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= esc(base_url('apple-touch-icon.png'), 'attr') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,500..800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?= vite_assets('resources/ts/main.tsx') ?>
</head>
<body>
    <div id="app" data-ui-page="<?= esc($uiPage, 'attr') ?>"></div>
    <script id="app-bootstrap" type="application/json"><?= json_encode($bootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
</body>
</html>
