<?php // File: app/Views/partials/topbar.php ?>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="menu-toggle" @click="sidebarOpen = !sidebarOpen" aria-label="Buka menu">
            <i data-lucide="menu"></i>
        </button>
        <div class="crumb">
            <span>WMS</span>
            <i data-lucide="chevron-right"></i>
            <strong><?= esc($title ?? 'Dashboard') ?></strong>
        </div>
    </div>

    <div class="topbar-right">
        <form action="<?= base_url('logout') ?>" method="post" class="m-0"
            onsubmit="event.preventDefault(); const btn = this.querySelector('button'); btn.disabled = true; fetch(this.action, { method: 'POST', body: new FormData(this), headers: { Accept: 'application/json' }, credentials: 'same-origin' }).finally(() => window.location.assign('<?= esc(base_url('login'), 'js') ?>'));">
            <?= csrf_field() ?>
            <button type="submit" class="btn-logout">
                <i data-lucide="log-out"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>
</header>
