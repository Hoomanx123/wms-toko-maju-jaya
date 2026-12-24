# Laporan Implementasi: Tanggal Kadaluarsa Opsional Barang (`items.expired_at`)

**Proyek:** Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7, MySQL/XAMPP)  
**Branch:** `exp/react-vite-security`  
**Skema:** Opsi A — `items.expired_at DATE NULL`

---

## 1. Skema Migrasi Database

File migrasi baru: `app/Database/Migrations/2026-12-24-000002_AddExpiredAtToItems.php`

- **`up()`**:
  - Menambahkan kolom opsional `expired_at DATE NULL DEFAULT NULL` pada tabel `items` (`AFTER selling_price` pada MySQLi).
  - Menambahkan index `idx_items_expired_at` untuk mempercepat filter dan ringkasan peringatan kadaluarsa (aman di MySQLi dan SQLite3).
- **`down()`**: Menghapus index `idx_items_expired_at` dan kolom `expired_at` bila ada.

---

## 2. Aturan Klasifikasi Status & Timezone

Dikelola satu sumber kebenaran di `app/Libraries/ExpiryHelper.php` menggunakan timezone **`Asia/Jakarta` (WIB)** dengan titik acuan `00:00:00` hari ini:

| Status (`expiry_status`) | Kondisi | `days_until_expiry` | Label UI / CSV |
|---|---|---|---|
| `none` | `expired_at` kosong/`null` | `null` | `-` / `Tidak ada` |
| `expired` | `expired_at <= hari ini` | `<= 0` (`0` = jatuh tempo hari ini, negatif = lewat) | `Hari ini` atau `Kadaluarsa` |
| `expiring_soon` | `1` s.d. `30` hari dari hari ini | `1..30` | `<n> hari lagi` / `Segera kadaluarsa` |
| `safe` | `> 30` hari dari hari ini | `> 30` | `Aman` |

### Validasi Input

- `expired_at` boleh kosong (`""`) atau `null` (dinormalisasi menjadi `null`).
- Bila diisi, wajib memenuhi regex `/^\d{4}-\d{2}-\d{2}$/` **dan** `checkdate()` — tanggal kalender tidak valid seperti `2026-02-31` atau format `31-12-2026` ditolak dengan HTTP **`422`**.
- Pada `POST /items/{id}/update`, bila field `expired_at` tidak dikirim, nilai lama dipertahankan; bila dikirim `""`, nilai dikosongkan ke `null`.

---

## 3. Payload API, Filter & Ekspor CSV

### Field tambahan pada objek barang (`GET /items`, `GET /items/{id}`, `GET /items/{id}/history`, `GET /items/low-stock`, `GET /items/expiring`)

```json
{
  "expired_at": "2027-01-03",
  "expiry_status": "expiring_soon",
  "days_until_expiry": 10
}
```

### Filter query `expiry_status` (`GET /items` & `GET /items/export`)

- `expired` — `expired_at <= hari ini`
- `expiring_soon` — `hari ini < expired_at <= hari ini + 30 hari`
- `attention` — `expired_at <= hari ini + 30 hari`
- `safe` — `expired_at > hari ini + 30 hari`
- `none` — `expired_at IS NULL`

### Ringkasan & Endpoint Peringatan Dashboard

- `GET /items/summary` dan bootstrap `app/Views/dashboard/index.php` kini menyertakan:
  - `expired_count` (`int`)
  - `expiring_soon_count` (`int`)
- `GET /items/expiring` (grup filter `auth`, tanpa kolom `purchase_price` sesuai `SEC-07`): mengembalikan maks. 10 barang berstatus `expired` atau `expiring_soon`, diurutkan dari tanggal terdekat.

### Ekspor CSV (`GET /items/export` — khusus Admin)

Menambahkan 2 kolom di akhir tabel CSV (tetap melewati sanitasi *formula injection* `ApiController::csvResponse()`):
- `Kadaluarsa` (`YYYY-MM-DD` atau kosong)
- `Status Kadaluarsa` (`Kadaluarsa` / `Segera kadaluarsa` / `Aman` / `Tidak ada`)

### Audit Log Barang

Perubahan `expired_at` dicatat pada `item_audit_logs` saat create (jika diisi) maupun update, dan diberi label **`Kadaluarsa`** di modal Kartu Stok.

---

## 4. Perubahan Antarmuka (React + CSS)

- **Data Barang (`ItemsPage.tsx`)**:
  - Input opsional `<input type="date">` pada form tambah/edit barang beserta tombol **Kosongkan** dan teks keterangan untuk barang non-kadaluarsa.
  - Dropdown filter **status kadaluarsa** pada toolbar.
  - Kolom **`KADALUARSA`** (`text-nowrap`) di dalam `.table-responsive` berisi tanggal format Indonesia (`24 Des 2026`) dan pill status 1 baris (`pill-low`, `pill-expiring`, `pill-in`).
- **Dashboard (`DashboardPage.tsx`)**:
  - Panel **`Peringatan kadaluarsa`** dengan badge jumlah `Kadaluarsa` & `Segera`, daftar hingga 5 barang terdekat (atau pesan aman bila tidak ada), serta tautan ke halaman Data Barang.
  - Mengikuti skala spacing `--space-*` dan token warna Light & Dark Mode.
- **Laporan (`ReportsPage.tsx`)**:
  - Kolom **`KADALUARSA`** ditambahkan pada tabel tab Laporan Stok / Stok & Valuasi (jumlah kolom `SkeletonRows`, `EmptyTableRow`, dan `<tfoot>` disinkronkan: `8` Admin / `6` Staff).
  - Tombol Ekspor CSV otomatis menyertakan kolom kadaluarsa dari backend.
- **Helper frontend**: `resources/ts/lib/expiry.ts` untuk label dan kelas pill status yang konsisten lintas halaman.

---

## 5. Daftar File Baru & Diubah

- **Baru:**
  - `app/Database/Migrations/2026-12-24-000002_AddExpiredAtToItems.php`
  - `app/Libraries/ExpiryHelper.php`
  - `resources/ts/lib/expiry.ts`
  - `tests/feature/ExpiryTest.php`
  - `docs/EXPIRATION-DATE-REPORT.md`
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
  - `tests/feature/FiltersTest.php`

---

## 6. Panduan Debug & Troubleshooting

- **Status kadaluarsa meleset 1 hari:**
  - Pastikan timezone PHP/MySQL sesuai `Asia/Jakarta` (`ExpiryHelper::TIMEZONE` dan `Config\App::$appTimezone`).
  - Tanggal dihitung berbasis tanggal kalender (`00:00:00`), bukan selisih jam.
- **Input tanggal ditolak `422` saat update:**
  - Pastikan nilai dikirim dalam format `YYYY-MM-DD` atau string kosong `""` (bukan `DD/MM/YYYY`).
- **Kolom `expired_at` belum ada / error SQL unknown column:**
  - Jalankan migrasi: `C:\xampp\php\php.exe spark migrate`.
- **Overflow horizontal di mobile `360×800`:**
  - Pastikan tabel berada di dalam `.table-responsive` sehingga scroll horizontal hanya terjadi di area tabel, bukan halaman utama.

---

## 7. Checklist & Status Pengujian

| Item Uji | Status |
|---|---|
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** (1595 modules, 3.91s, `0` file `.map`) |
| `php -l` file PHP baru/diubah | **SKIPPED** (`C:\xampp\php\php.exe` diblokir sandbox) |
| PHPUnit (`ExpiryTest`, `ItemsTest`, `FiltersTest`) | **SKIPPED** (`C:\xampp\php\php.exe` diblokir sandbox) |
| Batas status `none`, `expired` (-1, 0), `expiring_soon` (+1, +30), `safe` (+31) | Tercakup di `tests/feature/ExpiryTest.php` |
| Tolak `2026-02-31` & format tidak valid (`422`), terima kosong/`null` | Tercakup di `tests/feature/ExpiryTest.php` |
| Filter `expiry_status`, ringkasan Dashboard & non-leak `purchase_price` ke staff | Tercakup di `tests/feature/ExpiryTest.php` |
| Kolom `Kadaluarsa` & `Status Kadaluarsa` pada ekspor CSV | Tercakup di `tests/feature/ExpiryTest.php` |
| Verifikasi visual browser (Light/Dark Mode, `360×800`, `1440×900`) | Jalankan manual setelah `spark migrate` |
