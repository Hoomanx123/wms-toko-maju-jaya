# Backend 1: Autentikasi, RBAC, Kategori, Supplier, Pengguna

Pemilik: Fadhlan Eri Hafizhan (Backend Developer 1). Semua endpoint membalas JSON dengan format yang sama
dengan Backend 2:

> Controller dan rute Backend 2 (`Items` dan `Transactions`) sudah digabungkan ke project ini. Endpoint
> Backend 1 di bawah tetap menggunakan kontrak JSON yang sama.

```
sukses : {"status":"success","message":"...","data":...}
gagal  : {"status":"error","message":"...","errors":{"field":"pesan"}}
```

Kode status: 200 OK, 201 dibuat, 400 format body salah, 401 belum login, 403 tidak berhak (atau CSRF gagal),
404 tidak ditemukan, 409 konflik (data masih dipakai), 422 validasi gagal, 429 terlalu banyak percobaan.

## 1. Kontrak dengan modul lain

| Pihak | Kontrak |
|---|---|
| Backend 2 | Session berisi `user_id` (int) dan `role` (`admin` atau `staff`), sesuai `ApiController::SESSION_USER_ID` dan `SESSION_ROLE`. |
| Frontend | (1) Ambil token lewat `GET csrf`, kirim di header `X-CSRF-TOKEN` (AJAX) atau field `csrf_test_name` (form) pada SETIAP POST. (2) Dropdown kategori dan supplier memakai `GET categories/options` dan `GET suppliers/options` (boleh Staff). (3) Nama dan role topbar diambil dari sesi; endpoint `GET me` tetap tersedia bagi integrasi lain. |
| Database | Tabel `users` dan skema Hari 2 tidak berubah. |

Contoh pemanggilan dari JavaScript:

```js
const { data } = await (await fetch('/csrf', { credentials: 'same-origin' })).json();
const res = await fetch('/login', {
  method: 'POST',
  credentials: 'same-origin',
  headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': data.token },
  body: JSON.stringify({ email, password }),
});
```

## 2. Endpoint

Akses: **Publik** (tanpa login), **Login** (Admin dan Staff), **Admin**.

### Autentikasi

| Method | URL | Akses | Body | Hasil |
|---|---|---|---|---|
| GET | `csrf` | Publik | - | `{token, header, field}` |
| POST | `register` | Publik | `name`, `email`, `password`, `password_confirm` (opsional) | 201, role selalu `staff` |
| POST | `login` | Publik | `email`, `password` | 200 + `data.user`; 401 pesan sama untuk email atau password salah; 429 setelah 5 gagal per menit |
| POST | `logout` | Publik | - | 200, session dihapus |
| GET | `me` | Login | - | `data.user` (`id, name, email, role`) |

Aturan Register: nama 3-100 karakter; email valid, maks 100, unik tanpa membedakan huruf besar kecil
(disimpan huruf kecil); password 8-72 karakter (batas 72 karena bcrypt hanya membaca 72 byte pertama).
Field `role` pada body diabaikan sepenuhnya.

### Kategori dan Supplier (identik)

Ganti `{r}` dengan `categories` atau `suppliers`.

| Method | URL | Akses | Keterangan |
|---|---|---|---|
| GET | `{r}?q=&page=` | Admin | Daftar 10 per halaman + `item_count` (jumlah barang yang memakai) |
| GET | `{r}/options` | Login | `[{id, name}]` untuk dropdown |
| GET | `{r}/(id)` | Admin | Detail |
| POST | `{r}` | Admin | Tambah |
| POST | `{r}/(id)/update` | Admin | Ubah |
| POST | `{r}/(id)/delete` | Admin | Hapus. 409 bila masih dipakai barang |

Field kategori: `name` (wajib, maks 100, unik), `description` (opsional, maks 255).
Field supplier: `name` (wajib, maks 100, tidak unik), `phone` (opsional, maks 20, hanya angka, spasi, `+ - ( )`),
`address` (opsional, maks 255). Field opsional yang dikirim kosong disimpan sebagai `NULL`.

### Barang dan Transaksi Stok (Backend 2)

| Method | URL | Akses | Keterangan |
|---|---|---|---|
| GET | `items?q=&category_id=&page=` | Login | Cari kode/nama, filter kategori, 10 per halaman; menyertakan nama kategori dan supplier |
| GET | `items/(id)` | Login | Detail barang dengan nama kategori dan supplier |
| POST | `items` | Admin | Tambah; kode dinormalisasi ke huruf besar, stok awal kosong menjadi 0 |
| POST | `items/(id)/update` | Admin | Ubah data barang; stok tidak dapat diubah lewat endpoint ini |
| POST | `items/(id)/delete` | Admin | Hapus; 409 bila barang sudah memiliki transaksi |
| GET | `items/low-stock` | Login | Barang dengan `stock <= min_stock`, diurutkan dari stok terendah |
| GET | `items/summary` | Login | `total_items`, `total_stock`, `low_stock_count`, dan `today_transactions` |
| GET | `transactions` | Login | Riwayat dengan filter `item_id`, `type`, `date_from`, `date_to`, dan paginasi |
| GET | `transactions/items` | Login | Pilihan barang berisi `id`, `code`, `name`, `unit`, dan `stock` |
| POST | `transactions` | Login | Body `item_id`, `type` (`in`/`out`), `quantity`; tanggal opsional, catatan opsional |

Pencatatan transaksi memperbarui stok dan menambah riwayat dalam satu transaksi database. Stok keluar yang
melebihi jumlah tersedia atau stok masuk yang melampaui batas kolom ditolak tanpa perubahan.

### Pengguna dan Role (khusus Admin)

| Method | URL | Keterangan |
|---|---|---|
| GET | `users?q=&role=&page=` | Daftar tanpa password |
| GET | `users/(id)` | Detail |
| POST | `users/(id)/role` | Body `role` = `admin` atau `staff`. 403 bila mengubah akun sendiri |
| POST | `users/(id)/delete` | 403 bila akun sendiri; 409 bila sudah mencatat transaksi stok |

### Halaman UI

Halaman browser menggunakan suffix `/page` agar endpoint JSON tetap kompatibel:

| Halaman | Akses |
|---|---|
| `items/page` | Admin dan Staff |
| `transactions/page` | Admin dan Staff |
| `categories/page`, `suppliers/page`, `users/page` | Admin |

Form pada halaman tersebut memakai endpoint API di atas dan mengirim token CSRF.

### Pemetaan hak akses ke rute (Tabel 1.1 proposal)

| Fitur proposal | Admin | Staff | Rute |
|---|---|---|---|
| Login dan Register | Ya | Ya | `login`, `register`, `logout` |
| Kelola Pengguna dan Role | Ya | Tidak | `users*` |
| CRUD Master Data | Ya | Tidak | `categories*`, `suppliers*`, `items` (POST) |
| Lihat Barang | Ya | Ya | `items` (GET) |
| Catat Transaksi | Ya | Ya | `transactions*` |
| Dashboard dan Stok Menipis | Ya | Ya | `items/summary`, `items/low-stock` |

## 3. Keamanan

| Risiko | Penanganan | Lokasi |
|---|---|---|
| Privilege escalation lewat Register | Role ditentukan server (`staff`), input `role` tidak dibaca | `Auth::register` |
| Role session basi atau dipalsukan | `AuthFilter` membaca role dari database setiap request, lalu menyelaraskan session | `AuthFilter` |
| Akun dihapus tetapi session masih hidup | Filter menghancurkan session dan membalas 401 | `AuthFilter` |
| Enumerasi email | Pesan login seragam, `password_verify` tetap jalan pada hash palsu | `Auth::login` |
| Brute force | Throttler: 5 per menit per IP+email, 30 per menit per IP, register 10 per jam per IP | `Auth` |
| Session fixation | `session()->regenerate(true)` setelah login | `Auth::login` |
| CSRF | Filter `csrf` global untuk semua POST; token lewat `GET csrf` | `Config/Filters.php` |
| Password bocor | Hanya hash bcrypt, tidak pernah ada di respons (`PUBLIC_FIELDS`) | `UserModel` |
| SQL injection | Query Builder dan binding; `LIKE` memakai `escapeLikeString` | semua Model |
| Mass assignment | `$allowedFields` ketat, controller memakai whitelist field | Model dan Controller |
| Akses ganda | Filter di rute (lapisan 1) + `guard()` di controller (lapisan 2) | `Routes.php`, `ApiController` |
| Header HTTP | `secureheaders` global | `Config/Filters.php` |

Pengaturan `.env` baru (opsional):

```
auth.allowRegistration = true    # false = pendaftaran mandiri ditutup, Admin yang membuat akun lewat SQL/seeder
```

## 4. Kompleksitas dan bottleneck

n = jumlah baris tabel, k = ukuran halaman (10), m = jumlah barang.

| Operasi | Kompleksitas | Catatan |
|---|---|---|
| `AuthFilter` (tiap request) | O(log n) | Satu query by primary key. Harga keamanan yang disengaja. |
| Login | O(log n) + bcrypt (konstan, sekitar 50-100 ms) | Sengaja lambat. Lookup email memakai UNIQUE index. |
| Daftar tanpa `q` | O(log n + k) | Paginasi |
| Daftar dengan `q` | O(n) | `LIKE '%q%'` tidak bisa memakai index. Aman untuk ribuan baris. |
| `item_count` per baris | O(k log m) | Subquery memakai index FK `items.category_id` dan `items.supplier_id` |
| `isUsed` sebelum hapus | O(log m) | Index FK |

Bottleneck yang perlu dipantau: query `AuthFilter` pada setiap request. Bila lalu lintas membesar, pindahkan ke cache
5 sampai 10 detik, dengan konsekuensi perubahan role tertunda selama itu.

## 5. Batasan yang diketahui

- Input teks dirapikan (`trim`) oleh `ApiController::input()`, termasuk password. Spasi di awal atau akhir password
  dibuang, konsisten pada register dan login.
- Penghitung Throttler memakai cache file. Tidak dipakai bersama bila aplikasi berjalan di banyak server.
- Belum ada "ubah password sendiri", "lupa password", dan verifikasi email (di luar proposal).
- IP klien dibaca dari `REMOTE_ADDR`. Di belakang reverse proxy, atur `Config\App::$proxyIPs`.
- Untuk production: set `CI_ENVIRONMENT = production`, `Config\App::$forceGlobalSecureRequests = true`,
  dan ganti `seed.adminPassword`.
