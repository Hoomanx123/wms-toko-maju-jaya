# Laporan Pemasangan Identitas Visual (Logo & Favicon)

**Target:** Aplikasi Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7 API, MySQL/XAMPP)  
**Tanggal:** 2026-12-24  
**Referensi:** *Brand sheet* `MAJU JAYA — WAREHOUSE MANAGEMENT SYSTEM` (palet `#0F172A`, `#2563EB`, `#EA580C`, `#64748B`, `#F8FAFC`).

> **Catatan gambar referensi:** Hanya **1 gambar** (*brand sheet*) yang diterima pada lampiran; gambar ke-2 (*mockup* tab browser & sidebar) tidak ikut terlampir, sehingga penempatan dan kontras logo disesuaikan langsung dari CSS aktual aplikasi (`.sidebar` dan `.auth-panel` berlatar gelap `#0B1224`/`#070B14`, sedangkan `.auth-brand-mobile` berlatar terang `#F8FAFC`).

---

## 1. Aset Baru & Alasan Pemilihan Format

Seluruh logo dan ikon dibangun sebagai **SVG vektor bersih** (tanpa background putih dan tanpa menaruh JPEG *brand sheet* mentah ke repo) agar ringan, tajam pada DPI tinggi, dan tidak menyalin `<svg>` inline besar di komponen React. File raster PNG dan multi-size ICO dirender dari geometri vektor yang sama dengan supersampled anti-aliasing menggunakan skrip Node.js sementara di `$env:TEMP` (folder temp sudah dihapus kembali).

| File | Ukuran | Keterangan |
|---|---|---|
| [public/favicon.svg](../public/favicon.svg) | `1289` B | Favicon utama — ikon **M** di dalam kotak tumpul `#0F172A`. |
| [public/favicon-32x32.png](../public/favicon-32x32.png) | `763` B | Fallback PNG `32×32`. |
| [public/favicon.ico](../public/favicon.ico) | `1157` B | Multi-size `16×16` & `32×32` (format PNG-in-ICO). |
| [public/apple-touch-icon.png](../public/apple-touch-icon.png) | `2377` B | Ikon iOS `180×180` berlatar penuh `#0F172A`. |
| [public/brand/logo-mark-dark.svg](../public/brand/logo-mark-dark.svg) | `1405` B | Mark **M** transparan untuk latar terang. |
| [public/brand/logo-mark-light.svg](../public/brand/logo-mark-light.svg) | `1405` B | Mark **M** transparan untuk latar gelap / sidebar collapsed. |

*(Pembaruan wordmark: file `public/brand/logo-horizontal-dark.svg` dan `public/brand/logo-horizontal-light.svg` telah dihapus karena tidak lagi dipakai setelah wordmark dipindahkan ke teks HTML asli agar tidak bergantung pada `<text>` di dalam SVG `<img>`.)*

*(Inspeksi visual `apple-touch-icon.png`, `favicon-32x32.png`, dan preview `logo-mark-dark` telah dilakukan dan proporsinya simetris serta tajam.)*

---

## 2. File Kode & Test yang Diubah

- [app/Views/react/shell.php](../app/Views/react/shell.php) — menambahkan `<meta name="theme-color" content="#0F172A">`, `<link rel="icon" type="image/svg+xml">`, fallback PNG `32×32`, `favicon.ico`, dan `apple-touch-icon.png` dengan `base_url(...)`; menyelaraskan format `<title>` menjadi `<?= esc($pageTitle) ?> — Maju Jaya WMS`. *(View `login.php`, `register.php`, dan `dashboard/index.php` semuanya menggunakan `shell.php`.)*
- [resources/ts/components/AppShell.tsx](../resources/ts/components/AppShell.tsx) — memakai markup flex berisi `<img src={appUrl('brand/logo-mark-light.svg')} alt="" className="brand-mark-img" />` + teks HTML asli `MAJU JAYA` dan `WAREHOUSE MANAGEMENT SYSTEM` dengan `aria-label="Maju Jaya — Warehouse Management System"` pada tautan; saat `.sidebar.is-collapsed`, hanya `logo-mark-light.svg` yang tampil rapi di tengah.
- [resources/ts/pages/AuthPage.tsx](../resources/ts/pages/AuthPage.tsx) — memakai `logo-mark-light.svg` + wordmark HTML terang (`#FFFFFF` / `#CBD5E1`) di panel gelap desktop (`.auth-panel`), serta `logo-mark-dark.svg` + wordmark HTML gelap (`#0F172A` / `#64748B`) di header terang mobile (`.auth-brand-mobile`), tanpa import ikon `Package`.
- [resources/ts/App.tsx](../resources/ts/App.tsx) & [resources/ts/lib/api.ts](../resources/ts/lib/api.ts) — menyelaraskan `document.title` dan regex fallback dengan format `— Maju Jaya WMS`.
- [resources/ts/styles/app.css](../resources/ts/styles/app.css) — menambahkan class tipografi & layout wordmark (`.brand-logo-link`, `.brand-mark-img`, `.brand-wordmark`, `.brand-wordmark-title` memakai `Archivo` bold uppercase, `.brand-wordmark-sub` memakai `Public Sans`, `.brand-lockup-light`, `.brand-lockup-dark`, `.brand-lockup-lg`, serta state `.sidebar.is-collapsed`) tanpa inline `style` statis baru.
- [tests/feature/UiPagesTest.php](../tests/feature/UiPagesTest.php) — menambahkan `testShellIncludesBrandFaviconMetaAndTitle()` untuk memeriksa tag favicon, `apple-touch-icon`, `theme-color`, dan format `<title>`.
- `public/build/*` — hasil rebuild `npm run build` terbaru (`0` file `.map`, `0` file `.jpg`/`.jpeg` di `public/`).

*(CSP di `app/Config/ContentSecurityPolicy.php` sudah mengizinkan `img-src 'self' data:`, sehingga tidak ada pelonggaran CSP.)*

---

## 3. Hasil Verifikasi Aktual

| Pemeriksaan | Status | Keterangan |
|---|---|---|
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** | Exit code `0`, `1592 modules transformed`, selesai `3.99s`, `0` file `.map` di `public/build/`, `0` file `.jpg`/`.jpeg` di `public/`. Bundle utama: `main-C9Le7e-C.js` (`290.60 kB`) & `main-DFgGkeRf.css` (`279.31 kB`). |
| Cek referensi `logo-horizontal-` & versi CI4 | **PASS** | `0` referensi `logo-horizontal-` tersisa di `app/`, `resources/`, `public/build/`, dan `tests/`; `composer.lock` terkonfirmasi `codeigniter4/framework v4.7.7`. |
| `C:\xampp\php\php.exe -l` (`shell.php`, `UiPagesTest.php`) | **SKIPPED** | `Access is denied` dari sandbox Windows terhadap `C:\xampp\php\php.exe`. |
| `C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage` | **SKIPPED** | `Access is denied` dari sandbox Windows terhadap `C:\xampp\php\php.exe`. |
| Verifikasi Browser Lokal (`http://localhost:8080`, `1440×900` & `375×812`) | **SKIPPED** | Tidak ada server lokal aktif pada port `80`/`443`/`3306`/`5173`/`8080` dan tool browser tidak tersedia pada sesi ini. |

### Perintah manual di terminal lokal
```powershell
C:\xampp\php\php.exe -l app\Views\react\shell.php
C:\xampp\php\php.exe -l tests\feature\UiPagesTest.php
C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage
```

Setelah menjalankan server lokal (`http://localhost:8080`), lakukan hard refresh (`Ctrl+Shift+R`) dan periksa halaman Login, Dashboard, `/items/page`, serta `/reports/page` pada `1440×900` dan `375×812` untuk memastikan seluruh aset HTTP `200`, proporsi tajam, tidak ada error Console/CSP, dan tidak ada overflow horizontal.

---

## 4. Perapian Visual Lanjutan

### A. Penyejajaran Lebar Subjudul Wordmark (`resources/ts/styles/app.css`)
| Selector | Sebelum | Sesudah |
|---|---|---|
| `.brand-wordmark-title` | `font-stretch: 92%`, `font-size: 17.5px`, `letter-spacing: 0.04em` | `font-stretch: 100%`, `font-size: 21px`, `letter-spacing: 0.055em` |
| `.brand-wordmark-sub` | `font-size: 7.5px`, `letter-spacing: 0.06em` | `font-size: 7.2px`, `letter-spacing: 0.015em` |
| `.brand-lockup-lg .brand-mark-img` | `width: 44px; height: 44px;` | `width: 48px; height: 48px;` |
| `.brand-lockup-lg .brand-wordmark-title` | `font-size: 21px; letter-spacing: 0.04em;` | `font-size: 26px; letter-spacing: 0.055em;` |
| `.brand-lockup-lg .brand-wordmark-sub` | `font-size: 9px; letter-spacing: 0.08em;` | `font-size: 9px; letter-spacing: 0.01em;` |

*(State `.sidebar.is-collapsed` tetap hanya menampilkan `logo-mark-light.svg` di tengah; `.auth-brand-mobile` tetap satu baris di `375×812`.)*

### B. Rata Kanan Counter Kartu `Perlu dipesan ulang`
| Lokasi | Sebelum | Sesudah |
|---|---|---|
| `.alert-count` ([resources/ts/styles/base.css](../resources/ts/styles/base.css#L409)) | tanpa `text-align` dan tanpa `font-variant-numeric` | ditambah `text-align: right;` dan `font-variant-numeric: tabular-nums;` |
| Wrapper counter ([resources/ts/pages/DashboardPage.tsx](../resources/ts/pages/DashboardPage.tsx#L290)) | `<div>` | `<div className="text-end flex-shrink-0">` |

*(Tidak ada inline `style` statis baru dan tidak ada perubahan backend PHP pada tahap ini.)*

---

## 5. Ringkasan `git --no-pager status --short`

- **Modified:** `app/Views/react/shell.php`, `public/favicon.ico`, `public/build/.vite/manifest.json` (beserta hash aset lama `D` / baru `??` dari build Vite), `resources/ts/App.tsx`, `resources/ts/components/AppShell.tsx`, `resources/ts/lib/api.ts`, `resources/ts/pages/AuthPage.tsx`, `resources/ts/pages/DashboardPage.tsx`, `resources/ts/styles/app.css`, `resources/ts/styles/base.css`, `tests/feature/UiPagesTest.php`.
- **Untracked (baru):** `public/apple-touch-icon.png`, `public/brand/` (`logo-mark-dark.svg`, `logo-mark-light.svg`), `public/favicon-32x32.png`, `public/favicon.svg`, `docs/BRAND-IDENTITY-REPORT.md`.

---

## 6. Konfirmasi Kebersihan

- Tidak ada `git add`, `git commit`, maupun `git push` yang dijalankan.
- Tidak ada `npm install` paket baru, `npm audit fix`, maupun `composer update`.
- Tidak ada perubahan pada `.env`, migrasi, skema database, logika otorisasi, maupun `app/Config/ContentSecurityPolicy.php`.
- Tidak ada inline `style` statis baru dan tidak ada nilai secret tercetak.
- Folder temp `$env:TEMP\mj-brand-gen` dan `$env:TEMP\mj-brand-preview` sudah dihapus.
