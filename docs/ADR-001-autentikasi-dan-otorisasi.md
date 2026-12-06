# ADR-001: Autentikasi dan otorisasi berbasis session dengan filter berlapis

**Status:** Accepted
**Date:** 2026-12-03
**Deciders:** Fadhlan (Backend 1), Rizky (Backend 2), Daffarel (Ketua)

## Context

Proposal (Bab 1.4 dan Tabel 1.1) mewajibkan Login, Register, session, dan RBAC dua peran (Admin, Staff).
Ketentuan tugas mewajibkan CodeIgniter 4 dan sistem login dengan hak akses yang jelas. Backend 2 sudah
selesai lebih dulu dan menetapkan kontrak: session berisi `user_id` dan `role`, semua respons JSON, dan
pengecekan akses di dalam controller.

Batasan: aplikasi satu toko, puluhan pengguna, dijalankan di XAMPP/hosting sederhana, tim mahasiswa 5 orang,
waktu pengerjaan beberapa minggu.

## Decision

1. **Session cookie server-side** (bawaan CI4) sebagai mekanisme login.
2. **Dua lapis otorisasi**: filter `auth` dan `role:admin` di rute, ditambah `guard()` di controller Backend 2.
3. **Role dibaca ulang dari database pada setiap request** oleh `AuthFilter`.
4. **CSRF filter global** untuk semua POST, dengan token dari `GET csrf`.
5. **Role tidak pernah berasal dari input pengguna.** Register selalu membuat `staff`.

## Options Considered

### Option A: Session server-side + filter CI4 (dipilih)
| Dimension | Assessment |
|---|---|
| Complexity | Rendah. Fitur bawaan CI4 (Session, Filters, Throttler, CSRF). |
| Cost | Tanpa dependensi baru. |
| Scalability | Cukup untuk satu toko. Session file di satu server. |
| Team familiarity | Tinggi, sesuai materi PBW2 (session dan filter). |

**Pros:** logout dan pencabutan akses langsung efektif; cocok dengan kontrak Backend 2; sedikit kode.
**Cons:** state ada di server; perlu CSRF; tidak ideal untuk banyak server tanpa session store bersama.

### Option B: JWT stateless
| Dimension | Assessment |
|---|---|
| Complexity | Sedang. Perlu library, rotasi kunci, refresh token. |
| Cost | Dependensi baru. |
| Scalability | Tinggi. |
| Team familiarity | Rendah. |

**Pros:** tanpa session store; cocok bila nanti ada klien mobile.
**Cons:** token tidak bisa dicabut sebelum kedaluwarsa tanpa daftar tolak (menghilangkan keuntungan stateless);
menyimpan token di browser menambah risiko XSS; melanggar kontrak session milik Backend 2.

### Option C: Library CodeIgniter Shield
| Dimension | Assessment |
|---|---|
| Complexity | Sedang. Skema tabel dan alur sendiri. |
| Cost | Dependensi baru; menimpa skema `users` dari proposal. |
| Scalability | Tinggi. |
| Team familiarity | Rendah. |

**Pros:** fitur lengkap (reset password, remember me, grup dan permission).
**Cons:** skema bentrok dengan ERD proposal (5 tabel); fitur jauh melebihi kebutuhan; sulit dijelaskan pada laporan.

## Trade-off Analysis

- **Query tambahan per request (keputusan 3).** Satu SELECT by primary key, O(log n). Imbalannya: demosi role,
  penghapusan akun, dan session yang dipalsukan langsung efektif. Tanpa ini, Admin yang diturunkan tetap
  berstatus Admin sampai session habis. Pada skala toko kecil biayanya dapat diabaikan.
- **Dua lapis otorisasi (keputusan 2).** Ada duplikasi pengecekan di rute dan controller. Dipertahankan karena
  salah ketik pada satu file rute tidak boleh membuka endpoint tulis ke Staff. Uji `FiltersTest` memeriksa
  seluruh 27 rute terlindungi pada kedua jalur.
- **CSRF wajib (keputusan 4).** Frontend harus mengirim token. Imbalannya: autentikasi berbasis cookie tanpa CSRF
  berarti halaman pihak ketiga dapat memicu POST atas nama Admin yang sedang login (misalnya menghapus kategori).
- **Pembatasan login per IP+email.** Penyerang hanya mengunci kombinasi miliknya sendiri, bukan akun korban dari IP lain.
  Serangan tersebar dari banyak IP tidak terhenti. Untuk skala ini diterima.

## Consequences

- Lebih mudah: logout dan pencabutan akses seketika; satu bentuk error JSON untuk filter dan controller;
  tidak ada dependensi baru.
- Lebih sulit: klien non-browser harus mengelola cookie dan token CSRF; menjalankan lebih dari satu server
  butuh session store bersama (database atau Redis).
- Perlu ditinjau ulang: query `AuthFilter` bila trafik membesar (cache pendek); kebutuhan "lupa password"
  dan "ubah password"; penutupan Register mandiri (`auth.allowRegistration=false`) bila toko tidak ingin
  pendaftaran terbuka.

## Action Items

1. [x] `AuthFilter`, `RoleFilter`, rute berfilter, `Auth`, `Users`.
2. [x] Tes otomatis (PHPUnit) dan uji end to end (curl) untuk CSRF, logout, regenerasi session.
3. [ ] Frontend: kirim token CSRF pada semua form POST (lihat `docs/BACKEND1.md`).
4. [ ] Production: `forceGlobalSecureRequests = true`, ganti `seed.adminPassword`.
5. [ ] Putuskan kebijakan Register terbuka atau tertutup bersama Ketua.
