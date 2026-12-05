# Laporan Debug: integrasi Backend 1 dengan project tim

Tanggal: 2026-12-03. Cakupan: project rar kelompok + modul Backend 2 (Rizky) + modul Backend 1 (baru).
Metode: jalankan project asli (CodeIgniter 4.7.6, PHP 8.3) dengan SQLite untuk PHPUnit dan server HTTP nyata
untuk uji end to end. MySQL/MariaDB tidak tersedia di lingkungan ini (lihat bagian Batasan).

## Ringkasan

| # | Temuan | Dampak | Status |
|---|---|---|---|
| 1 | Migration memakai `ENGINE` dan `ALTER ... ADD CONSTRAINT` khusus MySQL | Migration gagal di SQLite, tes tidak bisa jalan tanpa MySQL | Diperbaiki (`BaseMigration`) |
| 2 | Grup database `tests` memakai prefix `db_`, raw query tidak ikut berprefix | 16 dari 74 tes Backend 2 gagal di SQLite | Dikonfigurasi (`.env`) |
| 3 | CSRF global menjatuhkan semua tes POST | 100+ tes error `SecurityException` | Dinonaktifkan hanya saat `testing` |
| 4 | Penghitung Throttler bocor antar tes | Tes login dan register acak berstatus 429 | Diperbaiki di `setUp` |
| 5 | Tes Backend 2 `testSessionDenganPenggunaTidakAdaDitolak` mengharapkan 422 | Gagal setelah `AuthFilter` dipasang | Tes diperbarui ke 401 |
| 6 | `session()->destroy()` tidak berefek di mode testing | Logout tidak dapat dibuktikan lewat PHPUnit | Dibuktikan lewat uji end to end |
| 7 | Production (`DBDebug=false`): `delete()` mengembalikan `false`, tidak melempar exception | Kode `try/catch` saja melapor "berhasil dihapus" padahal gagal | Diperbaiki di kode Backend 1; **belum** di `Items::delete` |
| 8 | Zona waktu `App.php` bernilai `UTC` | "Hari ini" salah pukul 00:00 sampai 07:00 WIB | Perlu tindakan Rizky |
| 9 | 2 tes Backend 2 gagal di SQLite | Hanya beda format DECIMAL, bukan bug | Dicatat |

## 1. Migration tidak portabel

- **Expected:** `php spark migrate` berjalan di database mana pun yang dipakai tes.
- **Actual:** `SQLite3Exception: near 'InnoDB': syntax error`, lalu `ALTER TABLE ... ADD CONSTRAINT` juga tidak didukung SQLite.
- **Root cause:** migration Hari 2 memakai opsi khusus MySQL tanpa mengecek driver.
- **Fix:** `app/Database/BaseMigration.php` menyediakan `tableOptions()` dan `addCheck()`. Keduanya hanya aktif bila
  driver `MySQLi`. Pada MySQL/MariaDB hasilnya sama dengan sebelumnya (InnoDB + 4 CHECK).
- **Prevention:** migration baru wajib `extends BaseMigration`.

## 2. Prefix tabel pada grup `tests`

- **Actual:** `Call to a member function getRowArray() on false` di `StockService.php:73`.
- **Root cause:** `Config\Database::$tests['DBPrefix'] = 'db_'`. Query Builder menambah prefix otomatis, tetapi
  `$db->query('SELECT ... FROM items')` tidak, sehingga tabel `items` tidak ditemukan (yang ada `db_items`).
  Kode Rizky benar untuk production yang tanpa prefix.
- **Fix:** tambahkan `database.tests.DBPrefix =` pada `.env`. Setelah itu 72 dari 74 tes lulus.
- **Prevention:** raw query sebaiknya memakai `$db->prefixTable('items')`. Pola ini dipakai di `MasterDataModel`.

## 3. CSRF dan tes fitur

- **Actual:** `SecurityException: The action you requested is not allowed` pada setiap POST di PHPUnit.
- **Root cause:** filter CSRF di CI4 tidak dilewati saat tes. Tes Backend 2 memang mengirim POST tanpa token.
- **Fix:** `Config\Filters::__construct()` membuang `csrf` hanya bila `ENVIRONMENT === 'testing'`.
  CSRF diuji lewat `tests/e2e/smoke.sh` (token hilang atau salah dibalas 403).
- **Risiko:** konfigurasi ini tidak boleh ikut aktif di production. Filter hanya dibuang untuk `testing`.

## 4. Penghitung Throttler bocor antar tes

- **Actual:** tes register ke-11 dalam satu proses mendapat 429.
- **Root cause:** Throttler adalah shared service dengan cache di memori selama proses PHPUnit. `cache()->clean()` saja
  tidak cukup karena instance Throttler tetap dipakai ulang.
- **Fix:** `AuthTest::setUp()` memanggil `Services::resetSingle('throttler')` lalu `cache()->clean()`.

## 5. Perubahan perilaku akibat AuthFilter

- **Sebelum:** session milik `user_id` yang tidak ada diteruskan ke `StockService`, dibalas 422.
- **Sekarang:** `AuthFilter` menolaknya lebih awal dengan 401. Ini lebih tepat secara semantik (sesi tidak valid).
  Pengecekan di `StockService` tetap ada sebagai lapisan kedua.
- **Fix:** tes dibuat sesuai (`TransactionsTest.php`, satu assert).

## 6. Logout di mode testing

- `Session::destroy()` di CI4 langsung kembali bila `ENVIRONMENT === 'testing'`, jadi `$_SESSION` tidak terhapus.
- Dibuktikan lewat server nyata: setelah `POST logout`, `GET me` dan `GET users` dibalas 401.

## 7. Kegagalan database saat `DBDebug=false`

- **Reproduction:** `$db->setDBDebug(false)` (default production), lalu `CategoryModel::delete(1)` pada kategori yang dipakai barang.
- **Actual:** mengembalikan `false`, tanpa exception. Terbukti pada `ProductionModeTest`.
- **Root cause:** `DBDebug` bernilai `false` saat `ENVIRONMENT=production`. Kode yang hanya membungkus `try/catch`
  tidak pernah masuk blok `catch` dan lanjut membalas sukses.
- **Fix (Backend 1):** `MasterDataController::delete` dan `Users::delete` memeriksa `=== false`; `Auth::register`
  mengisi error email bila insert ditolak UNIQUE KEY.
- **Tindakan untuk Rizky:** `Items::delete` memakai pola `try/catch` yang sama. Jalur ini hanya tercapai pada
  balapan (dua Admin menghapus bersamaan), karena `hasTransactions()` sudah menolak lebih dulu. Perbaikan satu baris:

  ```php
  try { $deleted = $this->items->delete($id); } catch (DatabaseException) { $deleted = false; }
  if ($deleted === false) { return $this->failure('Barang tidak dapat dihapus karena masih dipakai data lain.', 409); }
  ```
- **Catatan jujur tentang tes:** pada tes controller, pengecekan `isUsed()` menolak lebih dulu sehingga jalur
  `=== false` hanya terbukti di level model. Jalur controller adalah kode defensif untuk kondisi balapan.

## 8. Zona waktu

- **Bukti:** `app/Config/App.php` pada file rar: `public string $appTimezone = 'UTC';`.
  `ItemModel::summary()` memakai `Time::now()->toDateString()` untuk `transactions_today`, dan
  `StockService` memakai `Time::now()` untuk tanggal bawaan.
- **Dampak:** antara pukul 00:00 dan 07:00 WIB, tanggal "hari ini" masih tanggal kemarin.
  Kartu "Transaksi Hari Ini" menghitung hari yang salah.
- **Catatan:** laporan Rizky menyebut ia sudah mengubah `App.php`, tetapi file itu tidak ada di zip yang dikirim.
- **Fix:** `public string $appTimezone = 'Asia/Jakarta';` pada `app/Config/App.php`. Saya tidak menimpa file itu
  agar perubahan anggota lain tidak hilang. Pastikan nilainya sama di semua laptop.

## 9. Dua tes yang gagal hanya di SQLite

`ItemsTest::testAdminTambahBarang` dan `testAdminUbahBarang` membandingkan `'16500.50'` (string) dengan hasil JSON.
SQLite mengembalikan float `16500.5`. MySQL mengembalikan string `'16500.50'`. Bukan bug aplikasi dan diperkirakan lulus
di MySQL sesuai laporan Rizky, tetapi **belum terbukti di sini**.

## Batasan pengujian

- Tidak ada MySQL/MariaDB. `CHECK` constraint, `ENGINE=InnoDB`, dan collation `utf8mb4_general_ci` tidak teruji.
  Pada MySQL asli, jalankan `php spark migrate` lalu `php vendor/bin/phpunit tests/feature` (butuh database
  `gudang_majujaya_test` sesuai `.env` Rizky) dan `tests/e2e/smoke.sh`.
- Kode tidak dijalankan di Windows/XAMPP. Perilaku `php spark serve` dan cookie sama, tetapi path dan versi PHP anda dapat berbeda.

## Hasil verifikasi

| Pengujian | Hasil |
|---|---|
| PHPUnit `tests/feature` (SQLite) | 176 tes: 174 lulus, 2 gagal (butir 9) |
| Rincian | Backend 2: 74 tes, 72 lulus. Backend 1: 102 tes, semuanya lulus |
| End to end (`tests/e2e/smoke.sh`, server nyata) | 36 dari 36 lulus |
| `php -l` semua file PHP baru | Bersih |
| `php spark routes` | 32 rute, filter sesuai rancangan |

## Pencegahan ke depan

1. Jalankan `php vendor/bin/phpunit tests/feature` sebelum setiap push dan pull request.
2. Rute baru wajib ditambahkan ke daftar pada `FiltersTest` (`LOGIN_ONLY` atau `ADMIN_ONLY`).
3. Tutup CI dengan satu job MySQL agar `CHECK` dan collation ikut teruji.

## Status integrasi workspace (2026-12-05)

- Backend 2 (`Items`, `Transactions`, `ItemModel`, `StockTransactionModel`, dan `StockService`) sudah
  digabungkan; seluruh 10 endpoint Backend 2 terdaftar.
- Dashboard memakai ringkasan dan daftar stok menipis dari database, dan `appTimezone` sudah `Asia/Jakarta`.
- Pada SQLite `:memory:`, seluruh 134 tes fitur lulus (517 assertions). Tes memakai PHP 8.2 dengan ekstensi
  `sqlite3` diaktifkan; pengujian MySQL/MariaDB dan konkurensi nyata tetap belum dilakukan.
