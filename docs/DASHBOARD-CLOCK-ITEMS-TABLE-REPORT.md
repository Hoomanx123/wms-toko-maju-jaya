# Laporan Jam Real-Time Dashboard & Perapian Tabel Data Barang

**Target:** Aplikasi Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7 API, MySQL/XAMPP)  
**Tanggal:** 2026-12-24  
**Cakupan:** Frontend TSX/CSS & build (`public/build/`). Tidak ada perubahan backend PHP, `.env`, migrasi, skema database, otorisasi, maupun `app/Config/ContentSecurityPolicy.php`.

---

## 1. Sapaan, Tanggal, dan Jam Real-Time (Dashboard)

### File Ditambah / Diubah
- [resources/ts/lib/clock.ts](../resources/ts/lib/clock.ts) *(baru)* — helper ringan berbasis `Intl.DateTimeFormat('id-ID', ...)` dengan zona waktu lokal perangkat pengguna (selaras dengan `Asia/Jakarta` di Indonesia Barat). Pemisah waktu dinormalisasi dari `.` ke `:` sehingga tampil rapi (mis. `Kamis, 24 Desember 2026 · 03:15 WIB`).
- [resources/ts/pages/DashboardPage.tsx](../resources/ts/pages/DashboardPage.tsx) — menggunakan `useState` + `useEffect` + `setInterval(1000)` dengan cleanup `clearInterval` saat unmount. State hanya diperbarui ketika kunci menit/jam/hari berubah (`formatMinuteKey`) sehingga ringan dan tetap berganti tepat pada pergantian menit/hari.

### Aturan Sapaan Bahasa Indonesia
Dipilih rentang paling natural untuk pengguna Indonesia:
- `00:00 – 03:59` → `Selamat malam` *(dini hari)*
- `04:00 – 10:59` → `Selamat pagi`
- `11:00 – 14:59` → `Selamat siang`
- `15:00 – 17:59` → `Selamat sore`
- `18:00 – 23:59` → `Selamat malam`

---

## 2. Perapian Tabel Data Barang

### File Diubah
- [resources/ts/pages/ItemsPage.tsx](../resources/ts/pages/ItemsPage.tsx) — menambahkan class `text-nowrap` pada sel kolom **KODE**, **KATEGORI**, **SATUAN**, **STOK**, **STOK MIN**, **HARGA BELI**, dan **HARGA JUAL** (**AKSI** sudah `text-nowrap`), tetap di dalam pembungkus `.table-responsive` (`overflow-x: auto`) agar mobile `360×800` / `375×812` tetap aman digeser tanpa horizontal overflow pada halaman.

### Class CSS yang Diperbarui ([resources/ts/styles/app.css](../resources/ts/styles/app.css))
| Selector | Perubahan |
|---|---|
| `.wms-code-chip` | `display: inline-flex; align-items: center; padding: var(--space-1) var(--space-2); line-height: 1.25; white-space: nowrap;` (`4px 8px`). |
| `.wms-cat-chip` | `display: inline-flex; align-items: center; padding: var(--space-1) var(--space-3); line-height: 1.25; white-space: nowrap;` (`4px 12px`, tinggi seragam 1 baris untuk `Kebutuhan Rumah`, `Alat Tulis`, `Sembako`, `Minuman`, dll.). |
| `.table-ui .pill` | `white-space: nowrap;` agar badge stok (`5 Menipis`, `0 Habis`) tetap 1 baris. |
| `.dash-clock` | `font-variant-numeric: tabular-nums;` agar teks tidak bergetar saat angka jam berubah. |
| `.dash-clock-time` | `color: var(--text-secondary); font-weight: 600; white-space: nowrap;` (adaptif di Light & Dark Mode). |

---

## 3. Hasil Verifikasi Aktual

| Pemeriksaan | Status | Keterangan |
|---|---|---|
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** | Exit code `0`, `1594 modules transformed`, selesai `3.82s`, `MAP_COUNT=0`. Bundle utama: `main-RLaqhMKd.js` (`293.80 kB`), `main-1QI0yO_u.css` (`291.06 kB`). |
| Cek Visual Browser (`1440×900`, `360×800`, `375×812`) | **SKIPPED** | Tidak dilakukan otomatis pada sesi ini; silakan hard refresh (`Ctrl+Shift+R`) di browser lokal untuk memverifikasi jam live, badge 1 baris, dan scroll tabel mobile. |

---

## 4. Ringkasan `git --no-pager status --short`

- **Baru / Diubah pada tahap ini:**
  - `M resources/ts/pages/DashboardPage.tsx`
  - `M resources/ts/pages/ItemsPage.tsx`
  - `M resources/ts/styles/app.css`
  - `?? resources/ts/lib/clock.ts`
  - `?? docs/DASHBOARD-CLOCK-ITEMS-TABLE-REPORT.md`
  - rotasi hash aset hasil build di `public/build/`
- *(Perubahan tahap sebelumnya di repo tetap utuh dan tidak di-stage.)*

---

## 5. Konfirmasi Kebersihan

- Tidak ada `git add`, `git commit`, maupun `git push` yang dijalankan.
- Tidak ada `npm install` paket baru, `npm audit fix`, maupun `composer update`.
- Tidak ada perubahan backend PHP, `.env`, migrasi, skema database, logika otorisasi, maupun `app/Config/ContentSecurityPolicy.php`.
- Tidak ada inline `style` statis baru (`SEC-09`).
