<?php // File: app/Views/layouts/main.php ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base-url" content="<?= esc(rtrim(base_url('/'), '/') . '/', 'attr') ?>">
    <title><?= esc($title ?? 'Dashboard') ?> | Toko Maju Jaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,500..800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/atropos@2.0.2/atropos.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/notyf@3.10.0/notyf.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>tailwind.config = { prefix: 'tw-', corePlugins: { preflight: false } };</script>
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body>
    <div class="nav-progress" data-nav-progress aria-hidden="true"></div>

    <div class="app-shell" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
        <div class="app-overlay" x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"></div>

        <?= $this->include('partials/sidebar') ?>

        <div class="app-main">
            <?= $this->include('partials/topbar') ?>

            <main class="app-content">
                <div data-flash-source><?= $this->include('partials/alerts') ?></div>
                <div class="alert d-none" role="alert" aria-live="polite" data-global-feedback></div>
                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/lucide@0.462.0/dist/umd/lucide.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/atropos@2.0.2/atropos.min.js"></script>
    <script src="https://unpkg.com/splitting@1.0.6/dist/splitting.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/notyf@3.10.0/notyf.min.js"></script>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/ui.js') ?>" defer></script>
    <script src="<?= base_url('assets/js/shell.js') ?>" defer></script>
    <?= $this->renderSection('scripts') ?>
    <script src="<?= base_url('assets/js/page-fx.js') ?>" defer></script>
    <script>
        document.addEventListener('show.bs.modal', (e) => {
            document.documentElement.classList.add('lenis-stopped');
            e.target.querySelectorAll('.modal-body, .modal-content').forEach((el) => {
            el.setAttribute('data-lenis-prevent', '');
            el.addEventListener('wheel', (ev) => ev.stopPropagation(), { passive: true });
            });
        });
        document.addEventListener('hidden.bs.modal', () => {
            document.documentElement.classList.remove('lenis-stopped');
        });
    </script>
</body>
</html>
