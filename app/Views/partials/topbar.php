<?php // File: app/Views/partials/topbar.php
$user_name = session()->get('name') ?? 'Pengguna';
$user_role = session()->get('role') ?? 'staff';
$initial   = strtoupper(mb_substr(trim($user_name), 0, 1));
?>
<header class="topbar tw-sticky tw-top-0 tw-z-20 tw-flex tw-h-16 tw-items-center tw-justify-between tw-border-b tw-border-slate-200/80 tw-bg-[#F8FAFC]/85 tw-px-6 tw-backdrop-blur-md lg:tw-px-8">
    <div class="tw-flex tw-items-center tw-gap-3">
        <button type="button" @click="sidebarOpen = !sidebarOpen" aria-label="Buka menu"
                class="tw-grid tw-h-9 tw-w-9 tw-place-items-center tw-rounded-lg tw-border tw-border-slate-200 tw-bg-white tw-text-slate-600 lg:tw-hidden">
            <i data-lucide="menu" class="tw-h-4 tw-w-4"></i>
        </button>
        <div class="tw-flex tw-items-center tw-gap-2 tw-text-[13px] tw-text-slate-500">
            <span>WMS</span>
            <i data-lucide="chevron-right" class="tw-h-3.5 tw-w-3.5 tw-text-slate-400"></i>
            <span class="tw-font-semibold tw-text-slate-900"><?= esc($title ?? 'Dashboard') ?></span>
        </div>
    </div>

    <div class="tw-flex tw-items-center tw-gap-3">
        <div class="tw-flex tw-items-center tw-gap-2.5 tw-rounded-full tw-border tw-border-slate-200/90 tw-bg-white tw-py-1 tw-pl-1.5 tw-pr-3">
            <span class="tw-grid tw-h-7 tw-w-7 tw-place-items-center tw-rounded-full tw-bg-blue-50 tw-text-xs tw-font-bold tw-text-blue-700">
                <?= esc($initial) ?>
            </span>
            <span class="tw-text-[13px] tw-font-medium tw-text-slate-700"><?= esc($user_name) ?></span>
            <span class="tw-inline-flex tw-items-center tw-gap-1 tw-rounded-full tw-bg-slate-900 tw-px-2 tw-py-0.5 tw-text-[11px] tw-font-medium tw-text-white">
                <i data-lucide="shield-check" class="tw-h-3 tw-w-3 tw-text-blue-400"></i>
                <?= esc(ucfirst($user_role)) ?>
            </span>
        </div>

        <form action="<?= base_url('logout') ?>" method="post" class="tw-m-0"
            onsubmit="event.preventDefault(); const btn = this.querySelector('button'); btn.disabled = true; fetch(this.action, { method: 'POST', body: new FormData(this), headers: { Accept: 'application/json' }, credentials: 'same-origin' }).finally(() => window.location.assign('<?= esc(base_url('login'), 'js') ?>'));">
            <?= csrf_field() ?>
            <button type="submit"
                    class="btn tw-group tw-inline-flex tw-h-9 tw-items-center tw-gap-2 tw-rounded-xl tw-px-3.5 tw-text-[13px] tw-font-semibold tw-transition-all tw-duration-200 active:tw-scale-95"
                    style="background-color: #ffffff; border: 1px solid #cbd5e1; color: #334155; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);"
                    onmouseover="this.style.backgroundColor='#fef2f2'; this.style.borderColor='#fecaca'; this.style.color='#dc2626';"
                    onmouseout="this.style.backgroundColor='#ffffff'; this.style.borderColor='#cbd5e1'; this.style.color='#334155';">
                <i data-lucide="log-out" class="tw-h-3.5 tw-w-3.5 tw-transition-transform tw-duration-200 group-hover:tw-translate-x-0.5"></i>
                <span>Logout</span>
            </button>
        </form>
    </div>
</header>