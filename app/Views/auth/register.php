<?php // File: app/Views/auth/register.php ?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="auth-card">
    <span class="auth-badge">Pendaftaran Akun</span>
    <h1 class="auth-title">Register Akun Baru</h1>
    <p class="auth-sub">Sistem Informasi Manajemen Gudang</p>

    <form action="<?= base_url('register') ?>" method="post" data-api-auth
          data-success-redirect="<?= esc(base_url('login'), 'attr') ?>">
        <?= csrf_field() ?>

        <div class="f-group">
            <label for="name" class="f-label">Nama Lengkap</label>
            <div class="f-field">
                <i data-lucide="user-round" class="f-ico"></i>
                <input type="text" id="name" name="name" class="f-input" autocomplete="name"
                       placeholder="Nama lengkap" value="<?= esc(old('name')) ?>" required>
            </div>
        </div>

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
                       autocomplete="new-password" placeholder="Minimal 8 karakter" required>
                <button type="button" class="f-toggle" data-toggle-password="password"
                        aria-label="Tampilkan password" aria-pressed="false">
                    <i data-lucide="eye" class="ico-show"></i>
                    <i data-lucide="eye-off" class="ico-hide"></i>
                </button>
            </div>
        </div>

        <div class="f-group">
            <label for="password_confirm" class="f-label">Konfirmasi Password</label>
            <div class="f-field">
                <i data-lucide="lock-keyhole" class="f-ico"></i>
                <input type="password" id="password_confirm" name="password_confirm" class="f-input has-toggle"
                       autocomplete="new-password" placeholder="Ulangi password" required>
                <button type="button" class="f-toggle" data-toggle-password="password_confirm"
                        aria-label="Tampilkan password" aria-pressed="false">
                    <i data-lucide="eye" class="ico-show"></i>
                    <i data-lucide="eye-off" class="ico-hide"></i>
                </button>
            </div>
        </div>

        <div class="alert d-none" role="alert" aria-live="polite" data-form-feedback></div>
        <?= $this->include('partials/alerts') ?>

        <button type="submit" class="btn-auth">Register</button>

        <p class="auth-switch">
            Sudah punya akun?
            <a href="<?= base_url('login') ?>">Login</a>
        </p>
    </form>
</div>
<?= $this->endSection() ?>
