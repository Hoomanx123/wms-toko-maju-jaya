# Laporan Tahap Polish Akhir (Performa, Aksesibilitas, SEO & Font)

**Proyek:** Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7, MySQL/XAMPP)  
**Branch:** `exp/react-vite-security`  
**Tanggal:** 24 Desember 2026

---

## 1. Baseline Lighthouse Production Terbaru

| Metrik / Kategori | Nilai Baseline |
|---|---|
| Performance | **91** |
| Accessibility | **96** |
| Best Practices | **100** |
| SEO | **92** |
| Agentic Browsing | **2/2** |
| FCP / LCP | **2.7 s** |
| TBT | **0 ms** |
| CLS | **0** |
| Speed Index | **4.0 s** |

---

## 2. Status Guard `mod_filter` pada `public/.htaccess`

**Status:** **SUDAH AMAN (tidak diubah ulang pada tahap ini)**

Hasil inspeksi `public/.htaccess` baris 67–87 mengonfirmasi:
- Kedua blok kompresi (`<IfModule mod_deflate.c>` dan `<IfModule mod_brotli.c>`) sudah dibungkus di dalam `<IfModule mod_filter.c> ... </IfModule>`.
- `Header merge Vary Accept-Encoding` sudah dibungkus `<IfModule mod_headers.c>` pada kedua jalur kompresi.
- Pengecualian re-kompresi (`gif|jpe?g|png|webp|woff2|ico|zip|gz`), aturan rewrite CodeIgniter (`index.php`), `Options -Indexes`, `ServerSignature Off`, dan seluruh aturan `Cache-Control` tetap utuh.
- Dokumentasi perubahan sebelumnya ada di [HTACCESS-MOD-FILTER-FIX-REPORT.md](HTACCESS-MOD-FILTER-FIX-REPORT.md).

---

## 3. Perbaikan Rasio Kontras (`Accessibility 96 -> 100`)

Seluruh pasangan warna dihitung terhadap ambang batas **WCAG AA** (`4.5:1` teks normal, `3:1` teks besar/ikon UI).

| Mode | Token / Selector | Latar | Lama | Baru | Rasio Lama | Rasio Baru | Status |
|---|---|---|---|---|---|---|---|
| Light | `--muted` (label sekunder, `.seg button`, `.wms-tab-btn`) | `#EAEEF3` (`--surface-seg`) | `#64748B` | `#526074` | `4.08:1` | **`5.49:1`** | **PASS** |
| Light | `--muted` | `#F1F5F9` (`--surface-chip`) | `#64748B` | `#526074` | `4.34:1` | **`5.84:1`** | **PASS** |
| Light | `--muted` | `#FFFFFF` (`--panel`) | `#64748B` | `#526074` | `4.76:1` | **`6.39:1`** | **PASS** |
| Light | `--tone-red-text` (`.pill-low`, `.stock-pill`, `.count-flag`, `.alert-danger`) | `#FEF2F2` (`--tone-red-bg`) | `#D92D20` | `#B42318` | `4.42:1` | **`6.01:1`** | **PASS** |
| Light | `--icon-muted` (ikon & placeholder input) | `#FFFFFF` / `#F6F8FB` | `#94A3B8` | `#5B6B82` | `2.56:1` | **`5.43:1`** / **`5.10:1`** | **PASS** |
| Dark | `--icon-muted` (ikon & placeholder input) | `#131C31` / `#0F172A` | `#64748B` | `#94A3B8` | `3.56:1` / `3.75:1` | **`6.61:1`** / **`6.96:1`** | **PASS** |
| Light | `.btn-primary-ui` (teks putih di top stop gradient) | Top gradient button | `#3B82F6` | `#2563EB` (→ `#1D4ED8`) | `3.68:1` | **`5.17:1`** (→ `6.70:1`) | **PASS** |
| Light | `.flow-legend .k-in` (`DashboardPage.tsx`) | `#FAFBFC` (`--surface-subtle`) | `#10B981` | `#334155` (kotak warna tetap `--bar-in`) | `2.45:1` | **`9.99:1`** (Dark: `12.02:1`) | **PASS** |
| Light | `.expiry-head-icon` (`CalendarClock` Dashboard) | `#FFFFFF` (`--panel`) | `#FFC107` (`text-warning`) | `#B45309` (`--tone-amber-text`) | `1.63:1` | **`5.02:1`** (Dark: `11.76:1`) | **PASS** |
| Light | `.wms-val-green` (Potensi jual di Dashboard) | `#FAFBFC` (`--surface-subtle`) | `#198754` (`text-success`) | `#047857` (`--tone-green-text`) | `4.37:1` | **`5.29:1`** (Dark: `11.71:1`) | **PASS** |
| Light | `.brand-lockup-dark .brand-wordmark-sub` | `#F8FAFC` / `#FFFFFF` | `#64748B` | `#526074` | `4.55:1` / `4.76:1` | **`6.11:1`** / **`6.39:1`** | **PASS** |
| Light | Toast Notyf `success` (`resources/ts/lib/api.ts`) | Teks putih `#FFFFFF` | `#059669` | `#047857` | `3.77:1` | **`5.48:1`** | **PASS** |

---

## 4. SEO `<meta name="description">`

Ditambahkan di `app/Views/react/shell.php` (baris 52), yang digunakan oleh seluruh view aplikasi (`login`, `register`, `dashboard`, `items`, `transactions`, `reports`, `profile`, `categories`, `suppliers`, `users`):

```html
<meta name="description" content="Sistem informasi manajemen gudang Toko Maju Jaya untuk memantau stok barang, transaksi masuk dan keluar, peringatan stok menipis, tanggal kadaluarsa, serta laporan inventaris.">
```

Tidak mengubah header keamanan maupun `app/Config/ContentSecurityPolicy.php`.

---

## 5. Status Self-Host Font `.woff2` (`Archivo` & `Public Sans`)

**Status:** **SKIPPED** (akses jaringan keluar diblokir sandbox)

- Folder `public/fonts/` belum ada di repo.
- Uji koneksi `Invoke-WebRequest` ke `fonts.googleapis.com` gagal di lingkungan sandbox (`Could not establish trust relationship for the SSL/TLS secure channel`).
- Sesuai batasan, **tidak** ada file font palsu yang dibuat; `<link>` Google Fonts di `app/Views/react/shell.php` dan `app/Config/ContentSecurityPolicy.php` dibiarkan utuh.

### Langkah Manual Jika Ingin Self-Host Nanti (Di Luar Sandbox)

1. Unduh file `.woff2` subset `latin` asli untuk:
   - `Archivo` variable (`wdth 75..100`, `wght 500..800`) → `public/fonts/archivo-latin.woff2`
   - `Public Sans` variable (`wght 400..700`) → `public/fonts/public-sans-latin.woff2`
   *(Sumber resmi: https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,500..800&family=Public+Sans:wght@400;500;600;700&display=swap — ambil URL `.woff2` untuk blok `/* latin */`.)*
2. Tambahkan deklarasi `@font-face` (`font-display: swap`) di `resources/ts/styles/base.css` mengarah ke `/fonts/archivo-latin.woff2` dan `/fonts/public-sans-latin.woff2`.
3. Hapus tag `<link>` `fonts.googleapis.com` / `fonts.gstatic.com` dari `app/Views/react/shell.php`.
4. Tambahkan cache header di `public/.htaccess`:
   ```apache
   SetEnvIf Request_URI "/fonts/[^/]+\.woff2$" IS_LOCAL_FONT=1
   Header set Cache-Control "public, max-age=31536000, immutable" env=IS_LOCAL_FONT
   ```
   *(Kompresi `.woff2` sudah dikecualikan lewat `no-gzip` / `no-brotli`.)*
5. Ketatkan `app/Config/ContentSecurityPolicy.php` dengan menghapus `'https://fonts.googleapis.com'` dan `'https://fonts.gstatic.com'` (sisakan `'self'`), lalu jalankan `npm run build` dan `phpunit`.

---

## 6. Daftar File Diubah / Ditambah & Ukuran Bundle

### File yang Diubah pada Tahap Ini
- `app/Views/react/shell.php` (`<meta name="description">`)
- `resources/ts/styles/base.css` (token kontras Light/Dark, `.btn-primary-ui`, `.flow-legend`)
- `resources/ts/styles/app.css` (`.brand-lockup-dark .brand-wordmark-sub`, `.expiry-head-icon`, `.wms-val-green`)
- `resources/ts/pages/DashboardPage.tsx` (class `expiry-head-icon` & `wms-val-green`)
- `resources/ts/lib/api.ts` (warna background toast `success` Notyf)
- `public/build/` (diperbarui lewat `npm run build`)

### File Baru
- `docs/FINAL-POLISH-REPORT.md`

### Perbandingan Ukuran Bundle

| Aset | Sebelum | Sesudah | Selisih |
|---|---|---|---|
| `main-*.css` (raw) | `292.83 kB` (`main-Dqk3vKw4.css`) | `292.98 kB` (`main-Ct-Oi7RB.css`) | `+0.15 kB` |
| `main-*.css` (gzip) | `42.35 kB` | `42.38 kB` | `+0.03 kB` |
| `main-*.js` (raw) | `297.49 kB` (`main-hp51ATP9.js`) | `297.51 kB` (`main-Co2nixgg.js`) | `+0.02 kB` |
| `main-*.js` (gzip) | `89.29 kB` | `89.30 kB` | `+0.01 kB` |
| File `.map` di `public/build/` | `0` | `0` | `0` |

---

## 7. Hasil Verifikasi Aktual

| Pemeriksaan | Status | Detail Aktual |
|---|---|---|
| Guard `<IfModule mod_filter.c>` di `public/.htaccess` | **PASS** | Sudah terpasang rapi (baris 67–87) |
| Audit & perbaikan rasio kontras WCAG AA | **PASS** | Seluruh token/selector yang gagal sudah diperbaiki (`>= 5.02:1`) |
| `<meta name="description">` di `shell.php` | **PASS** | Mencakup seluruh halaman UI (Dashboard, Login, Register, CRUD) |
| Self-host `.woff2` (`Archivo` & `Public Sans`) | **SKIPPED** | Akses keluar sandbox diblokir; CSP & Google Fonts tetap utuh |
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** | `1595 modules transformed`, `built in 3.88s` |
| Jumlah file `.map` di `public/build/` | **PASS** | `0` |
| `C:\xampp\php\php.exe -l app\Views\react\shell.php` | **SKIPPED** | `Access is denied` di sandbox |
| `C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage` | **SKIPPED** | `Access is denied` di sandbox |

---

## 8. Panduan Debug & Checklist Uji Manual

### Perintah Lokal
```powershell
C:\xampp\php\php.exe -l app\Views\react\shell.php
C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage
```

### Checklist Browser & Lighthouse Ulang (Apache Production Mode)
- [ ] **Lighthouse ulang (Incognito):** Verifikasi `Accessibility` naik mendekati/mencapai **`100`** dan `SEO` naik mendekati/mencapai **`100`** (peringatan `meta description` hilang), dengan `CLS = 0` dan `TBT = 0 ms`.
- [ ] **Kontras Light & Dark Mode (`1440×900` & `360×800`):** Cek keterbacaan `.seg button` non-aktif, `.pill-low`, legenda arus stok `Masuk`/`Keluar`, ikon `CalendarClock`, tombol primary, toast hijau, dan placeholder input.
- [ ] **Header Apache:** Pastikan tidak ada HTTP `500`, aset `build/assets/*` mengembalikan `Cache-Control: public, max-age=31536000, immutable`, dan `/profile/avatar` tetap `private`.
- [ ] **Jika terjadi masalah tampilan:** Lakukan hard refresh (`Ctrl+Shift+R`) agar browser memuat hash bundle terbaru (`main-Ct-Oi7RB.css` & `main-Co2nixgg.js`).

*(Tidak ada `git add`, `git commit`, `git push`, `npm install`, `npm audit fix`, `composer update`, maupun perubahan `.env` / `ContentSecurityPolicy.php`.)*
