# Laporan Audit Keamanan Aplikasi (Read-Only)

**Target:** Aplikasi Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.6 API, MySQL/XAMPP)  
**Tanggal Audit:** 2026-12-23  
**Mode:** Audit kode statis & inspeksi konfigurasi read-only (tanpa modifikasi kode, konfigurasi, dependency, maupun database)  
**Baseline Standar:** OWASP Top 10 (2021), OWASP API Security Top 10 (2023), OWASP ASVS / WSTG, dan CWE

> **Catatan cakupan & uji yang di-`SKIPPED`:**
> - **Uji dinamis HTTP / live-server (Tahap 2–4 runtime, CORS preflight, header HTTP aktual, SQLi/XSS live PoC, uji race condition paralel):** `SKIPPED` — tidak ada server lokal yang aktif mendengarkan port `80`, `443`, `3306`, `5173`, atau `8080`, dan akses ke `C:\xampp\php\php.exe` dibatasi (`Access is denied`).
> - **`npm audit` & `composer audit`:** `SKIPPED` — `npm audit` mengembalikan `403 Forbidden` (akses keluar ke `registry.npmjs.org` tidak diizinkan), sedangkan `php` dan `composer` tidak ada di `PATH` (`C:\xampp\php\php.exe` ditolak aksesnya). Versi paket tetap dicatat dari `composer.lock` dan `package-lock.json`.
> - **Tahap 6 (Verifikasi Browser & Storage Klien):** `SKIPPED` — browser automation tidak tersedia pada sesi ini dan tidak ada server lokal aktif.
> - **Uji login dinamis per role:** `SKIPPED` — kredensial tidak dicetak sesuai batasan kerahasiaan dan server tidak aktif. Jika ingin melanjutkan uji dinamis nanti, jalankan Apache/MySQL (atau `php spark serve`) dan konfirmasi kredensial akun uji `admin` serta `staff` yang boleh dipakai.

---

## 1. Ringkasan Kepatuhan Standar

### OWASP Top 10 (2021)

| Kode | Kategori | Status | Ringkasan Bukti |
|---|---|---|---|
| **A01:2021** | Broken Access Control | **PARTIAL** | Filter berlapis (`auth` + `role:admin` di [app/Config/Routes.php](../app/Config/Routes.php#L88-L133) + `guard()` di controller), `$hasValidSession` & `AuthFilter` membaca ulang role dari DB per request, dan CSRF global aktif. Namun `staff` dapat mengakses `POST /transactions/opname`, `GET /items/export`, dan harga beli/nilai inventaris (**NEEDS REVIEW**), serta tidak ada `session_version` check pada `$hasValidSession()`. |
| **A02:2021** | Cryptographic Failures | **PARTIAL** | Password di-hash `password_hash(..., PASSWORD_DEFAULT)` ([app/Models/UserModel.php](../app/Models/UserModel.php#L201)), `encryption.key` terisi 72 karakter di `.env` (format `hex2bin:` 256-bit), dan `.env` tidak terlacak Git. Namun `Cookie::$secure = false` & `App::$forceGlobalSecureRequests = false` belum kondisional terhadap `ENVIRONMENT === 'production'`. |
| **A03:2021** | Injection | **PASS** *(statis)* | Semua query memakai Query Builder/parameter binding (`?` pada [app/Libraries/StockService.php](../app/Libraries/StockService.php#L98-L101)), allowlist kolom `sortMap` ([app/Models/ItemModel.php](../app/Models/ItemModel.php#L146-L158)), tidak ada `dangerouslySetInnerHTML`/`innerHTML`/`eval`/`exec`. CSV export menetralkan awalan formula (`=`, `+`, `-`, `@`, `\t`, `\r`) di [app/Controllers/ApiController.php](../app/Controllers/ApiController.php#L84-L91). Uji payload dinamis `SKIPPED`. |
| **A04:2021** | Insecure Design | **PARTIAL** | Transaksi stok & opname sudah atomik dengan `transBegin()`/`FOR UPDATE` + `WHERE stock = $before` + DB CHECK `stock >= 0`. Namun registrasi publik default **terbuka** (`auth.allowRegistration` tidak diset di `.env`), kebijakan password belum menolak password umum (`seed.adminPassword` lemah), dan `POST /transactions/opname` dapat dilakukan oleh `staff`. |
| **A05:2021** | Security Misconfiguration | **FAIL** | `Database::$default['DBDebug']` hardcoded `true` ([app/Config/Database.php](../app/Config/Database.php#L36)), `Exceptions::$sensitiveDataInTrace` kosong ([app/Config/Exceptions.php](../app/Config/Exceptions.php#L59)), `CI_ENVIRONMENT=development` & DB `root` tanpa password di `.env`, `Cookie::$secure = false`, `App::$forceGlobalSecureRequests = false`, CSP memuat `styleSrcAttr = 'unsafe-inline'`, dan `vite.config.ts` memakai `cors: true` (hanya dev). |
| **A06:2021** | Vulnerable & Outdated Components | **SKIPPED** | `composer.lock` (`codeigniter4/framework v4.7.6`, `laminas/laminas-escaper 2.18.0`, `psr/log 3.0.2`, `fakerphp/faker v1.24.1`, `phpunit/phpunit 10.5.67`) & `package-lock.json` (`react 19.3.1`, `react-dom 19.3.1`, `vite 6.4.6`, `bootstrap 5.3.9`, `notyf 3.10.0`, `lucide-react 0.462.0`, `rollup 4.71.0`, `esbuild 0.25.12`) tersedia. Pemeriksaan CVE online (`npm audit` & `composer audit`) tidak dapat dijalankan di sandbox. |
| **A07:2021** | Identification & Authentication Failures | **PARTIAL** | Mitigasi baik: dummy bcrypt hash anti-timing enumeration, pesan login generik, throttling `5/min` per IP+email & `30/min` per IP, `session()->regenerate(true)` saat login & ganti password, `session_version` revocation. Temuan: `seed.adminPassword` di `.env` lemah (8 karakter, pola umum) dan dipakai ulang untuk akun `staff@majujaya.test` di [app/Database/Seeds/UserSeeder.php](../app/Database/Seeds/UserSeeder.php#L29-L47), `Session::$regenerateDestroy = false`, serta sesi lama tanpa `session_version` tidak ikut dicabut. |
| **A08:2021** | Software & Data Integrity Failures | **PARTIAL** | Build produksi tidak menghasilkan `.map` source map (`public/build/` bersih) dan `vite_helper.php` memvalidasi path manifest + menolak `..`/skema asing. Namun font Google Fonts di [app/Views/react/shell.php](../app/Views/react/shell.php#L44-L46) dimuat tanpa SRI (batasan teknis CSS dinamis Google Fonts). |
| **A09:2021** | Security Logging & Monitoring Failures | **FAIL** | Tidak ada satu pun pemanggilan `log_message()` di `app/` untuk kejadian keamanan (login berhasil/gagal, register, logout, ganti/reset password, CRUD user/role, CRUD kategori/supplier). `ItemAuditLogModel` hanya mencatat create/update barang; penghapusan barang justru ikut menghapus log auditnya karena FK `ON DELETE CASCADE` ([app/Database/Migrations/2026-12-14-000002_CreateItemAuditLogsTable.php](../app/Database/Migrations/2026-12-14-000002_CreateItemAuditLogsTable.php#L21)). Di produksi `Logger::$threshold = 4` memotong log level `info`/`notice`/`warning`. |
| **A10:2021** | Server-Side Request Forgery (SSRF) | **PASS** *(statis)* | Tidak ditemukan pemanggilan `curl_init`, HTTP client ke URL input user, maupun `file_get_contents` terhadap input pengguna. `vite_helper.php` membatasi probe `fsockopen` hanya ke allowlist `localhost`/`127.0.0.1`/`[::1]` dan hanya di luar `production`. |

### OWASP API Security Top 10 (2023)

| Kode | Kategori | Status | Ringkasan Bukti |
|---|---|---|---|
| **API1:2023** | Broken Object Level Authorization (BOLA) | **PASS** *(statis)* | Aplikasi ini single-tenant gudang (semua data inventaris dimiliki bersama oleh toko); aksi tulis master data/user dikunci ke `admin`, dan aksi profil (`profile`, `profile/password`) selalu memakai `$this->currentUserId()` dari sesi server. |
| **API2:2023** | Broken Authentication | **PARTIAL** | Session cookie (`HttpOnly`, `SameSite=Lax`), CSRF double-submit + `tokenRandomize`, dummy hash, throttling login/register, dan `session_version` revocation sudah baik. Celah: `seed.adminPassword` lemah & shared dengan staff dev, `Cookie::$secure = false`, `AuthFilter` melewati cek `session_version` bila key belum ada di sesi lama, dan `DUMMY_HASH` cost `10` berpotensi timpang pada PHP 8.4+. |
| **API3:2023** | Broken Object Property Level Authorization (BOPLA) | **PASS** | Mass assignment dicegah: `$protectFields = true` dan whitelist `$allowedFields` pada semua Model; `Auth::register()` memaksa `'role' => 'staff'` tanpa membaca `role` dari input; `Items::update()` mengecualikan `stock` ([app/Controllers/Items.php](../app/Controllers/Items.php#L288-L300)); `UserModel::PUBLIC_FIELDS` mengecualikan kolom `password`. |
| **API4:2023** | Unrestricted Resource Consumption | **PARTIAL** | `Items::index` & `Transactions::index` membatasi `per_page <= 200`; `Users` & `MasterData` tetap `10`. Namun `GET /items/export`, `GET /transactions/export`, `GET /transactions/items` (bila `limit` kosong), `GET /items/low-stock`, `GET /categories/options`, dan `GET /suppliers/options` memakai `findAll()` **tanpa batas baris** dan tanpa rate limiting non-auth. |
| **API5:2023** | Broken Function Level Authorization (BFLA) | **PARTIAL** | Seluruh endpoint admin dikunci filter `role:admin` **dan** `guard('admin')`. Namun `POST /transactions/opname` berada pada grup `auth` sehingga `staff` dapat mengubah stok fisik secara langsung tanpa otorisasi admin (**NEEDS REVIEW**). |
| **API6:2023** | Unrestricted Access to Sensitive Business Flows | **PARTIAL** | Register dibatasi `10/jam/IP`, login dibatasi per IP+email (`5/menit`) dan per IP (`30/menit`). Namun `POST /transactions` & `POST /transactions/opname` tidak memiliki rate limit atau batasan rentang `transaction_date`, dan registrasi publik terbuka secara default. |
| **API7:2023** | SSRF | **PASS** | Sama seperti A10:2021. |
| **API8:2023** | Security Misconfiguration | **FAIL** | Sama seperti A05:2021 (`DBDebug => true`, `forceGlobalSecureRequests = false`, `Cookie::$secure = false`, `Exceptions::$sensitiveDataInTrace = []`, `styleSrcAttr = 'unsafe-inline'`, `proxyIPs = []`). |
| **API9:2023** | Improper Inventory Management | **PASS** | `$autoRoute = false` ([app/Config/Routing.php](../app/Config/Routing.php#L97)), seluruh route didefinisikan eksplisit di [app/Config/Routes.php](../app/Config/Routes.php), tidak ada route debug/test/legacy yang aktif (kecuali `__hot-reload` CI4 yang hanya didaftarkan saat `ENVIRONMENT === 'development'`). |
| **API10:2023** | Unsafe Consumption of APIs | **PASS** | Backend tidak mengonsumsi API eksternal mana pun. |

---

## 2. Daftar Temuan Keamanan

### [HIGH] SEC-01 — Konfigurasi `DBDebug` Hardcoded `true`
- **Referensi:** `A05:2021`, `API8:2023`, `CWE-209` (Generation of Error Message Containing Sensitive Information)
- **Lokasi:** [app/Config/Database.php](../app/Config/Database.php#L36)
- **PoC / Reproduksi:** Jalankan aplikasi dengan `CI_ENVIRONMENT = production` lalu picu query error/constraint violation tak tertangani (misalnya pada controller atau migrasi/koneksi DB yang melempar `DatabaseException`).
- **Expected vs Actual:** *Expected:* `DBDebug` otomatis mati (`false`) saat `ENVIRONMENT === 'production'` agar query SQL/skema/path internal tidak bocor. *Actual:* `'DBDebug' => true` selalu aktif di semua environment. (Catatan: beberapa path `delete()` dan `register()` sudah menangani return `false` saat `DBDebug=false`, terbukti di [tests/feature/ProductionModeTest.php](../tests/feature/ProductionModeTest.php#L28-L55), namun config default-nya belum mengunci `DBDebug` secara otomatis.)
- **Bukti:** `app/Config/Database.php:36: 'DBDebug' => true,`
- **Rekomendasi:** Ubah menjadi `'DBDebug' => ENVIRONMENT !== 'production',` (atau set `database.default.DBDebug = false` di `.env` produksi sekaligus jadikan kondisional di kode).

### [HIGH] SEC-02 — Tidak Ada Security Audit Logging & Penghapusan Barang Menghapus Riwayat Audit
- **Referensi:** `A09:2021`, `CWE-778` (Insufficient Logging)
- **Lokasi:** [app/Controllers/Auth.php](../app/Controllers/Auth.php), [app/Controllers/Users.php](../app/Controllers/Users.php), [app/Controllers/Items.php](../app/Controllers/Items.php#L242-L269), [app/Controllers/MasterDataController.php](../app/Controllers/MasterDataController.php), [app/Database/Migrations/2026-12-14-000002_CreateItemAuditLogsTable.php](../app/Database/Migrations/2026-12-14-000002_CreateItemAuditLogsTable.php#L21), [app/Config/Logger.php](../app/Config/Logger.php#L42)
- **PoC / Reproduksi:** Lakukan login gagal berulang, ubah role/reset password user, hapus user/kategori/supplier, atau hapus barang baru yang belum punya transaksi — tidak ada jejak audit keamanan yang tertulis.
- **Expected vs Actual:** *Expected:* Login berhasil/gagal, perubahan/penghapusan user & role, perubahan master data, dan penghapusan item tercatat secara permanen (tanpa password/token). *Actual:* Pencarian `log_message` di seluruh `app/` menghasilkan **0 temuan**. `ItemAuditLogModel` hanya mencatat `create` dan `update` item; saat item dihapus, FK `item_id` dengan `ON DELETE CASCADE` ikut menghapus seluruh histori audit item tersebut. Selain itu `Logger::$threshold = 4` di produksi mengabaikan log `info`/`notice`/`warning`.
- **Bukti:**
  - `CreateItemAuditLogsTable.php:21: $this->forge->addForeignKey('item_id', 'items', 'id', 'CASCADE', 'CASCADE');`
  - `Logger.php:42: public $threshold = (ENVIRONMENT === 'production') ? 4 : 9;`
- **Rekomendasi:** Buat tabel `security_audit_logs` (append-only, kolom `actor_user_id`, `action`, `target_type`, `target_id`, `ip_address`, `metadata_json`, `created_at`) tanpa `ON DELETE CASCADE` ke `items`; catat login sukses/gagal (tanpa password), register, logout, ganti/reset password, CRUD user/role, CRUD master data, dan delete item.

### [HIGH] SEC-03 — Password Admin Seed Lemah & Digunakan Ulang untuk Akun Staff (Dev)
- **Referensi:** `A07:2021`, `API2:2023`, `CWE-521` (Weak Password Requirements), `CWE-798`
- **Lokasi:** `.env` (variabel `seed.adminPassword`), [app/Database/Seeds/UserSeeder.php](../app/Database/Seeds/UserSeeder.php#L12-L47), [app/Models/UserModel.php](../app/Models/UserModel.php#L21-L22)
- **Expected vs Actual:** *Expected:* Akun admin memakai password kuat/unik dan kebijakan password menolak password lemah/umum. *Actual:* Inspeksi flag boolean pada `.env` (tanpa mencetak nilai) menunjukkan `seed.adminPassword_len=8` dan `seed.adminPassword_is_weak_common=True`. Pada non-produksi, `UserSeeder.php` juga menyisipkan `staff@majujaya.test` dengan password yang sama persis dengan admin. `UserModel` hanya memeriksa `min_length[8]`/`max_length[72]`.
- **Bukti:**
  - Hasil pemeriksaan boolean `.env`: `seed_adminPassword_set=True`, `seed_adminPassword_len=8`, `seed_adminPassword_is_weak_common=True`.
  - `UserSeeder.php:43`: `'password' => password_hash($password, PASSWORD_DEFAULT)` dipakai di dalam loop untuk admin maupun staff.
- **Rekomendasi:** Ganti `seed.adminPassword` menjadi password acak kuat (minimal 12–16 karakter), pisahkan variabel `seed.staffPassword` untuk akun demo dev, dan tambahkan penolakan password umum/kompleksitas minimal pada `UserModel`.

### [MEDIUM] SEC-04 — Cookie `Secure` & `forceGlobalSecureRequests` Belum Kondisional untuk Produksi HTTPS
- **Referensi:** `A02:2021`, `A05:2021`, `API2:2023`, `CWE-614` (Sensitive Cookie in HTTPS Session Without 'Secure' Attribute), `CWE-319`
- **Lokasi:** [app/Config/Cookie.php](../app/Config/Cookie.php#L57), [app/Config/App.php](../app/Config/App.php#L160)
- **Expected vs Actual:** *Expected:* Saat `ENVIRONMENT === 'production'`, `forceGlobalSecureRequests = true` (mengaktifkan redirect HTTPS + HSTS) dan `Cookie::$secure = true` agar `ci_session` dan `csrf_cookie_name` tidak pernah dikirim lewat HTTP polos. *Actual:* Keduanya hardcoded `false`.
- **Bukti:** `Cookie.php:57: public bool $secure = false;` dan `App.php:160: public bool $forceGlobalSecureRequests = false;`
- **Rekomendasi:** Tambahkan konstruktor pada `Config\App` dan `Config\Cookie` (atau wajibkan di `.env` produksi) agar aktif otomatis saat `ENVIRONMENT === 'production'`, dan aktifkan `ContentSecurityPolicy::$upgradeInsecureRequests = true` di produksi.

### [MEDIUM] SEC-05 — Endpoint Export & Dropdown Tanpa Batas Baris (Unbounded Query)
- **Referensi:** `API4:2023`, `CWE-770` / `CWE-400`
- **Lokasi:** [app/Models/ItemModel.php](../app/Models/ItemModel.php#L103-L111), [app/Models/ItemModel.php](../app/Models/ItemModel.php#L162-L180), [app/Models/StockTransactionModel.php](../app/Models/StockTransactionModel.php#L112-L127), [app/Controllers/Items.php](../app/Controllers/Items.php#L38-L73), [app/Controllers/Transactions.php](../app/Controllers/Transactions.php#L51-L91)
- **Expected vs Actual:** *Expected:* Seluruh endpoint daftar/ekspor memiliki batas maksimum baris (atau streaming/chunking) dan rate limit. *Actual:* `GET /items/export`, `GET /transactions/export`, `GET /transactions/items` (bila query `limit` tidak dikirim), `GET /items/low-stock`, `GET /categories/options`, dan `GET /suppliers/options` memanggil `findAll()`/`getResultArray()` tanpa `LIMIT`. `csvResponse()` juga menampung seluruh CSV di memori (`php://temp`).
- **Bukti:** `ItemModel.php:110: return $this->findAll();`, `ItemModel.php:180: return $builder->findAll();`, `StockTransactionModel.php:122: ->findAll();`
- **Rekomendasi:** Terapkan batas atas (mis. 5.000–10.000 baris untuk export atau wajibkan rentang tanggal maksimal pada `/transactions/export`), terapkan default cap (mis. 200) di `ItemModel::options()`, dan pertimbangkan throttling ringan untuk endpoint export.

### [MEDIUM] SEC-06 — `auth.allowRegistration` Default Terbuka (`true`)
- **Referensi:** `A04:2021`, `API6:2023`, `CWE-284`
- **Lokasi:** `.env` (baris `# auth.allowRegistration = false` masih dikomentari), [app/Controllers/Auth.php](../app/Controllers/Auth.php#L239-L244), [app/Views/react/shell.php](../app/Views/react/shell.php#L24)
- **Expected vs Actual:** *Expected:* Aplikasi manajemen gudang internal idealnya *fail-closed* (registrasi publik ditutup default) atau diputuskan eksplisit. *Actual:* `env('auth.allowRegistration', true)` membuka registrasi publik untuk siapa saja jika variabel tidak diset. (Mitigasi positif: server tetap memaksa `role = 'staff'` dan membatasi `10/jam/IP`.)
- **Bukti:** Hasil cek `.env`: `allowRegistration_set=False`. `Auth.php:241`: `filter_var(env('auth.allowRegistration', true), ...)`
- **Rekomendasi:** Ubah default menjadi `false` di `Auth.php` dan `shell.php` saat menuju produksi agar hanya Admin yang dapat membuat akun baru (`POST /users`).

### [MEDIUM] SEC-07 — Hak Akses `staff` pada Stock Opname, Export, & Data Harga Beli (`NEEDS REVIEW`)
- **Referensi:** `A01:2021`, `API5:2023`, `CWE-269` / `CWE-200` (Prinsip Least Privilege)
- **Lokasi:** [app/Config/Routes.php](../app/Config/Routes.php#L96-L108), [app/Controllers/Items.php](../app/Controllers/Items.php#L38-L108), [app/Controllers/Transactions.php](../app/Controllers/Transactions.php#L102-L120)
- **Expected vs Actual:** *Expected:* Akses koreksi stok langsung (`stock opname`), ekspor massal seluruh data (`items/export`, `transactions/export`), serta harga beli/HPP/potensi omzet dan audit log harga dibatasi sesuai kebutuhan peran. *Actual:* Semua endpoint tersebut dapat diakses oleh `staff`.
- **Bukti:** `Routes.php:108: $routes->post('transactions/opname', 'Transactions::opname');` berada di grup `['filter' => 'auth']`, bukan `['auth', 'role:admin']`.
- **Rekomendasi:** Konfirmasi kebijakan bisnis: bila hanya Admin/Supervisor yang boleh melakukan opname & melihat valuasi HPP/ekspor massal, pindahkan endpoint tersebut ke grup `role:admin` (atau sembunyikan kolom harga beli bagi `staff` di backend).

### [LOW] SEC-08 — `Exceptions::$sensitiveDataInTrace` Kosong & `Session::$regenerateDestroy = false`
- **Referensi:** `A05:2021`, `A07:2021`, `CWE-532`, `CWE-384`
- **Lokasi:** [app/Config/Exceptions.php](../app/Config/Exceptions.php#L59), [app/Config/Session.php](../app/Config/Session.php#L93)
- **Bukti:** `Exceptions.php:59: public array $sensitiveDataInTrace = [];` dan `Session.php:93: public bool $regenerateDestroy = false;`
- **Dampak:** Saat mode `development` atau log exception tertulis, nilai sensitif dalam argumen fungsi/request dapat muncul di debug trace; dan file sesi lama tidak langsung dihapus ketika CI4 melakukan auto-regenerate tiap 300 detik (menunggu GC).
- **Rekomendasi:** Isi `$sensitiveDataInTrace` (mis. `['password', 'current_password', 'new_password', 'password_confirm', 'token', 'X-CSRF-TOKEN', 'authorization']`) dan set `$regenerateDestroy = true` (setelah memastikan tidak ada kendala pada request paralel).

### [LOW] SEC-09 — CSP `styleSrcAttr = 'unsafe-inline'` & Font Eksternal Tanpa SRI
- **Referensi:** `A05:2021`, `A08:2021`, `CWE-693`
- **Lokasi:** [app/Config/ContentSecurityPolicy.php](../app/Config/ContentSecurityPolicy.php#L84-L99), [app/Views/react/shell.php](../app/Views/react/shell.php#L44-L46)
- **Bukti:** `ContentSecurityPolicy.php:99: public array|string $styleSrcAttr = 'unsafe-inline';` (dipakai untuk inline style React seperti `style={{ width: 'auto' }}` di [resources/ts/pages/ReportsPage.tsx](../resources/ts/pages/ReportsPage.tsx#L394)). Google Fonts dimuat eksternal tanpa `integrity` (karena CSS dinamis per user-agent).
- **Dampak:** `script-src` sudah ketat (`'self'`, `scriptSrcAttr = 'none'`, `objectSrc = 'none'`, `frameAncestors = 'self'`), sehingga risiko XSS sangat rendah; namun `'unsafe-inline'` pada `style-src-attr` melonggarkan CSP untuk CSS injection dan ketergantungan Google Fonts berisiko privasi/ketersediaan.
- **Rekomendasi:** Pertimbangkan self-host font (`Archivo` & `Public Sans`) di `public/fonts/` agar `styleSrc`/`styleSrcElem`/`fontSrc` dapat dipersempit menjadi `'self'`, dan pindahkan inline `style` statis ke class CSS.

### [LOW] SEC-10 — Celah Kecil pada Validasi `session_version`, `opname` Notes, & Throttler Reverse Proxy
- **Referensi:** `A07:2021`, `A04:2021`, `CWE-613`, `CWE-20`
- **Lokasi:**
  1. [app/Filters/AuthFilter.php](../app/Filters/AuthFilter.php#L37) — `if ($session->has('session_version') && ...)` melewati pencabutan sesi apabila ada file sesi lama pra-migrasi yang belum memiliki key `session_version`.
  2. [app/Config/Routes.php](../app/Config/Routes.php#L10-L24) — `$hasValidSession()` tidak memeriksa `session_version` (dapat memicu redirect `/login → /dashboard → /login` bila sesi telah dicabut).
  3. [app/Libraries/StockService.php](../app/Libraries/StockService.php#L264-L268) — `opname()` diam-diam mengubah `notes` non-string menjadi `null` alih-alih menolak `422` seperti `record()` ([app/Libraries/StockService.php](../app/Libraries/StockService.php#L65-L69)), dan `transaction_date` belum dibatasi rentang tanggal wajar.
  4. [app/Controllers/ApiController.php](../app/Controllers/ApiController.php#L84-L91) — `csvResponse()` sudah menetralkan `=`, `+`, `-`, `@`, `\t`, `\r` (bagus), tetapi tidak menetralkan karakter `\n` awal atau spasi awal jika data masuk lewat DB/seed langsung.
  5. [app/Controllers/Auth.php](../app/Controllers/Auth.php#L24) — `DUMMY_HASH` memakai bcrypt cost `10`; bila server produksi memakai PHP 8.4+ (default cost `12`), waktu verifikasi user ada vs tidak ada kembali dapat berbeda.
  6. [app/Config/App.php](../app/Config/App.php#L183) — `$proxyIPs = []`; di balik reverse proxy, semua user berbagi satu IP sehingga rate limit `30/min/IP` dapat memicu lockout massal.

### [INFO] SEC-11 — Cakupan Tes Keamanan, Artefak `writable/`, & Sinkronisasi Validasi Frontend
- **Lokasi & Bukti:**
  - [tests/feature/FiltersTest.php](../tests/feature/FiltersTest.php#L14-L28): belum menguji rute baru (`POST /users`, `POST /users/(:num)/reset-password`, `POST /profile`, `POST /profile/password`, `GET /items/export`, `GET /items/(:num)/history`, `GET /transactions/export`, `GET /transactions/trend`, `POST /transactions/opname`).
  - [vite.config.ts](../vite.config.ts#L55): `cors: true` aktif pada Vite dev server saja (tidak memengaruhi build produksi).
  - [resources/ts/pages/UsersPage.tsx](../resources/ts/pages/UsersPage.tsx#L391) & [resources/ts/pages/ProfilePage.tsx](../resources/ts/pages/ProfilePage.tsx#L136): `minLength={2}` untuk nama (backend `min_length[3]`), dan input password di halaman tersebut belum memiliki `maxLength={72}`.
  - `writable/`: terdapat 6 file log lama (termasuk `log-2026-11-30.log` yang memuat error koneksi MySQL & path lokal), 43 file session, dan 32 file debugbar; semua aman **hanya jika** document root mengarah ke `public/` dan `.htaccess` aktif.
  - **Cek Frontend Build & Secret:** tidak ada variabel `VITE_*` atau `import.meta.env` di `resources/ts/`, tidak ada file `.map` di `public/build/`, dan pemindaian regex pada `public/build/assets/*.js` tidak menemukan secret/kunci/hash.

### Catatan Non-Keamanan (Di Luar Ruang Lingkup AppSec)
- Di [resources/ts/pages/ReportsPage.tsx](../resources/ts/pages/ReportsPage.tsx#L599-L609) dan [resources/ts/pages/ReportsPage.tsx](../resources/ts/pages/ReportsPage.tsx#L673-L683), blok `<tfoot>` pada tab `low_stock` dan `movements` keliru membaca `invLoading`/`invRows` (sisa copy-paste).

---

## 3. Checklist Gap Sebelum Produksi (XAMPP → Server HTTPS Publik)

- [ ] Ubah `CI_ENVIRONMENT = production` di `.env` (mematikan Debug Toolbar, `display_errors`, `CI_DEBUG`, serta route `__hot-reload`).
- [ ] Ubah `app.baseURL` ke URL `https://...` resmi produksi dan pastikan `App::$allowedHostnames` sesuai domain.
- [ ] Set `DBDebug => ENVIRONMENT !== 'production'` di [app/Config/Database.php](../app/Config/Database.php#L36) (atau `database.default.DBDebug = false`).
- [ ] Ganti akun DB `root` tanpa password menjadi user MySQL khusus dengan hak akses minimum (hanya DB aplikasi) dan password kuat.
- [ ] Aktifkan `forceGlobalSecureRequests = true` dan `Cookie::$secure = true` (serta HSTS di web server/CI4 dan `ContentSecurityPolicy::$upgradeInsecureRequests = true`).
- [ ] Aktifkan `auth.allowRegistration = false` di `.env` (dan ubah default kode menjadi `false`) jika pendaftaran mandiri tidak diperlukan.
- [ ] Rotasi `seed.adminPassword` ke password kuat/unik (jangan jalankan seeder akun staff demo di produksi) dan pastikan `encryption.key` unik per environment.
- [ ] Konfigurasi **DocumentRoot** Apache/Nginx langsung ke folder **`public/`** (bukan root proyek) agar `.env`, `app/`, `writable/`, `composer.json`, `composer.lock`, `docs/`, dan `tests/` tidak dapat diakses via HTTP; verifikasi `Options -Indexes` & `ServerSignature Off` tetap aktif.
- [ ] Bersihkan file `writable/debugbar/*`, `writable/logs/*` lama, dan `writable/session/*` sisa development sebelum go-live; pastikan `public/hot` tidak ada (saat ini `False`).
- [ ] Jika berada di balik reverse proxy (Nginx/Cloudflare/Load Balancer), isi `App::$proxyIPs` agar throttling IP (`Auth::login`/`Auth::register`) bekerja akurat.
- [ ] Jalankan di mesin yang memiliki PHP/Composer & akses internet: `composer audit`, `npm audit`, serta uji dinamis header HTTP (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, `Strict-Transport-Security`), CORS preflight, dan uji race condition paralel pada `POST /transactions`.
- [ ] (Opsional/disarankan) Self-host Google Fonts untuk menghilangkan ketergantungan eksternal dan memperketat CSP.

---

## 4. Konfirmasi Kebersihan

- **Perubahan kode / config / DB:** Audit tidak mengubah kode sumber, file konfigurasi, dependency, maupun skema database. Satu-satunya file baru yang dibuat atas permintaan pengguna adalah laporan ini (`docs/SECURITY-AUDIT-REPORT.md`).
- **Git & dependency:** Tidak ada `git add`, `git commit`, `git push`, `npm audit fix`, maupun `composer update` yang dijalankan.
- **Data uji `TEST_QA_SEC_`:** Tidak ada data uji yang ditulis karena uji dinamis terhadap server/DB lokal tidak dijalankan (`SKIPPED`).
- **Kerahasiaan:** Tidak ada nilai password, `encryption.key`, token CSRF, session ID, maupun kredensial asli dari `.env` yang dicetak dalam laporan ini.
