# Laporan Ringkasan Implementasi: Avatar Profil & Tanggal Kadaluarsa Barang

**Proyek:** Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7, MySQL/XAMPP)  
**Branch:** `exp/react-vite-security`  
**Tanggal:** 24 Desember 2026

> Laporan teknis rinci per fitur tersedia di:
> - [AVATAR-UPLOAD-REPORT.md](AVATAR-UPLOAD-REPORT.md)
> - [EXPIRATION-DATE-REPORT.md](EXPIRATION-DATE-REPORT.md)

---

## 1. Ringkasan Fitur yang Diimplementasikan

| Fitur | Ringkasan Teknis | Status Implementasi |
|---|---|---|
| **Upload & Hapus Foto Profil (Avatar)** | Penyimpanan di `writable/uploads/avatars/` (bukan `public/`), endpoint `GET`/`POST`/`DELETE /profile/avatar` terikat user login, validasi MIME + `getimagesize()` + batas 2 MB, re-encode opsional GD, anti-path traversal, avatar besar `76px × 76px` di **Profil Saya**, topbar & sidebar tetap kompak serta tersinkron tanpa reload. | **SELESAI** (migrasi & PHPUnit siap dijalankan lokal) |
| **Tanggal Kadaluarsa Opsional (`items.expired_at`)** | Kolom `DATE NULL` + index `idx_items_expired_at`, klasifikasi terpusat `Asia/Jakarta` (`none`, `expired`, `expiring_soon` 1–30 hari, `safe` > 30 hari), validasi kalender `checkdate()`, input opsional + filter + kolom `KADALUARSA` (`text-nowrap`), panel peringatan di **Dashboard**, kolom di **Laporan** & **Ekspor CSV**. | **SELESAI** (migrasi & PHPUnit siap dijalankan lokal) |

---

## 2. Daftar File Baru & Diubah

### A. Upload & Hapus Foto Profil (Avatar)
- **Baru:**
  - `app/Database/Migrations/2026-12-24-000001_AddAvatarPathToUsers.php`
  - `app/Libraries/AvatarService.php`
- **Diubah:**
  - `app/Models/UserModel.php`
  - `app/Controllers/Auth.php`
  - `app/Config/Routes.php`
  - `app/Views/react/shell.php`
  - `resources/ts/types.ts`
  - `resources/ts/components/AppShell.tsx`
  - `resources/ts/pages/ProfilePage.tsx`
  - `resources/ts/styles/app.css`

### B. Tanggal Kadaluarsa Opsional (`items.expired_at`)
- **Baru:**
  - `app/Database/Migrations/2026-12-24-000002_AddExpiredAtToItems.php`
  - `app/Libraries/ExpiryHelper.php`
  - `resources/ts/lib/expiry.ts`
- **Diubah:**
  - `app/Models/ItemModel.php`
  - `app/Controllers/Items.php`
  - `app/Config/Routes.php`
  - `app/Views/dashboard/index.php`
  - `resources/ts/types.ts`
  - `resources/ts/pages/ItemsPage.tsx`
  - `resources/ts/pages/DashboardPage.tsx`
  - `resources/ts/pages/ReportsPage.tsx`
  - `resources/ts/styles/app.css`

### C. Pengujian & Dokumentasi
- **Test:**
  - `tests/feature/AvatarTest.php` (baru)
  - `tests/feature/ExpiryTest.php` (baru)
  - `tests/feature/FiltersTest.php` (diubah: menambahkan `profile/avatar` & `items/expiring` di `LOGIN_ONLY`)
- **Dokumentasi:**
  - `docs/AVATAR-UPLOAD-REPORT.md` (baru)
  - `docs/EXPIRATION-DATE-REPORT.md` (baru)
  - `docs/AVATAR-EXPIRATION-SUMMARY-REPORT.md` (baru)

### D. Hasil Build Frontend
- `public/build/` diperbarui lewat `npm run build` (`1595 modules transformed`, `3.91s`, `0` file `.map`).

---

## 3. Catatan Keamanan, Ekstensi `gd`, dan CSP

- **CSP (`app/Config/ContentSecurityPolicy.php`):** Tidak dilonggarkan (`img-src 'self' data:`). Preview lokal di `ProfilePage.tsx` menggunakan `FileReader.readAsDataURL()` (setelah validasi MIME & ≤ 2 MB) dan **tidak** memakai `URL.createObjectURL()`. Foto tersimpan selalu dimuat dari `avatar_url` same-origin dengan cache-buster `?v=`.
- **Ekstensi PHP `gd`:** **SKIPPED** (eksekusi `C:\xampp\php\php.exe` diblokir oleh sandbox dengan `Access is denied`). `AvatarService::reencodeWithGd()` otomatis aktif bila `gd` tersedia, dan fallback menyimpan file yang sudah tervalidasi ketat bila `gd` nonaktif; status `reencoded` tercatat di `security_audit_logs`.
- **Isolasi file upload:** Wajib disimpan di `writable/uploads/avatars/` (dilindungi `.htaccess` + `index.html`, dan sudah diabaikan Git lewat `.gitignore`).
- **Anti-IDOR & Anti-Mass Assignment:** Seluruh endpoint avatar terikat ke `session('user_id')`; kolom `avatar_path` berada di luar `UserModel::$allowedFields` dan tidak dikembalikan ke klien.
- **Anti-Path Traversal:** `AvatarService::resolveSafePath()` memverifikasi null byte, `basename()`, pola regex `/^[a-f0-9]{32}\.(jpg|png|webp)$/`, dan prefix `realpath()`.
- **Anti inline `style` (`SEC-09`):** Tidak ada inline `style` atau `<script>` statis baru.

---

## 4. Hasil Verifikasi Aktual

| Pemeriksaan | Status | Detail Aktual |
|---|---|---|
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** | `1595 modules transformed`, `built in 3.91s` |
| Cek source map `public/build/**/*.map` | **PASS** | `0` file `.map` |
| `C:\xampp\php\php.exe -r "echo extension_loaded('gd')..."` | **SKIPPED** | `Access is denied` (`UnauthorizedAccessException`) di sandbox |
| `C:\xampp\php\php.exe -l` (lint PHP) | **SKIPPED** | `Access is denied` di sandbox |
| `C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage` | **SKIPPED** | `Access is denied` di sandbox |
| Verifikasi browser lokal (`1440×900` & `360×800`) | **SKIPPED** | Menunggu migrasi dijalankan lokal dan browser dibuka manual |

---

## 5. Perintah Lokal yang Perlu Dijalankan Manual

Jalankan di PowerShell lokal (di luar sandbox):

```powershell
# 1. Cek ekstensi GD di XAMPP PHP
C:\xampp\php\php.exe -r "var_dump(extension_loaded('gd'), function_exists('imagecreatefromwebp'));"

# 2. Jalankan migrasi baru (users.avatar_path & items.expired_at)
C:\xampp\php\php.exe spark migrate

# 3. Cek sintaks PHP pada seluruh file baru & diubah
C:\xampp\php\php.exe -l app\Database\Migrations\2026-12-24-000001_AddAvatarPathToUsers.php
C:\xampp\php\php.exe -l app\Database\Migrations\2026-12-24-000002_AddExpiredAtToItems.php
C:\xampp\php\php.exe -l app\Libraries\AvatarService.php
C:\xampp\php\php.exe -l app\Libraries\ExpiryHelper.php
C:\xampp\php\php.exe -l app\Models\UserModel.php
C:\xampp\php\php.exe -l app\Models\ItemModel.php
C:\xampp\php\php.exe -l app\Controllers\Auth.php
C:\xampp\php\php.exe -l app\Controllers\Items.php
C:\xampp\php\php.exe -l app\Config\Routes.php
C:\xampp\php\php.exe -l app\Views\react\shell.php
C:\xampp\php\php.exe -l app\Views\dashboard\index.php
C:\xampp\php\php.exe -l tests\feature\AvatarTest.php
C:\xampp\php\php.exe -l tests\feature\ExpiryTest.php
C:\xampp\php\php.exe -l tests\feature\FiltersTest.php

# 4. Jalankan seluruh test suite PHPUnit
C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage
```

---

## 6. Checklist Verifikasi Browser Manual (Light & Dark Mode)

- [ ] **Profil Saya (`1440×900` & `360×800`):** Avatar tampil besar (`76px × 76px`), upload JPG/PNG/WebP berhasil dengan preview `FileReader`, gagal rapi untuk format salah / > 2 MB.
- [ ] **Sinkronisasi Avatar:** Foto di **topbar**, **sidebar**, dan **Profil Saya** berubah serentak saat upload/hapus tanpa reload.
- [ ] **Data Barang:** Input tanggal kadaluarsa opsional tersimpan, bisa dikosongkan kembali, filter status kadaluarsa bekerja, kolom `KADALUARSA` tetap 1 baris di dalam `.table-responsive`.
- [ ] **Dashboard & Laporan:** Panel peringatan kadaluarsa menampilkan hitungan/daftar akurat; tabel Laporan Stok & Ekspor CSV memuat kolom kadaluarsa.
- [ ] **Responsif Mobile (`360×800`):** Tidak ada overflow horizontal pada halaman utama.

---

## 7. Konfirmasi Kebersihan

- Tidak ada `git add`, `git commit`, maupun `git push`.
- Tidak ada `npm install`, `npm audit fix`, maupun `composer update`.
- Tidak ada perubahan pada `.env` maupun `app/Config/ContentSecurityPolicy.php`.
- Tidak ada nilai secret atau kredensial yang dicetak ke kode maupun laporan.
- File aset brand, Dark Mode (`mj_theme`), spacing tokens `4px`/`8px`, dan jam live Dashboard tetap utuh.
