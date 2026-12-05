<?php // File: app/Views/layouts/main.php ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-base-url" content="<?= esc(base_url(), 'attr') ?>">
    <title><?= esc($title ?? 'Dashboard') ?> | Toko Maju Jaya</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
    <div class="app-shell">
        <?= $this->include('partials/sidebar') ?>

        <div class="app-main">
            <?= $this->include('partials/topbar') ?>

            <main class="app-content">
                <?= $this->include('partials/alerts') ?>
                <div class="alert d-none" role="alert" aria-live="polite" data-global-feedback></div>
                <?= $this->renderSection('content') ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('assets/js/app.js') ?>" defer></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>