<?php // File: app/Views/auth/register.php ?>
<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 34px 32px; box-shadow: 0 20px 40px -20px rgba(15, 23, 42, 0.12); font-family: 'Plus Jakarta Sans', sans-serif;">
    <div style="margin-bottom: 24px;">
        <span style="display: inline-flex; align-items: center; gap: 6px; background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe; border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 600; margin-bottom: 12px;">
            <span style="width: 6px; height: 6px; border-radius: 50%; background: #2563eb;"></span>
            Pendaftaran Akun
        </span>
        <h1 style="margin: 0; font-family: 'Newsreader', Georgia, serif; font-size: 30px; font-weight: 500; line-height: 1.15; letter-spacing: -0.02em; color: #0f172a;">
            Register Akun Baru
        </h1>
        <p style="margin: 6px 0 0; font-size: 13.5px; color: #64748b; line-height: 1.5;">
            Sistem Informasi Manajemen Gudang
        </p>
    </div>

    <form action="<?= base_url('register') ?>" method="post" data-api-auth
          data-success-redirect="<?= esc(base_url('login'), 'attr') ?>">
        <?= csrf_field() ?>

        <div style="margin-bottom: 14px;">
            <label for="name" style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #334155;">
                Nama Lengkap
            </label>
            <input type="text" id="name" name="name" class="form-control"
                   style="height: 42px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; padding: 0 14px; font-size: 14px; color: #0f172a; transition: all 0.2s ease;"
                   onfocus="this.style.background='#ffffff'; this.style.borderColor='#2563eb'; this.style.boxShadow='0 0 0 3px rgba(37, 99, 235, 0.14)';"
                   onblur="this.style.background='#f8fafc'; this.style.borderColor='#cbd5e1'; this.style.boxShadow='none';"
                   placeholder="Nama lengkap" value="<?= esc(old('name')) ?>" required>
        </div>

        <div style="margin-bottom: 14px;">
            <label for="email" style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #334155;">
                Email
            </label>
            <input type="email" id="email" name="email" class="form-control"
                   style="height: 42px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; padding: 0 14px; font-size: 14px; color: #0f172a; transition: all 0.2s ease;"
                   onfocus="this.style.background='#ffffff'; this.style.borderColor='#2563eb'; this.style.boxShadow='0 0 0 3px rgba(37, 99, 235, 0.14)';"
                   onblur="this.style.background='#f8fafc'; this.style.borderColor='#cbd5e1'; this.style.boxShadow='none';"
                   placeholder="nama@email.com" value="<?= esc(old('email')) ?>" required>
        </div>

        <div style="margin-bottom: 14px;">
            <label for="password" style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #334155;">
                Password
            </label>
            <input type="password" id="password" name="password" class="form-control"
                   style="height: 42px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; padding: 0 14px; font-size: 14px; color: #0f172a; transition: all 0.2s ease;"
                   onfocus="this.style.background='#ffffff'; this.style.borderColor='#2563eb'; this.style.boxShadow='0 0 0 3px rgba(37, 99, 235, 0.14)';"
                   onblur="this.style.background='#f8fafc'; this.style.borderColor='#cbd5e1'; this.style.boxShadow='none';"
                   placeholder="Minimal 8 karakter" required>
        </div>

        <div style="margin-bottom: 18px;">
            <label for="password_confirm" style="display: block; margin-bottom: 6px; font-size: 13px; font-weight: 600; color: #334155;">
                Konfirmasi Password
            </label>
            <input type="password" id="password_confirm" name="password_confirm" class="form-control"
                   style="height: 42px; border-radius: 12px; border: 1px solid #cbd5e1; background: #f8fafc; padding: 0 14px; font-size: 14px; color: #0f172a; transition: all 0.2s ease;"
                   onfocus="this.style.background='#ffffff'; this.style.borderColor='#2563eb'; this.style.boxShadow='0 0 0 3px rgba(37, 99, 235, 0.14)';"
                   onblur="this.style.background='#f8fafc'; this.style.borderColor='#cbd5e1'; this.style.boxShadow='none';"
                   placeholder="Ulangi password" required>
        </div>

        <div class="alert d-none" role="alert" aria-live="polite" data-form-feedback style="border-radius: 12px; font-size: 13px;"></div>
        <?= $this->include('partials/alerts') ?>

        <button type="submit" class="btn btn-primary-ui w-100"
                style="height: 46px; border-radius: 12px; background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); border: none; color: #ffffff; font-size: 14px; font-weight: 600; letter-spacing: 0.01em; box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.55); transition: transform 0.15s ease, box-shadow 0.2s ease;"
                onmouseover="this.style.boxShadow='0 12px 24px -6px rgba(37, 99, 235, 0.65)'; this.style.transform='translateY(-1px)';"
                onmouseout="this.style.boxShadow='0 8px 20px -6px rgba(37, 99, 235, 0.55)'; this.style.transform='translateY(0)';"
                onmousedown="this.style.transform='scale(0.98)';"
                onmouseup="this.style.transform='translateY(-1px)';">
            Register
        </button>

        <p style="text-align: center; color: #64748b; margin: 20px 0 0; font-size: 13px;">
            Sudah punya akun?
            <a href="<?= base_url('login') ?>" style="font-weight: 600; color: #0f172a; text-decoration: none; border-bottom: 1px solid #cbd5e1; padding-bottom: 1px;">
                Login
            </a>
        </p>
    </form>
</div>
<?= $this->endSection() ?>