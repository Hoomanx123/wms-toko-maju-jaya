<?php // File: app/Views/auth/register.php ?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<h1 class="h4 fw-semibold mb-1">Register Akun Baru</h1>
<p class="text-muted mb-4">Sistem Informasi Manajemen Gudang</p>

<form action="<?= base_url('register') ?>" method="post" data-api-auth>
    <?= csrf_field() ?>

    <div class="mb-3">
        <label for="name" class="form-label">Nama Lengkap</label>
        <input type="text" id="name" name="name" class="form-control"
               placeholder="Nama lengkap" minlength="3" maxlength="100"
               value="<?= esc(old('name')) ?>" required>
    </div>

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

    <div class="mb-3">
        <label for="password_confirm" class="form-label">Konfirmasi Password</label>
        <input type="password" id="password_confirm" name="password_confirm" class="form-control"
               placeholder="********" required>
    </div>

    <div class="alert d-none" role="alert" aria-live="polite" data-form-feedback></div>
    <?= $this->include('partials/alerts') ?>

    <button type="submit" class="btn btn-primary-ui w-100">Register</button>

    <p class="text-center text-muted mt-3 mb-0">
        Sudah punya akun? <a href="<?= base_url('login') ?>" class="fw-bold text-decoration-none text-dark">Login</a>
    </p>
</form>
<?= $this->endSection() ?>