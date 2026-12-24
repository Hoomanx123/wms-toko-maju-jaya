# Laporan Audit *Spacing* & Implementasi Mode Malam (Dark Mode)

**Target:** Aplikasi Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7 API, MySQL/XAMPP)  
**Tanggal:** 2026-12-24  
**Cakupan:** Frontend CSS/TSX & build (`public/build/`). Tidak ada perubahan backend PHP, `.env`, migrasi, skema DB, otorisasi, `ContentSecurityPolicy.php`, maupun aset di `public/brand/` dan `public/favicon.*`.

---

## 1. Pemeriksaan Skill di `.agents/` & `skills-lock.json`

Seluruh isi `.agents/skills/` dan `skills-lock.json` telah diperiksa. Tidak ditemukan skill yang ditujukan untuk UI/UX, *design system*, CSS, React, atau aksesibilitas web—seluruh skill yang tersedia berfokus pada Google Cloud, Agent Platform, BigQuery, GKE, IAM, Ads, dan SecOps sehingga sengaja tidak dipaksakan.

---

## 2. Audit & Penyeragaman *Spacing* (Skala 4px/8px Grid, *Inner ≤ Outer*)

### Token Baru di `:root` ([resources/ts/styles/base.css](../resources/ts/styles/base.css))
- **Skala dasar:** `--space-1` (`4px`), `--space-2` (`8px`), `--space-3` (`12px`), `--space-4` (`16px`), `--space-5` (`20px`), `--space-6` (`24px`), `--space-8` (`32px`).
- **Token semantik (Desktop → Mobile `≤ 640px`):**
  - `--space-card-pad`: `20px` → `16px`
  - `--space-card-pad-lg`: `24px` → `16px`
  - `--space-card-pad-y`: `16px` → `12px`
  - `--space-grid-gap`: `20px` → `12px`
  - `--space-section-gap`: `24px` → `20px`
  - `--space-content-y`: `24px` → `16px`
  - `--space-content-x`: `32px` → `16px`
- **Hierarki radius (card > inner > control):** `--radius-card` (`16px`), `--radius-card-lg` (`20px`), `--radius-inner` (`12px`), `--radius-control` (`10px`), `--radius-sm` (`8px`).

### Perbandingan Sebelum vs Sesudah

| Komponen / Area | Sebelum | Sesudah (Desktop → Mobile `≤ 640px`) |
|---|---|---|
| `.dash` & `.crud-page` (jarak section: header/tombol → KPI → alert/chart) | `16px` vs `18px` | `24px` (`--space-section-gap`) → `20px` |
| `.app-content` padding | `20px 32px 48px` / `12px 20px 40px` / `12px 16px 36px` | `24px 32px 48px` → `16px 16px 32px` |
| `.dash-head` & `.wms-page-head` gap (tombol aksi ke header) | `14px` vs `16px` | `16px` (`--space-4`) |
| Grid gap antar card (`.wms-kpi-grid`, `.dash-grid`, `.wms-tx-grid`, `.wms-profile-grid`) | `16px` vs `18px` | `20px` (`--space-grid-gap`) → `12px` |
| `.wms-kpi-card` padding & gap internal | `18px 20px`, `gap: 10px` | `20px` (`--space-card-pad`), `gap: 8px` → `16px` |
| `.panel-head` & `.alert-head` padding | `18px 22px 14px` / `18px 22px 12px` | `20px 24px 16px` / `20px 24px 12px` → `16px` |
| `.panel-foot` & `.alert-foot` padding | `12px 22px` | `12px 24px` → `12px 16px` |
| `.reorder`, `.flow-wrap`, `.wms-quick-actions`, `.wms-trend-wrap` | `22px` horizontal, `14px` item padding | `24px` horizontal → `16px`, item padding `12px 0` |
| `.wms-tx-card` padding & head margin | `22px`, `mb: 18px` | `20px` → `16px`, `mb: 16px` |
| `.wms-filter-bar` padding | `14px 18px` | `16px 20px` → `16px` |
| `.wms-table-foot` (pagination footer) | tanpa token padding | `12px 20px` → `12px 16px` |
| `.table-ui tbody td` & `.wms-form-grid` | `13px 16px`, `gap: 14px` | `12px 16px`, `gap: 16px` |
| `.auth-card` padding | `36px 32px` / `28px 22px` | `32px` → `24px 20px` |
| `.wms-audit-item`, `.wms-stock-preview`, `.wms-margin-hint` | `12px 14px` / `10px 12px` / `mb: 14px` | `12px 16px` / `12px` / `mb: 16px` |

---

## 3. Implementasi Mode Malam (Dark Mode)

### Daftar File yang Ditambah / Diubah
- [resources/ts/lib/theme.ts](../resources/ts/lib/theme.ts) *(baru)* — helper `readStoredTheme()`, `applyTheme()`, `persistTheme()`, `initTheme()`, dan hook `useTheme()`. Menyimpan preferensi di `localStorage` dengan key `mj_theme` (`'light' | 'dark'`), menyinkronkan `document.documentElement.dataset.theme` **dan** `document.documentElement.dataset.bsTheme` (dukungan native Bootstrap 5.3 untuk input, modal, tabel, `btn-close`, dan `color-scheme`), serta sinkronisasi lintas tab lewat event `storage`.
  - **Pilihan default:** fallback ke **`'light'`** bila user belum pernah memilih, agar tampilan pertama selalu konsisten dengan identitas awal aplikasi (tidak tiba-tiba gelap bagi pengguna OS dark mode sebelum menekan toggle).
- [resources/ts/main.tsx](../resources/ts/main.tsx) — memanggil `initTheme()` sebelum `createRoot(...).render(...)`, tanpa menambah `<script>` inline (tetap patuh `SEC-09`).
- [resources/ts/components/AppShell.tsx](../resources/ts/components/AppShell.tsx) — menambahkan tombol toggle **Mode Malam / Mode Terang** (`Sun` / `Moon` dari `lucide-react`) di `.topbar-right` (desktop & mobile) lengkap dengan `aria-label`, `aria-pressed`, dan `title`.
- [resources/ts/pages/AuthPage.tsx](../resources/ts/pages/AuthPage.tsx) — menambahkan toggle tema di sudut kanan atas `.auth-main` dan menukar `.auth-brand-mobile` otomatis ke `logo-mark-light.svg` + wordmark terang saat mode gelap aktif (tetap `logo-mark-dark.svg` + wordmark gelap saat mode terang).
- [resources/ts/styles/base.css](../resources/ts/styles/base.css) & [resources/ts/styles/app.css](../resources/ts/styles/app.css):
  - Token warna `:root` (light) dan `[data-theme="dark"]` selaras brand Maju Jaya: basis `#0B1224`, surface card `#131C31`, surface subtle/input `#0F172A`, hover `#1E293B`, border `#24324B`, teks utama `#F1F5F9`, teks sekunder `#94A3B8`, aksen `#2563EB` & `#EA580C`.
  - Kontras pill status (`.pill-in`, `.pill-out`, `.pill-low`, `.pill-ok`, `.pill-opname`), bar chart tren 14 hari (`.wms-trend-bar`, garis sumbu `--line`), flow bar/legend (`--flow-out-bg: #60A5FA` di dark mode), combobox, modal, form control/placeholder/disabled state, dan override utilitas Bootstrap (`.text-dark`, `.bg-light`, `.border`, `.btn-light`, `.btn-outline-secondary`, `.table-light`, `.form-text`).
  - Media `@media print` mengunci variabel ke palet terang agar hasil cetak/PDF tetap bersih.
  - Sidebar gelap tetap serasi di kedua mode (`border-right-color: var(--line)` di dark mode).

---

## 4. Hasil Verifikasi Aktual

| Pemeriksaan | Status | Keterangan |
|---|---|---|
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** | Exit code `0`, `1593 modules transformed`, selesai `3.89s`, `MAP_COUNT=0`. Bundle utama: `main-Byh96HqJ.js` (`293.16 kB`) & `main-CWrmmEdo.css` (`290.77 kB`). |
| `C:\xampp\php\php.exe -d extension=sqlite3 vendor\bin\phpunit --no-coverage` | **SKIPPED** | `Access is denied` dari sandbox Windows terhadap `C:\xampp\php\php.exe`. |
| Verifikasi Browser Light & Dark (`http://localhost:8080`, `1440×900` & `360×800`) | **SKIPPED** | `PORT_8080_ACTIVE=False` dan tool browser tidak tersedia pada sesi ini. |
| Aset `public/brand/` & `public/favicon.*` | **PASS** | Utuh dan tidak diubah (`logo-mark-dark.svg`, `logo-mark-light.svg`, `favicon.svg`, `favicon-32x32.png`, `favicon.ico`). |

### Checklist Uji Manual di Browser Lokal
1. Hard refresh (`Ctrl+Shift+R`) pada `http://localhost:8080`.
2. Klik toggle **Mode Malam** di topbar (Dashboard, `/items/page`, `/reports/page`) dan halaman Login; refresh halaman untuk memastikan tema bertahan (`localStorage.getItem('mj_theme')`).
3. Periksa kontras badge stok menipis, chart tren 14 hari, flow bar, input/placeholder, modal, dan logo `.auth-brand-mobile` pada `360×800`, `375×812`, dan `1440×900` serta pastikan `document.documentElement.scrollWidth <= document.documentElement.clientWidth`.

---

## 5. Ringkasan `git --no-pager status --short`

- **Modified:** `app/Views/react/shell.php`, `public/favicon.ico`, `public/build/.vite/manifest.json` (beserta rotasi hash aset build Vite), `resources/ts/App.tsx`, `resources/ts/components/AppShell.tsx`, `resources/ts/lib/api.ts`, `resources/ts/main.tsx`, `resources/ts/pages/AuthPage.tsx`, `resources/ts/pages/DashboardPage.tsx`, `resources/ts/styles/app.css`, `resources/ts/styles/base.css`, `tests/feature/UiPagesTest.php`.
- **Untracked:** `docs/BRAND-IDENTITY-REPORT.md`, `docs/UI-SPACING-DARKMODE-REPORT.md`, `public/apple-touch-icon.png`, `public/brand/`, `public/favicon-32x32.png`, `public/favicon.svg`, `resources/ts/lib/theme.ts`.

---

## 6. Konfirmasi Kebersihan

- Tidak ada `git add`, `git commit`, maupun `git push` yang dijalankan.
- Tidak ada `npm install` paket baru, `npm audit fix`, maupun `composer update`.
- Tidak ada perubahan pada file backend PHP, `.env`, migrasi, skema database, logika otorisasi, maupun `app/Config/ContentSecurityPolicy.php`.
- Tidak ada inline `style` statis atau `<script>` inline baru (`SEC-09`).
- Aset `public/brand/` dan `public/favicon.*` tetap utuh.
