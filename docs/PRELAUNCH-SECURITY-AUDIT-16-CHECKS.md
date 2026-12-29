# Audit Keamanan Pra-Launch (16 Cek OWASP) — Manajemen Gudang Toko Maju Jaya

- **Tanggal Audit:** 29 Desember 2026
- **Stack:** CodeIgniter `4.7.7`, React `19.3.1` + Vite `6.4.6`, MySQL/MariaDB (XAMPP Windows)
- **Branch:** `exp/react-vite-security`
- **Commit HEAD:** `e226954` (`fix(apache): bungkus kompresi mod_filter di htaccess dan arsipkan laporan docs`)
- **Status Awal Working Tree (`git --no-pager status --short`):** *(bersih / tidak ada perubahan sebelum laporan ini dibuat)*
- **Mode:** Read-only audit & pelaporan (tidak ada file kode, konfigurasi, database, maupun `public/build/` yang diubah; isi `.env` tidak dibaca/dicetak).

---

## 1. Ringkasan Eksekutif & Skor Kesiapan

| Metrik | Jumlah | Persentase |
| --- | ---: | ---: |
| **PASS** | 8 / 16 | 50% |
| **PARTIAL** | 6 / 16 | 37,5% |
| **FAIL** | 0 / 16 | 0% |
| **SKIPPED** *(diblokir sandbox / tool tidak tersedia)* | 2 / 16 | 12,5% |

**Postur Keseluruhan:** **Baik / Hampir Siap Produksi (0 Critical, 0 High, 0 FAIL).** Fondasi keamanan inti (autentikasi sesi CI4, `session_version`, RBAC Admin vs Staff, CSRF global, Query Builder berparameter, `SELECT ... FOR UPDATE` untuk stok, validasi avatar di luar web root, CSP ketat, dan redaksi trace exception) sudah sangat matang.

Prioritas perbaikan minimal sebelum go-live:
1. **Medium (06/16):** Netralisasi HTML di `showToast()` karena `notyf@3.10.0` memakai `innerHTML`.
2. **Medium (08/16):** Tambahkan *rate limiting* pada `Auth::updatePassword()`, `Auth::uploadAvatar()`, dan `Auth::deleteAvatar()` (plus `Retry-After` pada `register`).
3. **Medium (15/16):** Tambahkan pencatatan `security_audit_logs` untuk penolakan `401`/`403`, gagal ganti password, gagal upload avatar, *opname*, serta *throttle* `register`/`export`.
4. **Verifikasi Lokal Wajib (13/16, 14/16, 16/16):** Jalankan `npm audit`, `composer audit`, `gitleaks`, dan `phpunit` di terminal lokal luar sandbox sebelum rilis.

> **Catatan `Session::$regenerateDestroy`:** Pada kondisi aktual kode saat ini, `app/Config/Session.php:93` menetapkan `$regenerateDestroy = true;` (bukan `false`), sedangkan *race condition* request paralel React SPA diatasi secara rapi melalui `session_write_close()` khusus API `GET` di `app/Filters/AuthFilter.php:55-58`. Dengan demikian `session()->regenerate(true)` saat login dan `session()->destroy()` saat logout tetap berjalan tanpa melemahkan penghancuran sesi lama. *(Jika di masa depan `$regenerateDestroy` pernah diubah ke `false` demi stabilitas SPA, itu merupakan trade-off terkelola selama `regenerate(true)` dan `destroy()` tetap aktif.)*

---

## 2. Tabel Matriks 16 Cek Keamanan

| No | Cek Keamanan | Status | Severity | Lokasi File & Baris | Ringkasan Temuan |
| --- | --- | --- | --- | --- | --- |
| 01/16 | API Keys & Secrets on Server | **PASS** | Info | `resources/ts/`, `public/build/assets/main-Co2nixgg.js`, `app/Config/Exceptions.php:61-77`, `app/Helpers/vite_helper.php:15-40` | Tidak ada API key, token, secret, atau variabel `VITE_*` sensitif di bundle (match `vite__mapDeps` hanya loader internal Vite). Config sensitif dibaca via `env()` dan disamarkan pada debug trace. |
| 02/16 | Tested Auth Implementation | **PASS** | Info | `app/Controllers/Auth.php:44-169,210-251,362-367`, `app/Filters/AuthFilter.php:19-61`, `app/Config/Session.php:27-93`, `app/Config/Cookie.php:66-115` | `session()->regenerate(true)` saat login, `destroy()` saat logout, `DUMMY_HASH` anti user-enumeration, `session_version`, `HttpOnly`, `SameSite=Lax`, `secure` otomatis di `production`, `$regenerateDestroy = true`, registrasi publik fail-closed & role dipaksa `staff`. |
| 03/16 | Owner-Only Data / IDOR & RBAC | **PASS** | Info | `app/Config/Routes.php:54-148`, `app/Config/Routing.php:97`, `app/Filters/AuthFilter.php:27-51`, `app/Filters/RoleFilter.php:15-31`, `app/Models/ItemModel.php:17` | `$autoRoute = false`, pemisahan tegas grup `auth` vs `role:admin`, re-fetch role & `session_version` dari DB tiap request, `purchase_price` & valuasi disembunyikan dari Staff, profil/avatar hanya memakai `currentUserId()`, anti self-delete/self-demote. |
| 04/16 | Password Hashing | **PASS** | Info | `app/Models/UserModel.php:22-56,231-238`, `app/Controllers/Auth.php:72,82-84,233`, `app/Database/Seeds/UserSeeder.php:53` | Seluruh penyimpanan memakai `password_hash(..., PASSWORD_DEFAULT)`, verifikasi `password_verify()`, auto-rehash via `password_needs_rehash()`, blocklist password umum, `max_length[72]`, tanpa plaintext atau kebocoran kolom `password`. |
| 05/16 | Server-Side Validation & Mass Assignment | **PASS** | Info | `app/Models/UserModel.php:59-60`, `app/Models/ItemModel.php:24-35,344-396`, `app/Controllers/Items.php:356-391`, `app/Controllers/Auth.php:119-125`, `app/Libraries/StockService.php:51-83,245-309` | `$protectFields = true` & `$allowedFields` eksplisit di semua model, `$cleanValidationRules = false`, `role` & `stock` (saat update) tidak dapat disisipkan klien, validasi `valid_email`, `checkdate()`, `qty > 0`, `price >= 0`, dan enum whitelist. |
| 06/16 | Output Encoding (Anti-XSS & CSV Injection) | **PARTIAL** | **Medium** | `public/build/assets/main-Co2nixgg.js:243`, `resources/ts/lib/api.ts:89-96`, `app/Libraries/StockService.php:127`, `app/Views/react/shell.php:48-64`, `app/Controllers/ApiController.php:133-163` | Kode `resources/ts/` bebas `dangerouslySetInnerHTML`/`innerHTML`/`eval()`, bootstrap JSON aman (`JSON_HEX_*`), dan ekspor CSV menetralkan formula injection (`=`, `+`, `-`, `@`, `\t`, `\r`, `\n`). **Temuan:** `notyf@3.10.0` merender pesan toast via `K.innerHTML = f.message`. |
| 07/16 | Parameterized SQL (Anti-SQLi) | **PASS** | Info | `app/Libraries/StockService.php:100-103,332-335`, `app/Models/ItemModel.php:135-138,180-191,260-273`, `app/Models/StockTransactionModel.php:191-197`, `app/Models/MasterDataModel.php:89-95,126-137`, `app/Models/UserModel.php:304-308` | Seluruh query input user memakai binding/Query Builder, `LIKE` memakai `escapeLikeString(..., true)`, kolom sort memakai allowlist `$sortMap`. Interpolasi `$todayStr`/`$soonStr` di `ItemModel::summary()` berasal dari internal `ExpiryHelper::today()`. |
| 08/16 | Rate Limiting | **PARTIAL** | **Medium** | `app/Controllers/Auth.php:60-69,113-116,210-251,288-351`, `app/Controllers/ApiController.php:114-125` | `login` (5/mnt IP+email, 30/mnt IP + `Retry-After`), `register` (10/jam IP), dan `export` CSV (15/mnt user+IP) sudah dibatasi. **Celah:** `updatePassword()`, `uploadAvatar()`, dan `deleteAvatar()` belum memiliki *throttler*; `register` belum mengirim header `Retry-After`. |
| 09/16 | Security Headers | **PARTIAL** | **Low** | `app/Config/Filters.php:76`, `vendor/codeigniter4/framework/system/Filters/SecureHeaders.php:27-45`, `app/Config/ContentSecurityPolicy.php:96,133,221`, `app/Config/App.php:183,191-193`, `public/.htaccess:45` | `SecureHeaders` global (`nosniff`, `SAMEORIGIN`, `Referrer-Policy`, `noopen`, `none`), CSP aktif (`script-src 'self'`, `script-src-attr 'none'`, `object-src 'none'`), `upgrade-insecure-requests` & `forceGlobalSecureRequests` aktif di `production`. Perlu evaluasi `DENY`/`frame-ancestors 'none'`, `HSTS` & `expose_php = Off` saat deploy, serta `nosniff` untuk aset statis Apache. |
| 10/16 | CSRF Protection | **PASS** | Info | `app/Config/Filters.php:71,111-113`, `app/Config/Security.php:20-89`, `vendor/codeigniter4/framework/system/Security/Security.php:240`, `resources/ts/lib/api.ts:154-184`, `app/Config/Cookie.php:90` | Filter CSRF global tanpa pengecualian route (hanya nonaktif di `ENVIRONMENT === 'testing'`), memverifikasi `POST`/`PUT`/`DELETE`/`PATCH`, cookie mode + `$tokenRandomize = true`, `X-CSRF-TOKEN` dikirim otomatis di `api.ts` dengan auto-refresh 1× saat 403, dan `SameSite=Lax`. |
| 11/16 | Upload Allowlist | **PARTIAL** | **Low** | `app/Libraries/AvatarService.php:15-24,98-123,196-256`, `app/Controllers/Auth.php:254-329`, `writable/uploads/avatars/.htaccess` | Disimpan di luar web root (`writable/uploads/avatars/`) dengan `.htaccess` `Require all denied`, allowlist JPG/PNG/WebP + validasi `finfo` & `getimagesize`, batas 2 MB & 4096×4096, nama acak, anti traversal, `Cache-Control: private` & `nosniff`. **Celah:** fallback menyimpan file mentah tanpa re-encode jika ekstensi `gd` mati/gagal. |
| 12/16 | Server-Side Price & Stock Calculation | **PASS** | Info | `app/Libraries/StockService.php:85-179,312-406`, `app/Models/ItemModel.php:268-269`, `app/Controllers/Items.php:80,356-391`, `app/Database/Migrations/2026-11-30-130004_CreateItemsTable.php:32`, `2026-11-30-130005_CreateStockTransactionsTable.php:29` | Kalkulasi stok, selisih *opname*, valuasi, dan ekspor CSV selalu dihitung server dari DB di dalam transaksi (`SELECT ... FOR UPDATE` + guard `where('stock', $before)` + `DB CHECK`). Browser tidak pernah mengirim subtotal/total; `stock` dikecualikan saat update barang. |
| 13/16 | Dependency Audit (Read-Only) | **SKIPPED** | **Medium** *(belum terverifikasi)* | `package-lock.json`, `composer.lock` | `npm audit --json` ditolak kebijakan jaringan sandbox (`403 Forbidden` ke `registry.npmjs.org`). Binary `composer` tidak tersedia di PATH sandbox. Versi terpasang tercatat: CI4 `v4.7.7`, `react 19.3.1`, `vite 6.4.6`, `notyf 3.10.0`, `bootstrap 5.3.9`. |
| 14/16 | Git Secret Scan | **PARTIAL** | **Low** | `.gitignore:45,59-60`, `app/Config/Exceptions.php:61-77`, `app/Database/Seeds/UserSeeder.php` (riwayat `e5c8d96`) | `.env` dan `/writable/uploads/*` terabaikan dengan benar; `git log --all --stat -- .env` kosong; scan pola regex tidak menemukan secret hardcoded (hanya daftar redaksi di `Exceptions.php`). Berstatus `PARTIAL` karena `gitleaks` tidak terpasang di sandbox untuk scan entropi penuh. |
| 15/16 | Anomaly & Security Logging | **PARTIAL** | **Medium** | `app/Models/SecurityAuditLogModel.php:13,31-79`, `app/Controllers/Auth.php:65,75,96,151,165,204,248,322,346`, `app/Filters/AuthFilter.php`, `app/Filters/RoleFilter.php`, `app/Libraries/StockService.php`, `app/Config/Logger.php:40,108` | Tabel append-only `security_audit_logs` dengan sanitasi kunci sensitif sudah mencatat login gagal/sukses/throttle, register, logout, ganti password, manajemen user, avatar, dan CRUD barang/master. **Celah:** belum ada log untuk akses `401`/`403`, gagal ganti password, gagal upload avatar, *stock opname*, serta *throttle* `register`/`export`. |
| 16/16 | Pre-Launch Protection Tests | **SKIPPED** | **Medium** *(belum terverifikasi)* | `tests/feature/*.php` (11 file, 116 metode tes) | Cakupan tes fitur sangat kuat (116 metode meliputi Auth, Avatar, Categories/SQLi, Expiry, Filters/RBAC/`session_version`/headers, Items, ProductionMode, Suppliers, Transactions/opname, UI Pages, Users). Eksekusi `php.exe ... vendor\bin\phpunit` diblokir sandbox (`Access is denied`). |

---

## 3. Detail Temuan & Rekomendasi Patch Minimal

Diurutkan berdasarkan tingkat keparahan: **Medium → Low → Info**. Tidak ditemukan temuan **Critical** maupun **High**.

### A. Medium

#### 1. [06/16] Sink `innerHTML` pada `notyf@3.10.0` di `showToast()`
- **Lokasi:**
  - `public/build/assets/main-Co2nixgg.js:243` (`K.innerHTML = f.message || ""`)
  - `resources/ts/lib/api.ts:89-96` (`showToast()`)
  - Contoh jalur input server ke error/message: `app/Libraries/StockService.php:127` (`"Sisa stok {$item['name']}: {$before} {$item['unit']}."`), `resources/ts/App.tsx:70,76`, `resources/ts/pages/ItemsPage.tsx:275,295`, `resources/ts/pages/MasterDataPage.tsx:215,235`, `resources/ts/pages/ProfilePage.tsx:164,196`
- **Risiko Konkret (Toko Maju Jaya):** Meskipun CSP (`script-src-attr 'none'`, `script-src 'self'`) memblokir eksekusi inline JavaScript (`onerror=`), pesan notifikasi yang memuat karakter HTML (mis. nama barang, nama kategori/supplier, atau nama akun yang mengandung `<a href=...>` / `<b>`) tetap dapat merender markup HTML (HTML injection / UI spoofing / tautan phishing di toast) dan berisiko menjadi stored XSS bila CSP suatu saat dilonggarkan.
- **Rencana Perbaikan Minimal:**
  - Di `resources/ts/lib/api.ts`, escape teks (`&`, `<`, `>`, `"`, `'`) sebelum dikirim ke `notyfInstance.error(...)` / `notyfInstance.success(...)` (atau gunakan helper `escapeHtml()` khusus wrapper `showToast()`).
  - Opsional jangka menengah: ganti `notyf` dengan komponen toast React JSX agar rendering selalu ter-escape otomatis tanpa inline style.
  - Tambahkan catatan di `tests/` untuk memastikan nama barang bermarkup HTML tidak dieksekusi di toast maupun ekspor CSV.

#### 2. [08/16] Rate Limiting Belum Menutup `updatePassword`, `uploadAvatar`, dan `deleteAvatar`
- **Lokasi:**
  - `app/Controllers/Auth.php:210-251` (`updatePassword()`)
  - `app/Controllers/Auth.php:288-329` (`uploadAvatar()`)
  - `app/Controllers/Auth.php:331-351` (`deleteAvatar()`)
  - `app/Controllers/Auth.php:113-116` (`register()` — belum menyertakan header `Retry-After`)
  - `app/Controllers/Auth.php:64` (`if (! $throttle->check($keyEmail, ...) || ! $throttle->check($keyIp, ...))` — *short-circuit* membuat `$keyIp` tidak ikut terhitung saat `$keyEmail` sudah penuh)
- **Risiko Konkret (Toko Maju Jaya):**
  - Bila perangkat kasir/gudang ditinggal dalam keadaan login atau sesi tercuri, penyerang dapat mencoba menebak `current_password` tanpa batas di `POST profile/password`.
  - Endpoint `POST profile/avatar` dapat dibanjiri unggahan gambar 2 MB beresolusi 4096×4096 untuk membebani CPU GD re-encode dan disk I/O XAMPP/VPS.
- **Rencana Perbaikan Minimal:**
  - Tambahkan `throttler` pada `updatePassword()` (mis. 5/menit per `user_id` + IP, return `429` + `Retry-After`, reset jika berhasil).
  - Tambahkan `throttler` pada `uploadAvatar()` & `deleteAvatar()` (mis. 10/menit per `user_id` + IP, return `429` + `Retry-After`).
  - Simpan hasil `$okEmail` dan `$okIp` pada variabel terpisah sebelum evaluasi `if` di `Auth::login()`, serta tambahkan `Retry-After` pada `Auth::register()`.
  - Saat deploy di belakang reverse proxy / Cloudflare, wajib isi `app.proxyIPs` di `.env` (`app/Config/App.php:197-214`) agar `$this->request->getIPAddress()` bukan selalu IP proxy.

#### 3. [15/16] Celah Pencatatan Anomali di `security_audit_logs`
- **Lokasi:**
  - `app/Filters/AuthFilter.php:23-41` (penolakan `401`, sesi tidak valid / `session_version` tidak cocok)
  - `app/Filters/RoleFilter.php:20-28` (penolakan `403`)
  - `app/Controllers/ApiController.php:59-70` (`guard()`), `114-125` (`checkExportThrottle()`)
  - `app/Controllers/Auth.php:114-116` (throttle register), `233-237` (gagal `current_password`), `301-305` (gagal validasi avatar)
  - `app/Libraries/StockService.php:154-179,375-406` (mutasi stok & *stock opname*)
- **Risiko Konkret (Toko Maju Jaya):** Percobaan Staff mengakses endpoint Admin (`users`, `items/export`, `transactions/opname`), pemindaian endpoint tanpa login (`401`), percobaan tebak `current_password`, unggahan file berbahaya berulang, atau koreksi stok (*opname*) anomali tidak meninggalkan jejak terpusat di `security_audit_logs` (beserta IP pelaku) untuk investigasi insiden.
- **Rencana Perbaikan Minimal:**
  - Catat `auth.access.denied` (untuk `403`) di `RoleFilter` dan `auth.unauthorized` (di-rate-limit/sampling agar tidak memenuhi DB) atau minimal log file level `warning` di `AuthFilter` bila sesi dicabut (`session_version` mismatch / akun terhapus).
  - Catat `auth.password.failed`, `auth.avatar.rejected`, `auth.register.throttled`, `export.throttled`, serta `stock.opname` di `security_audit_logs`.
  - Pertimbangkan ubah `filePermissions` log di `app/Config/Logger.php:108` dari `0644` menjadi `0640` di server Linux produksi.

#### 4. [13/16 & 16/16] Verifikasi Dependensi & Tes Otomatis Belum Dieksekusi di Sandbox
- **Lokasi:** `package-lock.json`, `composer.lock`, `tests/feature/`
- **Catatan:** Bukan celah yang terkonfirmasi, melainkan verifikasi pra-launch yang tertunda karena batasan sandbox (`403 Forbidden` pada `npm audit`, binary `composer` tidak ada di PATH, dan `Access is denied` pada `C:\xampp\php\php.exe`).
- **Catatan Cakupan Tes Tambahan (`tests/`):** Selain menjalankan 116 tes yang ada, disarankan menambahkan tes otomatis khusus untuk:
  - Penolakan CSRF `403` (saat ini `csrf` dinonaktifkan ketika `ENVIRONMENT === 'testing'` di `app/Config/Filters.php:111-113`), termasuk pada `DELETE profile/avatar`.
  - Netralisasi CSV formula injection (`=CMD|...`, `+1+1`, `@SUM(...)`, tetapi tetap menjaga angka negatif seperti `-5`).
  - Rate limiting pada `updatePassword()` dan `uploadAvatar()` setelah patch poin 08/16 diterapkan.

---

### B. Low

#### 5. [09/16] Penguatan Header Produksi (`X-Frame-Options`, `HSTS`, `expose_php`, Aset Statis)
- **Lokasi:**
  - `vendor/codeigniter4/framework/system/Filters/SecureHeaders.php:29` (`X-Frame-Options: SAMEORIGIN`)
  - `app/Config/ContentSecurityPolicy.php:96,133,157` (`styleSrcAttr = 'unsafe-inline'`, Google Fonts CDN, `$frameAncestors = 'self'`)
  - `public/.htaccess` (belum menyetel `X-Content-Type-Options: nosniff` untuk file statis langsung)
- **Evaluasi `X-Frame-Options: DENY`:** Aplikasi tidak pernah memuat halaman sendiri di dalam `<iframe>`. Oleh karena itu, mengubah `X-Frame-Options` ke **`DENY`** dan `ContentSecurityPolicy::$frameAncestors` ke **`'none'`** aman diterapkan (mengurangi permukaan *clickjacking* bahkan bila ada halaman/aset HTML lain di origin yang sama).
- **Catatan Deploy Produksi (XAMPP / Apache / Reverse Proxy):**
  - **`HSTS` (`Strict-Transport-Security`):** `app/Config/App.php:191-193` sudah mengaktifkan `forceGlobalSecureRequests = true` saat `ENVIRONMENT === 'production'` (CI4 `ForceHTTPS` mengirim HSTS 1 tahun saat request HTTPS). **Jangan** aktifkan HSTS di `localhost` HTTP; aktifkan hanya setelah domain produksi memakai HTTPS permanen (ideal mulai `max-age=300`, lalu naikkan ke `max-age=31536000; includeSubDomains`).
  - **`expose_php = Off`:** Nonaktifkan header `X-Powered-By: PHP/...` di `php.ini` produksi (serta `ServerTokens Prod` di konfigurasi utama Apache, bukan `.htaccess`).
  - **Aset statis `.htaccess`:** Tambahkan `Header always set X-Content-Type-Options "nosniff"` di dalam `<IfModule mod_headers.c>` pada `public/.htaccess`.
  - **CSP & Font Lokal:** Self-hosting font `Archivo` dan `Public Sans` memungkinkan penghapusan `https://fonts.googleapis.com` dan `https://fonts.gstatic.com` dari CSP untuk isolasi origin penuh. Refaktor inline style dinamis (`DashboardPage.tsx:375,408,412,592,593`, `TableState.tsx:18`) + toast Notyf diperlukan sebelum `styleSrcAttr 'unsafe-inline'` dapat dicabut.

#### 6. [11/16] Fallback Tanpa Re-encode pada `AvatarService` bila `ext-gd` Nonaktif
- **Lokasi:** `app/Libraries/AvatarService.php:196-206`, `composer.json`
- **Risiko Konkret:** Jika ekstensi PHP `gd` mati atau gagal mem-parsing gambar manipulatif (polyglot), `processAndSave()` beralih ke `$fallbackMover` yang menyimpan byte asli file unggahan (meski tetap di luar web root dengan `.htaccess` denied dan `nosniff`).
- **Rencana Perbaikan Minimal:** Pastikan `extension=gd` aktif di produksi (deklarasikan `"ext-gd": "*"` pada `composer.json` bila cocok dengan lingkungan tim), atau pertimbangkan *fail-closed* (tolak upload alih-alih menyimpan file mentah) bila `reencodeWithGd()` mengembalikan `false` pada mode produksi.

#### 7. [14/16] `gitleaks` Belum Terpasang untuk Pemindaian Entropi Riwayat Git Penuh
- **Lokasi:** Riwayat Git seluruh branch (15+ commit termasuk aset bundle lama di `public/build/`).
- **Status Aktual:** `.env` dan `/writable/uploads/*` sudah benar di `.gitignore`, `.env` tidak pernah masuk Git, dan regex pola secret tidak menemukan rahasia asli (satu-satunya hit `cf0598b:app/Config/Exceptions.php` adalah daftar nama kunci yang disamarkan dari trace). Jalankan `gitleaks` secara lokal untuk memastikan tidak ada secret berformat kustom di commit lama.

---

### C. Info / Penguatan Kebersihan Kode

1. **`app/Config/Security.php:36`:** `$tokenName = 'csrf_test_name'` masih memakai nama default CI4. Menggantinya menjadi mis. `csrf_mj_wms` merapikan identitas (tidak memengaruhi kekuatan kriptografis karena `headerName` sudah `X-CSRF-TOKEN` dan `$tokenRandomize = true`).
2. **`app/Controllers/Auth.php:30`:** `DUMMY_HASH` memakai bcrypt cost `10` (sesuai default PHP 8.2/8.3). Bila runtime produksi naik ke PHP 8.4+ (default cost `12`), perbarui hash dummy agar waktu verifikasi tetap seimbang.
3. **`app/Models/ItemModel.php:260-273`:** `summary()` menyisipkan `$todayStr` dan `$soonStr` langsung ke string SQL `select($select, false)`. Keduanya berasal dari `ExpiryHelper::today()->format('Y-m-d')` sehingga aman, namun `db->escape()` atau query terparameterisasi akan membuatnya lebih tahan *refactor*.
4. **`app/Models/ItemModel.php:344-361`:** `purchase_price` dan `selling_price` mengizinkan nilai `0` (`greater_than_equal_to[0]`). Pastikan hal ini sesuai kebutuhan bisnis Toko Maju Jaya (mis. barang sampel/bonus vs wajib `> 0`).
5. **`app/Views/errors/html/error_exception.php`:** Memuat `onload`, `onclick`, dan `style=` bawaan template debug CI4 — hanya tampil di non-produksi karena `app/Config/Boot/production.php:15,24` menetapkan `display_errors = '0'` dan `CI_DEBUG = false`. Pastikan `CI_ENVIRONMENT = production` di server live.
6. **`public/.htaccess:25-27`:** Redirect `www.` saat ini mengarah ke `http://%1` (bukan `https://%1`) ketika `HTTPS != on`. Saat deploy HTTPS produksi, arahkan langsung ke `https://` agar tidak terjadi dua hop redirect.
7. **`app/Controllers/Auth.php` (`UserModel.php:30`):** Pastikan akun admin produksi memakai password kuat yang unik (bukan nilai seed lokal), dan jangan jalankan `UserSeeder` akun staff demo di produksi (sudah dijaga `if (ENVIRONMENT !== 'production')` di `UserSeeder.php:30`).

---

## 4. Checklist Uji Manual Pra-Launch (Lokal)

Jalankan perintah berikut di terminal PowerShell lokal (di root proyek) untuk menutup item `SKIPPED`/`PARTIAL` yang dibatasi sandbox:

### 1. Audit Dependensi (13/16)
```powershell
npm audit
composer audit
```
*(Bila `composer` tidak ada di PATH, gunakan `C:\xampp\php\php.exe C:\path\to\composer.phar audit`.)*

### 2. Pemindaian Secret Riwayat Git (14/16)
```powershell
gitleaks detect --no-banner --redact
```
*(Instalasi opsional: `winget install Gitleaks.Gitleaks`.)*

### 3. Suite Tes Otomatis PHPUnit (16/16)
```powershell
C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage
```

### 4. Uji Runtime `ext-gd` & Konfigurasi PHP Produksi (09/16 & 11/16)
```powershell
C:\xampp\php\php.exe -m | Select-String -Pattern "gd|fileinfo|sqlite3|mysqli"
C:\xampp\php\php.exe -i | Select-String -Pattern "expose_php|display_errors|session\.cookie_httponly|upload_max_filesize|post_max_size"
```

### 5. Uji Header HTTP, CSRF, & Rate Limit (Server Nyata / Staging)
```powershell
# Cek security header halaman login (ganti URL ke domain HTTPS staging/produksi)
curl.exe -sI https://DOMAIN-ANDA/login

# Pastikan X-Powered-By tidak muncul, X-Content-Type-Options: nosniff,
# Content-Security-Policy, Referrer-Policy, X-Frame-Options, dan HSTS (khusus HTTPS) hadir.

# Cek header aset statis build
curl.exe -sI https://DOMAIN-ANDA/build/assets/main-Co2nixgg.js

# Pastikan akses langsung ke folder avatar ditolak (403/404)
curl.exe -sI https://DOMAIN-ANDA/writable/uploads/avatars/index.html

# Pastikan POST mutasi tanpa X-CSRF-TOKEN ditolak 403
curl.exe -i -X POST https://DOMAIN-ANDA/login -H "Content-Type: application/json" -d "{}"
```

### 6. Checklist `.env` Produksi (Jangan Di-commit)
- [ ] `CI_ENVIRONMENT = production`
- [ ] `app.baseURL = 'https://DOMAIN-ANDA/'`
- [ ] `app.forceGlobalSecureRequests = true`
- [ ] `cookie.secure = true`
- [ ] `auth.allowRegistration = false`
- [ ] `app.proxyIPs` diisi bila berada di balik Nginx/Cloudflare/Load Balancer
- [ ] `encryption.key` unik dan kuat (dihasilkan via `php spark key:generate`)
- [ ] Password database & akun admin produksi kuat dan berbeda dari lokal
- [ ] Pastikan file `public/hot` tidak ada di server produksi
