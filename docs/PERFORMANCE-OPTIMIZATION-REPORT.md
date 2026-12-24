# Laporan Optimasi Performa Frontend & Header Apache

**Proyek:** Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7, MySQL/XAMPP)  
**Branch:** `exp/react-vite-security`  
**Tanggal:** 24 Desember 2026

---

## 1. Baseline Temuan Lighthouse Dashboard

| Metrik / Temuan | Nilai Baseline |
|---|---|
| Skor Lighthouse Performance | **72** |
| FCP / LCP | **3.9 s** |
| Speed Index | **8.7 s** |
| `main-CjewB0AG.css` | **292 KiB** (257 KiB unused) |
| Google Fonts | **1.3 s** |
| Cache TTL aset statis | **0 ms** |
| Kompresi HTTP (`Content-Encoding`) | **Tidak aktif** |
| CLS | Pergeseran pada `span.dash-clock-time` |
| CodeIgniter Debugbar | **6.8 s** |

---

## 2. Analisis Bottleneck: Localhost/Dev vs Production

| Temuan | Kategori | Analisis |
|---|---|---|
| **Debugbar 6.8 s** | **Dev-only (localhost)** | Di `app/Config/Filters.php:60`, `toolbar` berada di `$required['after']`. Di `app/Config/Boot/development.php`, `CI_DEBUG` bernilai `true` sehingga Debugbar aktif di dev (tidak dimatikan agar debugging lokal tetap utuh). Di `app/Config/Boot/production.php:25`, `CI_DEBUG` otomatis bernilai `false`, dan sesuai `app/Config/Toolbar.php:20` Debugbar **tidak ditampilkan di mode production**. |
| **Cache TTL 0 ms & tanpa kompresi** | **Server (Apache / dev server)** | `php spark serve` (PHP built-in server) tidak membaca `public/.htaccess` sehingga tidak menambahkan `Cache-Control` maupun `gzip`/`brotli`. Pada Apache (XAMPP/hosting), aturan yang ditambahkan di `public/.htaccess` otomatis aktif saat modul `mod_headers`, `mod_setenvif`, dan `mod_deflate`/`mod_brotli` tersedia. |
| **Google Fonts 1.3 s** | **Jaringan eksternal** | Font `Archivo` dan `Public Sans` masih diambil dari `fonts.googleapis.com` / `fonts.gstatic.com`. Sumbu `wdth` `Archivo` sebelumnya memuat `62..125` padahal UI hanya memakai `78%..100%`. |
| **CSS 292 KiB (~257 KiB unused)** | **Arsitektur bundle CSS** | `bootstrap/dist/css/bootstrap.min.css` menyumbang **232.360 byte (~79,4%)** dari total CSS. Aplikasi memakai **754** kemunculan utility/komponen Bootstrap di TSX, dan Bootstrap tidak menyediakan file CSS terpisah per komponen (hanya `bootstrap`, `grid`, `reboot`, `utilities`). |
| **CLS `span.dash-clock-time`** | **Frontend CSS** | Saat `Public Sans` melakukan *font swap* di atas font sistem fallback, lebar/tinggi elemen inline `span.dash-clock-time` berubah dan memicu pergeseran layout. |

### Alasan *Inline Critical CSS* Ditolak (`SEC-09`)

Rekomendasi DevTools untuk menanam *critical CSS* sebagai tag `<style>` inline **tidak diterapkan** demi mempertahankan kebijakan keamanan `SEC-09` dan `app/Config/ContentSecurityPolicy.php` (tidak melonggarkan `styleSrcElem` ke `'unsafe-inline'`, tidak menambah `<style>`/`<script>` inline baru).

---

## 3. Daftar Perubahan File

| File | Perubahan | Alasan Teknis |
|---|---|---|
| `public/.htaccess` | Menambah blok `<IfModule mod_headers.c>` + `<IfModule mod_setenvif.c>` untuk `Cache-Control: public, max-age=31536000, immutable` khusus `/build/assets/*.{js,mjs,css,woff2}`, serta `max-age=2592000` (30 hari) untuk aset brand/favicon (`/brand/*.{svg,png,webp}`, `favicon.*`, `apple-touch-icon.png`). Menambah blok `<IfModule mod_deflate.c>` (beserta `Header merge Vary Accept-Encoding`) dan `<IfModule mod_brotli.c>` opsional untuk `text/html`, `text/plain`, `text/css`, `application/javascript`, `text/javascript`, `application/json`, `image/svg+xml`, sambil mengecualikan `woff2` dan gambar terkompresi (`no-gzip` / `no-brotli`). | Mengatasi Cache TTL 0 ms dan ketiadaan kompresi tanpa menyentuh dokumen HTML, endpoint dinamis `/profile/avatar` (tetap `private, max-age=3600`), maupun aturan rewrite CodeIgniter (`index.php`). |
| `app/Views/react/shell.php` | Mempersempit sumbu lebar Google Fonts `Archivo` dari `wdth,wght@62..125,500..800` menjadi `wdth,wght@75..100,500..800` (dengan `preconnect` + `crossorigin` dan `display=swap` tetap aktif, `Public Sans:wght@400;500;600;700` dipertahankan). | Mengurangi ukuran unduhan font variabel tanpa memotong bobot/lebar aktual yang dipakai CSS (`78%..100%` dan `500..800` termasuk `.num`). |
| `resources/ts/styles/app.css` | Memperbarui `.dash-clock` (`line-height: 1.4; min-height: 19px; font-variant-numeric: tabular-nums;`) dan `.dash-clock-time` (`display: inline-block; min-width: 9.5ch; line-height: 1.4; font-variant-numeric: tabular-nums; white-space: nowrap;`). | Menstabilkan lebar dan tinggi kotak baris `span.dash-clock-time` saat font swap maupun pergantian menit agar CLS tereliminasi di desktop `1440×900` dan mobile `360×800`. |

*(Tidak ada perubahan pada `.env`, `app/Config/ContentSecurityPolicy.php`, `app/Config/Filters.php`, maupun `vite.config.ts`.)*

---

## 4. Perbandingan Ukuran Bundle (Sebelum vs Sesudah)

Output aktual `npm run build` (`tsc --noEmit && vite build`):

| Aset | Sebelum | Sesudah | Selisih |
|---|---|---|---|
| `main-*.css` (raw) | `292.71 kB` (`main-CjewB0AG.css`, 292.708 B) | `292.83 kB` (`main-Dqk3vKw4.css`) | `+0.12 kB` (+120 B untuk stabilisasi CLS jam) |
| `main-*.css` (gzip) | `42.33 kB` | `42.35 kB` | `+0.02 kB` |
| `main-*.js` (raw) | `297.49 kB` (`main-uuFjjo8D.js`) | `297.49 kB` (`main-hp51ATP9.js`) | `0.00 kB` |
| `main-*.js` (gzip) | `89.29 kB` | `89.29 kB` | `0.00 kB` |
| Jumlah file `.map` di `public/build/` | `0` | `0` | `0` |

### Komposisi Sumber CSS (Audit Tahap 3)

| Sumber | Ukuran Mentah | Persentase |
|---|---|---|
| `node_modules/bootstrap/dist/css/bootstrap.min.css` | `232.360 B` (~226,9 KiB) | **79,4%** |
| `resources/ts/styles/base.css` | `40.965 B` (source belum diminify) | — |
| `resources/ts/styles/app.css` | `26.271 B` (source belum diminify) | — |
| `node_modules/notyf/notyf.min.css` | `5.159 B` (~5,0 KiB) | **1,8%** |

Tidak ada impor CSS duplikat yang dapat dihapus tanpa paket baru, dan PurgeCSS tidak dipasang agar kelas dinamis (modal, dropdown, form validation, `.table-responsive`, `data-bs-theme="dark"`, toast/alert, pagination) tetap aman.

---

## 5. Opsi Lanjutan (Belum Diterapkan — Butuh Persetujuan Paket/Aset)

1. **Self-host font `.woff2` (`Archivo` & `Public Sans`):**
   - Menempatkan subset `latin` `.woff2` lokal di `public/fonts/` (atau memakai `@fontsource`) dan menghapus URL `fonts.googleapis.com` / `fonts.gstatic.com` dari `shell.php` serta `ContentSecurityPolicy.php`.
   - Estimasi dampak: memangkas round-trip DNS/TLS eksternal (~`1.0–1.3s` di Lighthouse) dan membuat aplikasi tetap tampil konsisten secara offline.
2. **Modularisasi Bootstrap via SCSS (`sass`):**
   - Memasang devDependency `sass` lalu mengganti `@import 'bootstrap/dist/css/bootstrap.min.css'` dengan impor selektif hanya modul yang dipakai (functions, variables, maps, mixins, root, reboot, type, containers, grid, tables, forms, buttons, modal, alert, helpers, utilities).
   - Estimasi penghematan: **`~100–160 KiB` raw (~`15–25 KiB` gzip)** tanpa membuang kelas dinamis yang dibutuhkan komponen.
3. **Uji Ulang Lighthouse di Mode Production Apache:**
   - Arahkan VirtualHost Apache ke folder `public/` (bukan `php spark serve`), set `CI_ENVIRONMENT = production` pada `.env` server staging/production agar Debugbar nonaktif (`CI_DEBUG = false`), lalu jalankan Lighthouse ulang pada mode Incognito.

---

## 6. Hasil Verifikasi Aktual

| Pemeriksaan | Status | Detail Aktual |
|---|---|---|
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** | `1595 modules transformed`, `built in 3.80s` |
| Cek source map `public/build/**/*.map` | **PASS** | `0` file `.map` |
| `C:\xampp\php\php.exe -l app\Views\react\shell.php` | **SKIPPED** | `Access is denied` (`UnauthorizedAccessException`) di sandbox |
| Audit header Apache (`Cache-Control`, `Content-Encoding`) | **SKIPPED** | Memerlukan akses HTTP ke Apache XAMPP di luar sandbox |
| Uji ulang Lighthouse Dashboard | **SKIPPED** | Memerlukan browser + Apache production mode |

### Ringkasan `git --no-pager status --short`

File yang diubah oleh tugas ini:
- `M app/Views/react/shell.php`
- `M public/.htaccess`
- `M resources/ts/styles/app.css`
- `M public/build/.vite/manifest.json` + pembaruan chunk di `public/build/assets/`
- `?? docs/PERFORMANCE-OPTIMIZATION-REPORT.md`

*(File laporan untracked lain dari sesi sebelumnya tetap dibiarkan utuh: `AVATAR-EXPIRATION-SUMMARY-REPORT.md`, `AVATAR-UPLOAD-REPORT.md`, `BRAND-IDENTITY-REPORT.md`, `DASHBOARD-CLOCK-ITEMS-TABLE-REPORT.md`, `EXPIRATION-DATE-REPORT.md`, `UI-SPACING-DARKMODE-REPORT.md`.)*

---

## 7. Panduan Debug & Checklist Pengujian Manual

### Perintah Lokal yang Perlu Dijalankan
```powershell
C:\xampp\php\php.exe -l app\Views\react\shell.php
```

### Checklist DevTools (Apache XAMPP — bukan `php spark serve`)
- [ ] **Headers `build/assets/main-*.css` & `main-*.js`:** `Cache-Control: public, max-age=31536000, immutable` dan `Content-Encoding: gzip` (atau `br` bila `mod_brotli` aktif).
- [ ] **Headers `brand/logo-mark-*.svg` / `favicon.svg`:** `Cache-Control: public, max-age=2592000`.
- [ ] **Headers HTML `/dashboard`:** **Tidak** memuat `immutable` / `max-age=31536000`.
- [ ] **Headers `/profile/avatar`:** Tetap `Cache-Control: private, max-age=3600` (bukan `public`).
- [ ] **Console & CSP:** Tidak ada error CSP, tidak ada pelanggaran `style-src` / `script-src`.
- [ ] **Visual Light & Dark Mode (`1440×900` & `360×800`):** Jam live Dashboard stabil (tidak loncat saat font dimuat / menit berganti), tabel Data Barang tetap `text-nowrap` di dalam `.table-responsive`, avatar & kadaluarsa berfungsi normal.
- [ ] **Error `500` setelah edit `.htaccess`:** Cek log Apache `C:\xampp\apache\logs\error.log` untuk memastikan modul `mod_headers`, `mod_setenvif`, `mod_filter`, dan `mod_deflate` aktif di `httpd.conf`.

---

## 8. Perbaikan Lanjutan (Apache 2.4 `mod_filter`)

Perbaikan HTTP `500` akibat `Invalid command 'AddOutputFilterByType'` pada server Apache yang menonaktifkan `mod_filter` (seperti default Apache XAMPP 2.4.58) didokumentasikan terpisah di [HTACCESS-MOD-FILTER-FIX-REPORT.md](HTACCESS-MOD-FILTER-FIX-REPORT.md).
