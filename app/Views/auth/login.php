<?php // File: app/Views/auth/login.php ?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="auth-card">
    <span class="auth-badge">Portal Gudang</span>
    <h1 class="auth-title">Login Toko Maju Jaya</h1>
    <p class="auth-sub">Sistem Informasi Manajemen Gudang</p>

    <form action="<?= base_url('login') ?>" method="post" data-api-auth
          data-success-redirect="<?= esc(base_url('dashboard'), 'attr') ?>">
        <?= csrf_field() ?>

        <div class="f-group">
            <label for="email" class="f-label">Email</label>
            <div class="f-field">
                <i data-lucide="mail" class="f-ico"></i>
                <input type="email" id="email" name="email" class="f-input" autocomplete="email"
                       placeholder="nama@email.com" value="<?= esc(old('email')) ?>" required>
            </div>
        </div>

        <div class="f-group">
            <label for="password" class="f-label">Password</label>
            <div class="f-field">
                <i data-lucide="lock" class="f-ico"></i>
                <input type="password" id="password" name="password" class="f-input has-toggle"
                       autocomplete="current-password" placeholder="Masukkan password" required>
                <button type="button" class="f-toggle" data-toggle-password="password"
                        aria-label="Tampilkan password" aria-pressed="false">
                    <i data-lucide="eye" class="ico-show"></i>
                    <i data-lucide="eye-off" class="ico-hide"></i>
                </button>
            </div>
        </div>

        <div class="alert d-none" role="alert" aria-live="polite" data-form-feedback></div>
        <?= $this->include('partials/alerts') ?>

        <button type="submit" class="btn-auth">Login</button>

        <p class="auth-switch">
            Belum punya akun?
            <a href="<?= base_url('register') ?>">Register</a>
        </p>
    </form>
</div>
<?= $this->endSection() ?>
