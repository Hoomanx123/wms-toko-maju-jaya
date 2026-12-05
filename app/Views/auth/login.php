<?php // File: app/Views/auth/login.php ?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<h1 class="h4 fw-semibold mb-1">Login Toko Maju Jaya</h1>
<p class="text-muted mb-4">Sistem Informasi Manajemen Gudang</p>

<form action="<?= base_url('login') ?>" method="post" data-api-auth
      data-success-redirect="<?= esc(base_url('dashboard'), 'attr') ?>">
    <?= csrf_field() ?>

    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" id="email" name="email" class="form-control"
               placeholder="nama@email.com" value="<?= esc(old('email')) ?>" required>
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="********" required>
    </div>

    <div class="alert d-none" role="alert" aria-live="polite" data-form-feedback></div>
    <?= $this->include('partials/alerts') ?>

    <button type="submit" class="btn btn-primary-ui w-100">Login</button>

    <p class="text-center text-muted mt-3 mb-0">
        Belum punya akun? <a href="<?= base_url('register') ?>" class="fw-bold text-decoration-none text-dark">Register</a>
    </p>
</form>
<?= $this->endSection() ?>