# Paket Backend Developer 1: Sistem Informasi Manajemen Gudang Toko Maju Jaya

Kelompok 1 (3P41), PBW2. Pemilik: Fadhlan Eri Hafizhan. Dibuat 2026-12-03.
Paket ini berisi **tambahan dan perubahan** di atas project rar kelompok + modul Backend 2.
Bukan project utuh (tanpa `vendor/`).

## Status terhadap proposal

| Tugas Backend 1 (Tabel 3.1 dan 3.2) | Hari | Status |
|---|---|---|
| Konfigurasi proyek CI4 dan koneksi database | 1 | Selesai (project di file rar). Tiap anggota mengisi `.env` sendiri |
| Migrations 5 tabel dan seeder Admin + data awal | 2 | Selesai. Diperhalus: `BaseMigration` agar bisa dites di SQLite |
| Login, Register, session | 3 | **Baru, selesai** |
| Filter RBAC (`auth`, `role:admin`) dan penguncian semua rute | 3 | **Baru, selesai** |
| CRUD Kategori dengan validasi server | 3-4 | **Baru, selesai** |
| CRUD Supplier dengan validasi server | 3-4 | **Baru, selesai** |
| Kelola Pengguna dan Role (UC-01b, Tabel 1.1) | 3 | **Baru, selesai** (ada di proposal, belum ada di tabel tugas) |
| Dropdown kategori dan supplier untuk form Barang | 3-4 | **Baru** (`categories/options`, `suppliers/options`) |
| Penyempurnaan autentikasi dan otorisasi (Minggu 11) | 11 | Sebagian: rate limit, CSRF, session regeneration, cek role per request |
| Debugging dan pengujian (Minggu 12) | 12 | Backend 1, Backend 2, dan UI: 142 tes fitur lulus pada SQLite; **MySQL belum teruji** |
| Laporan Backend 1 (seperti Laporan_Backend2) | - | **Belum.** Bahan ada di `docs/` |
| Tampilan Login/Register | - | Sudah tersedia di project |
| UI barang, transaksi, dan halaman Admin | - | Sudah tersedia; halaman UI memakai suffix `/page`, endpoint JSON tetap dipertahankan |

## Isi paket

```
app/Config/        Filters.php, Routes.php, Security.php           (file proyek, DITIMPA)
app/Controllers/   Auth, Categories, Suppliers, Users, MasterDataController
app/Database/      BaseMigration.php + 5 migration (diperbarui)
app/Filters/       ApiFilter, AuthFilter, RoleFilter
app/Models/        UserModel, MasterDataModel, CategoryModel, SupplierModel
tests/feature/     6 file tes baru + TransactionsTest.php (1 assert diubah)
tests/e2e/         smoke.sh (curl, server nyata)
docs/              BACKEND1.md (API), ADR-001, DEBUG-REPORT.md
```

## Cara memasang

1. Backup project anda (atau pastikan semua sudah di-commit ke Git).
2. Gabungkan isi zip ke **root project** (folder yang berisi `spark`).
   Periksa perubahan pada `app/Config/Routes.php`, `Filters.php`, dan `Security.php`
   bila file tersebut sudah dimodifikasi anggota lain.
3. Tidak ada dependensi baru, `composer install` tidak diperlukan.
4. Database:
   - Dibuat dengan `php spark migrate`: jalankan lagi, tidak ada migration baru.
   - Dibuat dengan impor `gudang_majujaya.sql`: **jangan** jalankan `migrate`. Tidak ada perubahan skema.
5. Pastikan `app/Config/App.php` berisi `public string $appTimezone = 'Asia/Jakarta';` (lihat DEBUG-REPORT butir 8).
6. Opsional di `.env`:
   ```
   auth.allowRegistration = true
   ```
7. Cek rute: `php spark routes`. Rute Items/Transactions tersedia bersama rute Backend 1.

## Catatan integrasi dengan project ini

Backend 2 sudah digabungkan: controller `Items` dan `Transactions`, model barang dan riwayat stok, serta
`StockService` untuk transaksi atomik. Rute halaman login/register dan dashboard dipertahankan; dashboard kini
mengambil ringkasan serta stok menipis dari database. Zona waktu aplikasi menggunakan `Asia/Jakarta`.

Tes otomatis memakai grup database SQLite `:memory:` yang terpisah dari database aplikasi. `.env` hanya
menambahkan `database.tests.DBPrefix =` agar query bertabel eksplisit tetap cocok dengan skema tes.

## Cara menguji

```
php vendor/bin/phpunit tests/feature          # database SQLite tes terisolasi
php spark serve                               # terminal lain:
BASE_URL=http://localhost:8080 ADMIN_PASSWORD='nilai seed.adminPassword' bash tests/e2e/smoke.sh
```

`smoke.sh` butuh bash dan curl (Git Bash di Windows). Skrip ini membuat data uji di database development.
Jangan dijalankan ke production.

Pengujian manual dengan Postman: panggil `GET /csrf` dahulu, lalu sertakan header `X-CSRF-TOKEN` pada setiap POST
dan biarkan Postman menyimpan cookie.

## Akun awal (seeder)

`admin@majujaya.test` dan `staff@majujaya.test`, password dari `seed.adminPassword` di `.env`.
Ganti sebelum deployment.

## Catatan lanjutan

- **Tim:** jalankan seluruh tes pada MySQL asli sebelum deployment (Minggu 13).

## Halaman UI

Setelah login, menu membuka halaman HTML berikut:

- `items/page` dan `transactions/page` untuk Staff dan Admin.
- `categories/page`, `suppliers/page`, dan `users/page` khusus Admin.

Suffix `/page` sengaja memisahkan UI dari endpoint JSON seperti `items` dan `transactions`. Form UI mengirim
permintaan ke endpoint API yang sudah ada, termasuk token CSRF.
