# Laporan Perbaikan Audit Keamanan Aplikasi

**Target:** Aplikasi Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7 API, MySQL/XAMPP)  
**Tanggal:** 2026-12-24  
**Acuan:** [SECURITY-AUDIT-REPORT.md](SECURITY-AUDIT-REPORT.md) (tidak diubah)

---

## 1. Hasil Tahap 0 — Cek Regresi Git & Konfirmasi Celah Audit

- **Regresi migrasi React 19 + Vite 6:** Tidak ditemukan penimpaan commit pengamanan lama. Branch `dev` (`3ffbec7`) sebelumnya belum memiliki kondisional `ENVIRONMENT` pada `DBDebug`, `forceGlobalSecureRequests`, maupun `Cookie::$secure`, dan belum memiliki tabel security audit log. Perubahan uncommitted yang sudah ada justru menambahkan hardening (`App::$CSPEnabled = true`, `Security::$tokenRandomize = true`, `Database::$default['strictOn'] = true`, `ContentSecurityPolicy`, `session_version`, `ItemAuditLogModel`, serta sanitasi CSV).
- **Status `app/Config/Cors.php`:** Tersedia dengan konfigurasi default ketat (`allowedOrigins = []`, `allowedOriginsPatterns = []`, `supportsCredentials = false`, `allowedHeaders = []`, `allowedMethods = []`), dan filter `cors` tidak dipasang secara global di `app/Config/Filters.php` (same-origin).
- **Pengecualian filter CSRF (`app/Config/Filters.php`):** Tidak ada route yang dikecualikan (`csrf` aktif global tanpa `except`). Filter `csrf` hanya dilepas otomatis saat `ENVIRONMENT === 'testing'` untuk PHPUnit.
- **Fitur upload/download selain CSV export:** Tidak ditemukan fitur upload file (`getFile`/`getFiles`/`move`/`store`) maupun download file selain `GET /items/export` dan `GET /transactions/export`.

---

## 2. Ringkasan Perubahan per ID

| ID | Status | Ringkasan Perubahan |
|---|---|---|
| **SEC-01** | `FIXED` | Mengubah `DBDebug` menjadi `ENVIRONMENT !== 'production'` di [app/Config/Database.php](../app/Config/Database.php#L36). |
| **SEC-02** | `FIXED` | Membuat migrasi baru [2026-12-23-000001_CreateSecurityAuditLogsTable.php](../app/Database/Migrations/2026-12-23-000001_CreateSecurityAuditLogsTable.php) (append-only, tanpa `ON DELETE CASCADE`) dan [2026-12-23-000002_DetachItemAuditLogsCascade.php](../app/Database/Migrations/2026-12-23-000002_DetachItemAuditLogsCascade.php) (`item_id` nullable + `ON DELETE SET NULL` + snapshot `item_code`/`item_name`, mendukung MySQLi dan SQLite3). Menambah [app/Models/SecurityAuditLogModel.php](../app/Models/SecurityAuditLogModel.php) (filter rekursif key sensitif), memperbarui [app/Models/ItemAuditLogModel.php](../app/Models/ItemAuditLogModel.php), menambah `auditSecurity()` di [app/Controllers/ApiController.php](../app/Controllers/ApiController.php), serta memasang pencatatan di `Auth.php` (login sukses/gagal/throttled, register, logout, update profil, ganti password), `Users.php` (create, ubah role, reset password, delete), `MasterDataController.php` (create/update/delete kategori & supplier), dan `Items.php` (create/update/delete; snapshot audit ditulis sebelum delete dan log `'delete'` dicatat setelah delete berhasil). |
| **SEC-03** | `FIXED` | Memisahkan password akun demo `staff@majujaya.test` di [app/Database/Seeds/UserSeeder.php](../app/Database/Seeds/UserSeeder.php) ke `seed.staffPassword` (dilewati dengan pesan console bila kosong di non-produksi; tidak dibuat di produksi). Menambah rule closure `notCommonPasswordRule()` di [app/Models/UserModel.php](../app/Models/UserModel.php) (signature CI4 `($value, array $data = [], ?string &$error = null)`) untuk menolak daftar password umum dan karakter tunggal berulang pada register, admin create user, ganti password, dan reset password. Fixture test `'rahasia123'` tetap tidak diblokir agar tes lama tidak rusak; kasus `'password123'` ditambahkan di [tests/feature/AuthTest.php](../tests/feature/AuthTest.php). |
| **SEC-04** | `FIXED` | Menjadikan `forceGlobalSecureRequests` ([app/Config/App.php](../app/Config/App.php#L203-L231)), `Cookie::$secure` ([app/Config/Cookie.php](../app/Config/Cookie.php#L108-L116)), dan `upgradeInsecureRequests` ([app/Config/ContentSecurityPolicy.php](../app/Config/ContentSecurityPolicy.php#L216-L229)) otomatis `true` saat `ENVIRONMENT === 'production'`, dengan dukungan override `.env` eksplisit untuk `app.forceGlobalSecureRequests` dan `cookie.secure`. Menambah parsing `app.proxyIPs` dari `.env` di `Config\App`. |
| **SEC-05** | `FIXED` | Menambah batas maksimum `MAX_OPTIONS = 200` (`ItemModel::options()`, `MasterDataModel::options()`), `MAX_LOW_STOCK = 200` (`ItemModel::lowStock()`), `MAX_EXPORT_ROWS = 5000` (`ItemModel::exportAll()`, `StockTransactionModel::exportAll()`), validasi rentang maksimal `366` hari untuk ekspor transaksi bila kedua tanggal diisi, respons `422` bila data melebihi batas, dan throttling ringan `15/menit` per user+IP (`checkExportThrottle()`) pada `Items::export()` dan `Transactions::export()`. |
| **SEC-06** | `FIXED` | Mengubah default `auth.allowRegistration` menjadi `false` (fail-closed) di [app/Controllers/Auth.php](../app/Controllers/Auth.php#L244-L249) dan [app/Views/react/shell.php](../app/Views/react/shell.php#L24). |
| **SEC-07** | `FIXED` | Diterapkan kebijakan *least privilege*: `POST /transactions/opname`, `GET /items/export`, dan `GET /transactions/export` dipindahkan ke grup filter `['auth', 'role:admin']` di [app/Config/Routes.php](../app/Config/Routes.php) dengan `guard('admin')` di [app/Controllers/Items.php](../app/Controllers/Items.php) dan [app/Controllers/Transactions.php](../app/Controllers/Transactions.php). `POST /transactions` reguler tetap di grup `auth` untuk `staff`. Field `purchase_price`, `total_inventory_value`, `total_potential_revenue`, serta entri audit perubahan harga beli dihapus di server-side untuk non-admin ([app/Models/ItemModel.php](../app/Models/ItemModel.php), [app/Models/ItemAuditLogModel.php](../app/Models/ItemAuditLogModel.php), [app/Views/dashboard/index.php](../app/Views/dashboard/index.php), dan `Items::index/show/history/summary`). UI React (`ItemsPage.tsx`, `TransactionsPage.tsx`, `ReportsPage.tsx`, `DashboardPage.tsx`, `App.tsx`, `lib/api.ts`) disesuaikan agar tidak menampilkan tombol opname/export maupun kolom harga beli/valuasi bagi `staff`, serta menangani error JSON `403`/`422`/`429` saat export CSV via `downloadCsv()`. |
| **SEC-08** | `FIXED` | Mengisi `$sensitiveDataInTrace` di [app/Config/Exceptions.php](../app/Config/Exceptions.php#L59-L76) dan mengubah `$regenerateDestroy = true` di [app/Config/Session.php](../app/Config/Session.php#L93). |
| **SEC-09** | `PARTIAL` | Memindahkan seluruh inline `style` statis dari `ReportsPage.tsx`, `ItemsPage.tsx`, `TransactionsPage.tsx`, dan `DashboardPage.tsx` ke class Bootstrap `w-auto` dan utility class baru di [resources/ts/styles/app.css](../resources/ts/styles/app.css#L1052-L1066). File font lokal (`.woff2`/`.ttf`) `Archivo` dan `Public Sans` belum tersedia di repo dan akses internet diblokir, sehingga Google Fonts tetap dipertahankan sementara. `styleSrcAttr = 'unsafe-inline'` juga tetap dipertahankan karena masih ada inline style dinamis (`width`/`height`/`--p` di `DashboardPage.tsx` dan `TableState.tsx`, serta animasi toast/modal runtime). |
| **SEC-10** | `FIXED` | Menghapus bypass `has('session_version')` di [app/Filters/AuthFilter.php](../app/Filters/AuthFilter.php#L36-L40), menambah cek `session_version` di `$hasValidSession()` ([app/Config/Routes.php](../app/Config/Routes.php#L17-L29)), menyamakan validasi `notes` non-string (`422`) pada `opname()` serta menambah batas rentang `transaction_date` (`2000-01-01` s.d. besok) di [app/Libraries/StockService.php](../app/Libraries/StockService.php), memperkuat regex netralisasi formula CSV menjadi `/^[\s]*[=+\-@\t\r\n]/` di [app/Controllers/ApiController.php](../app/Controllers/ApiController.php#L126), mendokumentasikan `DUMMY_HASH` cost `10` (PHP 8.2/8.3; sesuaikan ke cost `12` bila naik ke PHP 8.4+) di [app/Controllers/Auth.php](../app/Controllers/Auth.php#L23-L29), dan menambah dukungan `app.proxyIPs` di `Config\App`. |
| **Bug `ReportsPage.tsx`** | `FIXED` | Memperbaiki `<tfoot>` pada tab `low_stock` dan `movements` di [resources/ts/pages/ReportsPage.tsx](../resources/ts/pages/ReportsPage.tsx#L615-L643) & [L690-L718](../resources/ts/pages/ReportsPage.tsx#L690-L718) agar memakai `lowLoading`/`lowRows` dan `movLoading`/`movRows` dengan ringkasan kolom yang sesuai tab masing-masing. |
| **SEC-11** | `FIXED` | Menyelaraskan `minLength={3}` (nama) dan menambah `maxLength={72}` (password) di [resources/ts/pages/UsersPage.tsx](../resources/ts/pages/UsersPage.tsx) dan [resources/ts/pages/ProfilePage.tsx](../resources/ts/pages/ProfilePage.tsx). Memperluas [tests/feature/FiltersTest.php](../tests/feature/FiltersTest.php) untuk 9 rute baru + test penolakan sesi tanpa `session_version`. Menyelaraskan `session_version => 1` di `GudangFeatureTestCase.php` (termasuk fallback akun staff in-memory bila `seed.staffPassword` kosong), `UsersTest.php`, `FiltersTest.php`, serta `$_SERVER['auth.allowRegistration']` di `AuthTest.php` dan `ProductionModeTest.php`. `vite.config.ts` terkonfirmasi memakai `cors: true` hanya di blok `server:`. |

---

## 3. Hasil Verifikasi & Pemeriksaan Titik Rawan (Tahap 3)

### Build & Pengujian
- **`npm run build` (`tsc --noEmit && vite build`):** **PASS** (exit code `0`, 1592 modules transformed, build `3.93s`, tidak ada `.map` di `public/build/`, dan tidak ada tautan `<a href>` mentah untuk export CSV).
- **PHP syntax:** **PASS** — 122 file PHP di `app/` dan `tests/` lolos `php -l` dengan PHP XAMPP 8.2.12.
- **PHPUnit:** **PASS** — 152 tes, 681 assertion, menggunakan `C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage`. Ekstensi SQLite diaktifkan hanya untuk proses tes; coverage dilewati karena tidak ada driver coverage.
- **Migrasi MySQL:** **PASS** — kedua migrasi `2026-12-23` berhasil diterapkan dan tercatat pada batch 4 tanggal 2026-12-24.
- **Composer:** CodeIgniter diperbarui dari 4.7.6 ke 4.7.7; `composer audit` setelah pembaruan: **tidak ada advisori**.
- **npm audit:** **PASS** — 0 vulnerabilities.
- **Browser:** halaman login diperiksa pada 1440×900 dan 375×812; tanpa error Console, resource CSS/JS lokal HTTP 200. Pengguna melaporkan login gagal; pemeriksaan database read-only menemukan akun admin dan staff, tetapi password seed tidak cocok dengan hash akun yang ada. Verifikasi sesi admin/staff, request CSRF, dan request paralel **BLOCKED** sampai kredensial valid tersedia.
- **Perbaikan saat verifikasi:** migrasi SQLite menghapus indeks lama setelah rename tabel untuk mencegah bentrok nama indeks; `AuthTest` memakai password fixture staff yang berbeda dari admin.
- **Self-host Google Fonts (`SEC-09` lanjutan):** **SKIPPED** — file font lokal tidak ada di repo dan akses jaringan luar diblokir.

### Hasil Pengecekan Titik Rawan Perbaikan Sebelumnya
1. **`2026-12-23-000002_DetachItemAuditLogsCascade.php`:** **AMAN** — pada MySQLi/MariaDB, nama foreign key lama dicari dinamis dari `information_schema.KEY_COLUMN_USAGE` pada `up()` maupun `down()`, lalu kolom `item_id` dibuat nullable dengan `ON DELETE SET NULL` serta snapshot `item_code`/`item_name`. Pada SQLite3 (testing), tabel dibangun ulang aman dengan `PRAGMA foreign_keys = OFF/ON`.
2. **`app/Config/App.php` (`app.proxyIPs`):** **AMAN** — hanya mem-parse saat `is_string($rawProxies) && trim($rawProxies) !== ''`, aman tanpa warning ketika kosong, dan menghasilkan array asosiatif `['IP_ATAU_CIDR' => 'Header']` sesuai format CodeIgniter 4.
3. **`app/Controllers/ApiController.php` (sanitasi CSV):** **DIPERBAIKI** — pengecualian `! is_numeric($text)` diperketat menjadi `preg_match('/^-?\d+(?:\.\d+)?$/', $text) !== 1` agar angka negatif murni (seperti `-5` atau `-12.5`) tetap numerik, sementara string formula (`=`, `+`, `@`, `\t`, `\r`, `\n`), spasi di depan `-5`, atau teks `-cmd|...` tetap dinetralkan dengan `'`.
4. **Penanganan error Export CSV di React:** **DIPERBAIKI** — ditambahkan helper `downloadCsv()` di [resources/ts/lib/api.ts](../resources/ts/lib/api.ts) untuk `ItemsPage.tsx`, `TransactionsPage.tsx`, dan `ReportsPage.tsx`. Jika backend membalas `403`/`422`/`429` JSON (atau `Content-Type` bukan `text/csv`), UI menampilkan pesan error melalui toast alih-alih mengunduh file `.csv` berisi JSON.
5. **`UserModel::notCommonPasswordRule()`:** **DIPERBAIKI** — signature closure disesuaikan dengan kontrak `vendor/codeigniter4/framework/system/Validation/Validation.php:58,300` (`static function (mixed $value, ?array $data = null, ?string &$error = null, ?string $field = null): bool`), menghindari potensi `TypeError` bila `$data` bernilai `null`. Dipakai seragam pada `registerRules()`, `adminCreateRules()`, `passwordChangeRules()`, dan `adminResetPasswordRules()`. Fixture `'rahasia123'` tetap kompatibel.

### Skill yang Dibaca & Digunakan
- **Digunakan (dari plugin `superpowers` runtime Antigravity):** `verification-before-completion` (hasil verifikasi diperbarui dari eksekusi aktual), `systematic-debugging` (telusur alur data API -> Model -> DB -> React sebelum perbaikan), `test-driven-development` (pembaruan assertion dan eksekusi PHPUnit lokal), dan `requesting-code-review` (referensi checklist peninjauan).
- **Dilewati (`.agents/skills/`):** Seluruh skill di `.agents/skills/` berfokus pada Google Cloud, Agent Platform, BigQuery, GKE, Spanner, SecOps, Google Ads/Analytics, Android, dan tooling Cloud lainnya—tidak relevan untuk aplikasi web lokal CodeIgniter 4 + React 19.

---

## 4. Status Tindakan Lokal (`.env` & Migrasi)

### Migrasi
Kedua migrasi berikut telah berhasil dijalankan pada database MySQL lokal dan tercatat pada batch 4:
1. `app/Database/Migrations/2026-12-23-000001_CreateSecurityAuditLogsTable.php`
2. `app/Database/Migrations/2026-12-23-000002_DetachItemAuditLogsCascade.php`

### `.env`
- `seed.adminPassword` dan `seed.staffPassword` lokal telah dibuat kuat dan berbeda. Nilainya sengaja tidak dicantumkan; `.env` diabaikan Git. Pemeriksaan read-only memastikan kedua nilai seed tidak cocok dengan hash akun lokal yang sudah ada.
- `UserSeeder` dijalankan untuk database lokal non-produksi. Karena seeder idempoten dan tidak mereset akun yang telah ada, perubahan `seed.adminPassword` tidak otomatis mengganti password admin database yang sudah ada.
- `auth.allowRegistration` tidak diaktifkan; default tetap `false`.
- **`app.forceGlobalSecureRequests`** & **`cookie.secure`** — otomatis `true` saat `CI_ENVIRONMENT = production` (tidak perlu diset di lokal). Bila suatu saat menguji mode `production` lewat HTTP localhost tanpa TLS, override sementara ke `false` di `.env` uji lalu kembalikan saat deploy HTTPS.
- **`app.proxyIPs`** — biarkan kosong di lokal; saat deploy di balik Nginx/Cloudflare/load balancer isi dengan format `IP_ATAU_CIDR=Header`, misalnya `127.0.0.1=X-Forwarded-For`.
- **Checklist produksi lain:** `CI_ENVIRONMENT = production`, `app.baseURL = https://...`, serta ganti akun DB `root` tanpa password menjadi user MySQL khusus dengan hak akses minimum dan password kuat.
- **Catatan PHP 8.4+:** jika server produksi memakai PHP 8.4 atau lebih baru, perbarui konstanta `Auth::DUMMY_HASH` agar cost bcrypt selaras dengan default runtime.
- **Catatan browser test `SEC-08`:** setelah `$regenerateDestroy = true`, uji request paralel dashboard/halaman di browser lokal untuk memastikan tidak ada gangguan sesi.

---

## 5. Status Keputusan Kebijakan (`SEC-07`)

Seluruh keputusan *least privilege* telah diterapkan dan ditandai `FIXED`:
1. **`POST /transactions/opname`:** dibatasi ke `role:admin` (route + `guard('admin')` + disembunyikan di UI `staff`).
2. **`GET /items/export` & `GET /transactions/export`:** dibatasi ke `role:admin` (route + `guard('admin')` + disembunyikan di UI `staff`).
3. **Harga beli (`purchase_price`), valuasi HPP/potensi omzet (`total_inventory_value`, `total_potential_revenue`), & audit log perubahan harga beli:** disembunyikan di server-side (`ItemModel`, `ItemAuditLogModel`, `Items`, `dashboard/index.php`) dan di UI React untuk `staff`.

*(Hak akses `POST /transactions` reguler milik `staff` tetap dipertahankan.)*

---

## 6. Konfirmasi Kebersihan

- `composer.lock` diperbarui agar mengunci CodeIgniter 4.7.7; `composer.json` tetap membatasi `^4.7`.
- `.env` lokal diperbarui dan diabaikan Git; `docs/SECURITY-AUDIT-REPORT.md` tidak diubah.
- Tidak ada `git add`, `git commit`, `git push`, atau `npm audit fix` yang dijalankan.
- Tidak ada nilai secret asli dari `.env` yang ditampilkan atau disalin ke kode maupun laporan ini.
