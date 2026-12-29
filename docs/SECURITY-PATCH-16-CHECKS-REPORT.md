# Laporan Patch Keamanan Pra-Launch (16 Cek OWASP) — Manajemen Gudang Toko Maju Jaya

- **Tanggal:** 29 Desember 2026
- **Branch:** `exp/react-vite-security` (baseline HEAD `e226954`)
- **Referensi Audit:** `docs/PRELAUNCH-SECURITY-AUDIT-16-CHECKS.md`
- **Batasan Terjaga:** Tidak ada `git add`/`commit`/`push`, tidak ada `npm install`/`npm audit fix`/`composer update`, tidak mengubah `.env`, `vendor/`, sistem autentikasi CI4, maupun `Session::$regenerateDestroy = true`, dan tidak menambah inline `<script>`/`<style>` atau melonggarkan `ContentSecurityPolicy.php`.

---

## 1. Ringkasan Perubahan per Patch

### Patch 1 — [06/16 Medium] Sanitasi HTML pada `showToast()`
- **`resources/ts/lib/api.ts:89-107`**
  - **Sebelum:** `showToast()` langsung meneruskan string `message` ke `notyfInstance.error()` / `notyfInstance.success()`, sedangkan `notyf@3.10.0` merender pesan lewat `innerHTML`.
  - **Sesudah:** Ditambahkan helper `escapeHtml(text: string): string` (`&`, `<`, `>`, `"`, `'`) dan diterapkan pada semua pesan sebelum masuk ke `notyfInstance`. Tampilan visual toast normal tetap sama.

### Patch 2 — [08/16 Medium] Lengkapi Rate Limiting & Perbaiki Short-Circuit
- **`app/Controllers/Auth.php`**
  - Baris **32–36**: Menambah konstanta `PASSWORD_PER_USER = 5` dan `AVATAR_PER_USER = 10` (per menit, per `user_id` + IP).
  - Baris **66–72** (`login()`): Mengevaluasi `$okEmail = $throttle->check(...)` dan `$okIp = $throttle->check(...)` secara terpisah sebelum `if (! $okEmail || ! $okIp)` agar penghitung IP tetap bertambah saat penghitung IP+email sudah penuh.
  - Baris **116–122** (`register()`): Menambahkan header `Retry-After` pada respons `429`.
  - Baris **237–256** (`updatePassword()`): Menambahkan throttler `pwd_{userId}_{md5(ip)}` (5/menit), respons `429` + `Retry-After`, dan `remove()` saat verifikasi password saat ini berhasil.
  - Baris **304–318, 355–358, 389–401** (`uploadAvatar()`, `deleteAvatar()`, `checkAvatarThrottle()`): Menambahkan throttler `avatar_{userId}_{md5(ip)}` (10/menit) dengan respons `429` + `Retry-After`.

### Patch 3 — [15/16 Medium] Tutup Celah Pencatatan Anomali
- **`app/Filters/RoleFilter.php:5,25-36`**: Mencatat event `auth.access.denied` ke `SecurityAuditLogModel` (`target_type = 'route'`, `target_id = path`, metadata `method` & `role`, IP, tanpa data sensitif) saat menolak `403`.
- **`app/Filters/AuthFilter.php:30-48`**: Mencatat `log_message('warning', ...)` (tanpa menulis `401` massal ke DB) saat sesi ditolak karena akun tidak ditemukan atau `session_version` tidak cocok; hanya mencatat `user_id`, `ip`, dan `path`.
- **`app/Controllers/Auth.php`**:
  - Baris **118**: `auth.register.throttled` saat register terkena `429`.
  - Baris **241**: `auth.password.throttled` saat ganti password terkena `429`.
  - Baris **248**: `auth.password.failed` saat `current_password` salah.
  - Baris **319–321**: `auth.avatar.rejected` saat upload avatar ditolak `AvatarService`.
  - Baris **394**: `auth.avatar.throttled` saat upload/hapus avatar terkena `429`.
- **`app/Controllers/ApiController.php:120`**: Mencatat `export.throttled` (metadata `bucket`) saat ekspor CSV terkena `429`.
- **`app/Libraries/StockService.php:6,9,375-397`**: Mencatat `stock.opname` ke `security_audit_logs` setelah `transCommit()` berisi `transaction_id`, `code`, `type`, `quantity`, `stock_before`, `stock_after`, `reason`, dan IP request.

### Patch 4 — [09/16 & 11/16 Low] Penguatan Header & Fail-Closed Avatar
- **`app/Config/ContentSecurityPolicy.php:154`**: `$frameAncestors` diubah dari `'self'` menjadi `'none'`.
- **`app/Filters/SecurityHeadersFilter.php`** *(file baru)*: Mewarisi `CodeIgniter\Filters\SecureHeaders` dan menimpa `$this->headers['X-Frame-Options'] = 'DENY'`, tanpa menyentuh `vendor/`. Seluruh header lain (`X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `X-Download-Options: noopen`, `X-Permitted-Cross-Domain-Policies: none`) tetap terkirim.
- **`app/Config/Filters.php:7,34`**: Mengalihkan alias `secureheaders` ke `App\Filters\SecurityHeadersFilter::class` dan menghapus import `SecureHeaders` yang tidak terpakai.
- **`public/.htaccess:24-27,50-51`**:
  - Redirect `www.` diarahkan langsung ke `https://%1%{REQUEST_URI}` (khusus produksi HTTPS).
  - Menambahkan `Header always set X-Content-Type-Options "nosniff"` di dalam `<IfModule mod_headers.c>`.
  - Aturan rewrite CI4, `Cache-Control`, serta guard `<IfModule mod_filter.c>` / `mod_deflate` / `mod_brotli` tetap utuh.
- **`app/Libraries/AvatarService.php:197-205`**: Pada `ENVIRONMENT === 'production'`, jika `reencodeWithGd()` gagal atau `ext-gd` nonaktif, upload ditolak (*fail-closed*) dan file sementara dibersihkan alih-alih jatuh ke `$fallbackMover`. Perilaku fallback lokal di `testing`/`development` tetap dipertahankan.
- **`app/Config/Logger.php:113`**: `filePermissions` diubah dari `0644` menjadi `0640`.

### Patch 5 — Penguatan Tes Otomatis (`tests/feature/`)
Menambah **5 metode tes baru** (total cakupan fitur: `116 → 121` metode) dan memperketat assertion header:
- **`tests/feature/FiltersTest.php`**:
  - `testResponsMemuatHeaderKeamanan()` kini memverifikasi `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `X-Download-Options: noopen`, `X-Permitted-Cross-Domain-Policies: none`, dan `frame-ancestors 'none'`.
  - Baru: `testPenolakan403TercatatDiSecurityAuditLogs()`.
- **`tests/feature/AuthTest.php`**:
  - Baru: `testRegisterDibatasiSetelahSepuluhPercobaan()` (`429`, `Retry-After`, `auth.register.throttled`).
  - Baru: `testUpdatePasswordDibatasiDanGagalTercatatDiAuditLog()` (`auth.password.failed`, `429`, `Retry-After`, `auth.password.throttled`).
- **`tests/feature/AvatarTest.php`**:
  - Menambahkan reset `throttler` & `cache()->clean()` pada `setUp()`.
  - Baru: `testUploadAvatarDibatasiDanPenolakanTercatatDiAuditLog()` (`auth.avatar.rejected`, `429`, `Retry-After`, `auth.avatar.throttled`).
- **`tests/feature/TransactionsTest.php`**:
  - `testStockOpnameMenyesuaikanStokDanMenyimpanSnapshot()` kini turut memverifikasi entri `stock.opname` di `security_audit_logs`.
  - Baru: `testEksporCsvMenetralkanFormulaInjectionDanMempertahankanAngkaNegatif()` (`=CMD|`, `+1+1`, `@SUM(A1:A2)` dinetralkan; `-5` tetap angka `-5`).

---

## 2. Perubahan Status Matriks 16 Cek Keamanan

| Metrik | Sebelum Patch | Sesudah Patch |
| --- | ---: | ---: |
| **PASS** | 8 / 16 | **12 / 16** |
| **PARTIAL** | 6 / 16 | **2 / 16** |
| **FAIL** | 0 / 16 | **0 / 16** |
| **SKIPPED** | 2 / 16 | **2 / 16** |

| No | Cek Keamanan | Sebelum | Sesudah | Catatan Perubahan |
| --- | --- | --- | --- | --- |
| 01/16 | API Keys & Secrets on Server | PASS | **PASS** | Tidak berubah. |
| 02/16 | Tested Auth Implementation | PASS | **PASS** | `Session::$regenerateDestroy = true` dipertahankan sesuai batasan. |
| 03/16 | Owner-Only Data / IDOR & RBAC | PASS | **PASS** | Diperkuat audit log `auth.access.denied`. |
| 04/16 | Password Hashing | PASS | **PASS** | Tidak berubah. |
| 05/16 | Server-Side Validation & Mass Assignment | PASS | **PASS** | Tidak berubah. |
| 06/16 | Output Encoding (Anti-XSS & CSV Injection) | PARTIAL | **PASS** | `escapeHtml()` diterapkan di `showToast()` sebelum masuk Notyf `innerHTML`. |
| 07/16 | Parameterized SQL (Anti-SQLi) | PASS | **PASS** | Tidak berubah. |
| 08/16 | Rate Limiting | PARTIAL | **PASS** | `updatePassword`, `uploadAvatar`, `deleteAvatar` dibatasi + `Retry-After` `register` + perbaikan short-circuit `login`. |
| 09/16 | Security Headers | PARTIAL | **PARTIAL** | `DENY`, `frame-ancestors 'none'`, `nosniff` statis Apache, dan redirect `www.` ke `https://` sudah diterapkan. Tetap `PARTIAL` hingga `HSTS`, `expose_php = Off`, dan self-host font (bila diinginkan) diverifikasi di server produksi. |
| 10/16 | CSRF Protection | PASS | **PASS** | Tidak berubah. |
| 11/16 | Upload Allowlist | PARTIAL | **PASS** | Fail-closed di `production` bila GD tidak aktif/gagal + rate limit + audit `auth.avatar.rejected`. |
| 12/16 | Server-Side Price & Stock Calculation | PASS | **PASS** | Diperkuat audit `stock.opname`. |
| 13/16 | Dependency Audit (Read-Only) | SKIPPED | **SKIPPED** | Menunggu eksekusi lokal `npm audit` & `composer audit`. |
| 14/16 | Git Secret Scan | PARTIAL | **PARTIAL** | Menunggu eksekusi lokal `gitleaks detect --no-banner --redact`. |
| 15/16 | Anomaly & Security Logging | PARTIAL | **PASS** | `403`, peringatan `AuthFilter`, `register/password/avatar/export` throttle, `password.failed`, `avatar.rejected`, dan `stock.opname` tercatat; `Logger::$filePermissions = 0640`. |
| 16/16 | Pre-Launch Protection Tests | SKIPPED | **SKIPPED** | +5 metode tes keamanan baru ditambahkan; eksekusi PHPUnit menunggu terminal lokal (sandbox memblokir `php.exe`). |

---

## 3. Hasil Build & Verifikasi

| Pemeriksaan | Status | Hasil |
| --- | --- | --- |
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** | Exit code `0`, 1595 modules transformed, built in `6.34s`. Entry utama baru: `public/build/assets/main-Dc-DYmiR.js` (`297.67 kB │ gzip: 89.34 kB`). Entitas escape HTML terverifikasi hadir di baris 243 bundle. |
| Jumlah file `.map` di `public/build/` | **PASS** | `MAP_FILES=0` |
| `C:\xampp\php\php.exe -l <files>` (14 file PHP) | **SKIPPED** | Diblokir sandbox (`Access is denied` / `UnauthorizedAccessException`); tidak ada `php` lain di PATH. |
| `C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage` | **SKIPPED** | Diblokir sandbox (`Access is denied` / `UnauthorizedAccessException`). |

---

## 4. Checklist Uji Manual Lokal Pra-Launch

1. **Sintaks PHP (`php -l`) & PHPUnit (14 file PHP yang diubah/ditambah):**
   ```powershell
   $files = @('app/Controllers/Auth.php','app/Controllers/ApiController.php','app/Filters/RoleFilter.php','app/Filters/AuthFilter.php','app/Filters/SecurityHeadersFilter.php','app/Config/Filters.php','app/Config/ContentSecurityPolicy.php','app/Config/Logger.php','app/Libraries/StockService.php','app/Libraries/AvatarService.php','tests/feature/FiltersTest.php','tests/feature/AuthTest.php','tests/feature/AvatarTest.php','tests/feature/TransactionsTest.php')
   foreach ($f in $files) { C:\xampp\php\php.exe -l $f }
   C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage
   ```
2. **Audit Dependensi & Secret Scan:**
   ```powershell
   npm audit
   composer audit
   gitleaks detect --no-banner --redact
   ```
3. **Verifikasi Sanitasi Toast XSS (`06/16`):**
   - Buat/ubah barang uji dengan nama `<b>Tes</b>` (atau `Tes & "Uji"`).
   - Picu toast (mis. simpan barang atau hapus barang yang terikat transaksi).
   - Pastikan toast menampilkan teks literal `<b>Tes</b>` (bukan huruf tebal / elemen `<b>` ter-render di DOM `.notyf__message`).
   - Kembalikan/hapus data uji setelah selesai.
4. **Verifikasi Header Keamanan (`09/16`):**
   ```powershell
   curl.exe -sI http://localhost/path-app/login
   # Pastikan X-Frame-Options: DENY, X-Content-Type-Options: nosniff,
   # Referrer-Policy: same-origin, CSP memuat frame-ancestors 'none'
   ```
   - Di server produksi HTTPS, pastikan juga `Strict-Transport-Security` (HSTS) terkirim dan `X-Powered-By` tidak muncul (`expose_php = Off` di `php.ini`).
5. **Catatan `Session::$regenerateDestroy = true` (Auto-Logout Menit ke-5):**
   - `app/Config/Session.php:93` sengaja **tidak diubah** (`$regenerateDestroy = true`), sedangkan `AuthFilter.php:55-58` melepas kunci sesi dengan `session_write_close()` pada API `GET`.
   - Saat menguji React SPA selama > 5 menit (`$timeToUpdate = 300`), bila gejala *auto-logout* mendadak masih muncul akibat request paralel (`POST` vs rotasi ID sesi), evaluasi kembali *trade-off* mengubah `$regenerateDestroy = false` dengan tetap menjaga `session()->regenerate(true)` saat login dan `session()->destroy()` saat logout.
6. **Pastikan `ext-gd` aktif di produksi (`11/16`):**
   ```powershell
   C:\xampp\php\php.exe -m | Select-String -Pattern "gd|fileinfo"
   ```

---

## 5. Output `git --no-pager status --short`

```text
 M app/Config/ContentSecurityPolicy.php
 M app/Config/Filters.php
 M app/Config/Logger.php
 M app/Controllers/ApiController.php
 M app/Controllers/Auth.php
 M app/Filters/AuthFilter.php
 M app/Filters/RoleFilter.php
 M app/Libraries/AvatarService.php
 M app/Libraries/StockService.php
 M public/.htaccess
 M public/build/.vite/manifest.json
 D public/build/assets/ConfirmDeleteModal-D_F55wTm.js
 D public/build/assets/ItemsPage-BXPSqBTf.js
 D public/build/assets/MasterDataPage-BUUYDTEI.js
 D public/build/assets/Pagination-BP5okd-6.js
 D public/build/assets/ProfilePage-D3yVCu2R.js
 D public/build/assets/ReportsPage-Dw9IoHZt.js
 D public/build/assets/TransactionsPage-CSIt5y_e.js
 D public/build/assets/UsersPage-CowrSmEy.js
 D public/build/assets/download-DyeAPJbV.js
 D public/build/assets/key-round-D_9xY6RG.js
 D public/build/assets/main-Co2nixgg.js
 D public/build/assets/rotate-ccw-BmtZUpcK.js
 D public/build/assets/square-pen-Cls64BMU.js
 D public/build/assets/trash-2-dZRHAx5Z.js
 D public/build/assets/triangle-alert-C1uTV1q0.js
 D public/build/assets/x-DuchHyUS.js
 M resources/ts/lib/api.ts
 M tests/feature/AuthTest.php
 M tests/feature/AvatarTest.php
 M tests/feature/FiltersTest.php
 M tests/feature/TransactionsTest.php
?? app/Filters/SecurityHeadersFilter.php
?? docs/PRELAUNCH-SECURITY-AUDIT-16-CHECKS.md
?? docs/SECURITY-PATCH-16-CHECKS-REPORT.md
?? public/build/assets/ConfirmDeleteModal-Dsl6VQOB.js
?? public/build/assets/ItemsPage-DFVrocLV.js
?? public/build/assets/MasterDataPage-CGQ7shYV.js
?? public/build/assets/Pagination-Gjd3gEWD.js
?? public/build/assets/ProfilePage-z35eeQjf.js
?? public/build/assets/ReportsPage-DoNMfCR3.js
?? public/build/assets/TransactionsPage-BPhShfEE.js
?? public/build/assets/UsersPage-ByYMA6AE.js
?? public/build/assets/download-BI4KeY5i.js
?? public/build/assets/key-round-BvyBK7Bu.js
?? public/build/assets/main-Dc-DYmiR.js
?? public/build/assets/rotate-ccw-C6jsNvaa.js
?? public/build/assets/square-pen-DmEY2J_o.js
?? public/build/assets/trash-2-C5MVUvwG.js
?? public/build/assets/triangle-alert-BqhZdk-K.js
?? public/build/assets/x-Bm446vhi.js
```
