<?php // File: app/Views/partials/topbar.php

$role      = session()->get('role');
$role_text = $role === 'admin' ? 'Admin' : 'Staff Gudang';
?>
<header class="topbar">
    <h1 class="page-title"><?= esc($title ?? 'Dashboard') ?></h1>

    <div class="d-flex align-items-center gap-3">
        <span class="user-name"><?= esc(session()->get('name') ?? 'Nama Pengguna') ?></span>
        <span class="role-badge"><?= esc($role_text) ?></span>
        <form action="<?= base_url('logout') ?>" method="post" data-api-logout>
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-box-arrow-right"></i> Logout
            </button>
        </form>
    </div>
</header>