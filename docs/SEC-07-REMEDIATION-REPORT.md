# Laporan Penutupan `SEC-07` & Verifikasi Titik Rawan

**Target:** Aplikasi Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7 API, MySQL/XAMPP)  
**Tanggal:** 2026-12-24  
**Acuan:** [SECURITY-AUDIT-REPORT.md](SECURITY-AUDIT-REPORT.md) (tidak diubah) dan [SECURITY-REMEDIATION-REPORT.md](SECURITY-REMEDIATION-REPORT.md)

**Pembaruan verifikasi 2026-12-24:** Status `SKIPPED` pada laporan sebelumnya telah diganti dengan hasil eksekusi lokal. Framework diperbarui ke 4.7.7 setelah audit menemukan advisori pada 4.7.6.

---

## 1. Skill yang Digunakan vs Dilewati

- **Dibaca & digunakan (dari runtime Antigravity `C:\Users\DAFFA\.gemini\config\plugins\superpowers\skills\`):**
  - `verification-before-completion`: hanya mengklaim status berdasarkan output aktual; status awal `SKIPPED` untuk PHPUnit/`php -l` kini digantikan hasil verifikasi lokal pada Bagian 5.
  - `systematic-debugging`: menelusuri seluruh alur data `purchase_price`, valuasi HPP/omzet, `opname`, dan `export` dari `Routes` → `Controller` → `Model` → `View bootstrap` → `React UI` sebelum melakukan edit.
  - `test-driven-development`: menyusun/memperbarui assertion test untuk setiap perilaku baru (`403` untuk `staff`, field harga/valuasi hilang bagi `staff`, `admin` tetap lengkap); PHPUnit kemudian dijalankan lokal dan lulus setelah fixture password staff diperbaiki.
  - `requesting-code-review`: dibaca sebagai referensi checklist peninjauan sebelum penyelesaian (tanpa men-dispatch subagent terpisah).
- **Dilewati (`.agents/skills/`):** seluruh direktori di `.agents/skills/` telah dipindai (read-only), dan isinya khusus untuk Google Cloud, Agent Platform, BigQuery, GKE, Spanner, SecOps, Google Ads/Analytics, Android, dan tooling Cloud lainnya—tidak relevan untuk aplikasi web lokal CodeIgniter 4 + React 19 sehingga sengaja dilewati.

---

## 2. Penerapan `SEC-07` (*Least Privilege*)

Seluruh penegakan dilakukan di **server-side** terlebih dahulu, lalu UI React diselaraskan agar `staff` tidak memicu error `403`.

- **Stock Opname khusus `admin`:** `POST /transactions/opname` dipindahkan ke grup `['auth', 'role:admin']` di [app/Config/Routes.php](../app/Config/Routes.php) dan dikunci `guard('admin')` di [app/Controllers/Transactions.php](../app/Controllers/Transactions.php). `POST /transactions` reguler (barang masuk/keluar) tetap terbuka di grup `auth` untuk `staff`.
- **Ekspor CSV khusus `admin`:** `GET /items/export` dan `GET /transactions/export` dipindahkan ke grup `['auth', 'role:admin']` dan dikunci `guard('admin')` di [app/Controllers/Items.php](../app/Controllers/Items.php) serta [app/Controllers/Transactions.php](../app/Controllers/Transactions.php).
- **Penyembunyian harga beli, HPP, valuasi, & audit perubahan harga dari `staff`:**
  - [app/Models/ItemModel.php](../app/Models/ItemModel.php): menambah `STAFF_RELATION_FIELDS` (tanpa `purchase_price`) serta opsi `$includePurchasePrice` / `$includeValuation` pada `findWithRelations()`, `listWithRelations()`, dan `summary()`.
  - [app/Models/ItemAuditLogModel.php](../app/Models/ItemAuditLogModel.php): memfilter entri `purchase_price` dan menghapus baris audit yang menjadi kosong saat `$includePurchasePrice = false`.
  - [app/Controllers/ApiController.php](../app/Controllers/ApiController.php): menambah helper `isAdmin()`.
  - [app/Controllers/Items.php](../app/Controllers/Items.php): meneruskan `$this->isAdmin()` ke `listWithRelations()`, `findWithRelations()`, `summary()`, dan `forItem()`.
  - [app/Views/dashboard/index.php](../app/Views/dashboard/index.php): hanya menyertakan `total_inventory_value` dan `total_potential_revenue` di JSON `#app-bootstrap` bila dikembalikan oleh `summary()`.

---

## 3. Daftar File Diubah

### Backend
- [app/Config/Routes.php](../app/Config/Routes.php)
- [app/Controllers/ApiController.php](../app/Controllers/ApiController.php)
- [app/Controllers/Items.php](../app/Controllers/Items.php)
- [app/Controllers/Transactions.php](../app/Controllers/Transactions.php)
- [app/Models/ItemModel.php](../app/Models/ItemModel.php)
- [app/Models/ItemAuditLogModel.php](../app/Models/ItemAuditLogModel.php)
- [app/Models/UserModel.php](../app/Models/UserModel.php)
- [app/Views/dashboard/index.php](../app/Views/dashboard/index.php)

### Frontend
- [resources/ts/types.ts](../resources/ts/types.ts) — `purchase_price?: number | string`
- [resources/ts/lib/api.ts](../resources/ts/lib/api.ts) — helper `downloadCsv()` untuk menangani error JSON `403`/`422`/`429` dengan toast alih-alih mengunduh `.csv` berisi JSON
- [resources/ts/App.tsx](../resources/ts/App.tsx) — meneruskan `isAdmin` ke `TransactionsPage` dan `ReportsPage`; fallback `registrationOpen ?? false`
- [resources/ts/pages/DashboardPage.tsx](../resources/ts/pages/DashboardPage.tsx) — menyembunyikan teks nilai modal HPP & potensi jual bagi `staff`
- [resources/ts/pages/ItemsPage.tsx](../resources/ts/pages/ItemsPage.tsx) — menyembunyikan tombol Export CSV & kolom `Harga Beli` bagi `staff`, menyaring `purchase_price` pada riwayat audit UI, serta memakai `downloadCsv()`
- [resources/ts/pages/TransactionsPage.tsx](../resources/ts/pages/TransactionsPage.tsx) — menyembunyikan tab/mode **Stock Opname** & tombol Export CSV bagi `staff`, mengabaikan `draft.mode === 'opname'` bagi non-admin, mempertahankan input mutasi biasa, serta memakai `downloadCsv()`
- [resources/ts/pages/ReportsPage.tsx](../resources/ts/pages/ReportsPage.tsx) — menyembunyikan tombol Export CSV, kartu KPI HPP/Potensi Jual (diganti kartu operasional *Stok Menipis* & *Transaksi Hari Ini*), serta kolom `Harga Beli`/`Nilai Stok (HPP)` bagi `staff` tanpa kolom kosong/`NaN`; memakai `downloadCsv()`

### Test & Dokumentasi
- [tests/feature/AuthTest.php](../tests/feature/AuthTest.php) — memakai password fixture staff yang terpisah dari password admin.
- [tests/feature/FiltersTest.php](../tests/feature/FiltersTest.php)
- [tests/feature/ItemsTest.php](../tests/feature/ItemsTest.php)
- [tests/feature/TransactionsTest.php](../tests/feature/TransactionsTest.php)
- [tests/feature/UiPagesTest.php](../tests/feature/UiPagesTest.php)
- [docs/SECURITY-REMEDIATION-REPORT.md](SECURITY-REMEDIATION-REPORT.md) (status `SEC-07` diperbarui ke `FIXED`)
- **Migrasi:** tidak ada migrasi skema tambahan; migrasi `DetachItemAuditLogsCascade` diperbaiki agar indeks SQLite lama dihapus setelah tabel di-rename.

---

## 4. Konfirmasi Titik Rawan (Tahap 3)

| # | Titik Rawan | Status | Ringkasan |
|---|---|---|---|
| 1 | `2026-12-23-000002_DetachItemAuditLogsCascade.php` | `AMAN` | MySQLi/MariaDB membaca nama FK aktual dari `information_schema.KEY_COLUMN_USAGE` pada `up()` dan `down()`; SQLite3 membangun ulang tabel aman dengan `PRAGMA foreign_keys = OFF/ON`. |
| 2 | `app/Config/App.php` (`app.proxyIPs`) | `AMAN` | Tidak memicu warning saat kosong dan menghasilkan array asosiatif `['IP_ATAU_CIDR' => 'Header']` sesuai ekspektasi CodeIgniter 4. |
| 3 | `app/Controllers/ApiController.php` (sanitasi CSV) | `DIPERBAIKI` | Mengganti `! is_numeric($text)` dengan `preg_match('/^-?\d+(?:\.\d+)?$/', $text) !== 1`, sehingga `-5` / `-12.5` tetap angka murni sementara ` -5`, `+1+1`, `-cmd|...`, `=`, `@`, `\t`, `\r`, dan `\n` tetap dinetralkan dengan `'`. |
| 4 | Penanganan error Export CSV di React | `DIPERBAIKI` | `downloadCsv()` memvalidasi `response.ok` dan `Content-Type: text/csv`, lalu melempar `ApiError` agar `403`/`422`/`429` JSON tampil sebagai toast error dan tidak terunduh sebagai `.csv`. |
| 5 | `UserModel::notCommonPasswordRule()` | `DIPERBAIKI` | Diverifikasi langsung dari `vendor/codeigniter4/framework/system/Validation/Validation.php:58,300`; signature disesuaikan menjadi `static function (mixed $value, ?array $data = null, ?string &$error = null, ?string $field = null): bool` (fixture `'rahasia123'` tetap kompatibel). |

---

## 5. Hasil Verifikasi Aktual

- **`npm run build` (`tsc --noEmit && vite build`):** **PASS** (exit code `0`, `1592 modules transformed`, selesai dalam `3.93s`, `0` file `.map` di `public/build/`, dan `0` tautan `<a href>` mentah tersisa untuk export CSV).
- **PHP syntax:** **PASS** — 122 file di `app/` dan `tests/` lolos `php -l` dengan PHP XAMPP 8.2.12.
- **PHPUnit:** **PASS** — 152 tes, 681 assertion. Perintah yang berhasil: `C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage`. Ekstensi SQLite diaktifkan hanya untuk proses tes; coverage dilewati karena driver coverage tidak tersedia.
- **Migrasi MySQL:** **PASS** — kedua migrasi 2026-12-23 berhasil diterapkan pada batch 4 tanggal 2026-12-24; `spark migrate:status` mengonfirmasi statusnya.
- **Composer:** CodeIgniter diperbarui dari 4.7.6 ke **4.7.7**; `composer audit` kemudian melaporkan tidak ada advisori keamanan.
- **npm:** `npm audit` melaporkan **0 vulnerabilities**.
- **Browser:** halaman login ditampilkan pada 1440×900 dan 375×812 tanpa error Console; CSS dan JavaScript lokal mengembalikan HTTP 200. Pengguna melaporkan login gagal. Pemeriksaan database read-only menemukan akun ber-role admin dan staff, tetapi password seed di `.env` tidak cocok dengan hash kedua akun. Sesi browser admin/staff dan pengujian request paralel berstatus **BLOCKED**.
- **Otorisasi endpoint:** PHPUnit menguji penolakan `403` bagi staff pada `POST /transactions/opname`, `GET /items/export`, dan `GET /transactions/export`. Ini bukan pengganti pemeriksaan browser dengan sesi aktif.
- **Akun lokal:** password seed admin dan staff dibuat kuat serta berbeda di `.env` yang diabaikan Git; `UserSeeder` dijalankan. Seeder tidak mengubah password akun yang sudah ada. Pemeriksaan hash hanya read-only; tidak ada upaya login HTTP atau reset akun dari QA ini.

---

## 6. Perintah Verifikasi

```powershell
C:\xampp\php\php.exe spark migrate
C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage
C:\xampp\php\php.exe C:\Users\DAFFA\.config\herd-lite\bin\composer.phar audit
npm audit
```

`auth.allowRegistration` dibiarkan pada default fail-closed (`false`). Nilai password tidak dicantumkan dalam laporan.

## 8. Blocker Login Admin/Staff

- Database memiliki baris akun untuk kedua role, tetapi password seed lokal tidak cocok dengan hash yang tersimpan. Karena `UserSeeder` melewati akun yang email-nya sudah ada, mengubah seed password tidak mengganti password akun lama.
- Password plaintext lama tidak dapat dipulihkan dari hash database. Login browser, request CSRF staff, export/admin, dan burst request terautentikasi tetap **BLOCKED** sampai pemilik akun menyediakan kredensial valid secara langsung di browser atau melakukan pemulihan akun melalui prosedur yang berwenang.
- QA tidak mencoba login lewat HTTP, tidak mereset akun, dan tidak menampilkan email, password, hash, token, atau session ID.

---

## 7. Konfirmasi Kebersihan

- `composer.lock` diperbarui untuk CodeIgniter 4.7.7; batas versi pada `composer.json` tetap `^4.7`.
- `.env` lokal diperbarui dan tetap diabaikan Git; `docs/SECURITY-AUDIT-REPORT.md` tidak diubah.
- Snapshot Git read-only: `composer.lock` berstatus modified; kedua migrasi `2026-12-23` berstatus untracked; `.env` tidak muncul karena di-ignore. `git diff --stat` menunjukkan 58 file terlacak berubah, 2002 insertions, dan 3496 deletions, termasuk perubahan workspace yang sudah ada sebelumnya.
- Tidak ada `git add`, `git commit`, `git push`, atau `npm audit fix`.
- Tidak ada nilai secret/password asli dari `.env` yang ditampilkan.
