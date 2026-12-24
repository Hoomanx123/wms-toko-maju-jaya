# Laporan Perbaikan HTTP 500 Apache 2.4 (`mod_filter` pada `public/.htaccess`)

**Proyek:** Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7, MySQL/XAMPP)  
**Branch:** `exp/react-vite-security`  
**Tanggal:** 24 Desember 2026  
**Rujukan terkait:** [PERFORMANCE-OPTIMIZATION-REPORT.md](PERFORMANCE-OPTIMIZATION-REPORT.md)

---

## 1. Akar Penyebab & Dampak

- **Error:** `HTTP 500 Internal Server Error` dengan pesan Apache `Invalid command 'AddOutputFilterByType', perhaps misspelled or defined by a module not included in the server configuration`.
- **Penyebab teknis:** Pada Apache 2.4, direktif `AddOutputFilterByType` disediakan oleh modul **`mod_filter`**, bukan oleh `mod_deflate` maupun `mod_brotli`. Sebelumnya, kedua blok `<IfModule mod_deflate.c>` dan `<IfModule mod_brotli.c>` di `public/.htaccess` tidak dibungkus guard `<IfModule mod_filter.c>`.
- **Dampak di Apache XAMPP 2.4.58:** Ketika `mod_filter` tidak aktif pada konfigurasi `httpd.conf` (atau di shared hosting yang menonaktifkannya), seluruh request ke aplikasi gagal dengan HTTP `500` karena Apache menolak direktif `AddOutputFilterByType` saat mem-parse `public/.htaccess`.

---

## 2. Perubahan Sebelum vs Sesudah (`public/.htaccess`)

### Sebelum

```apache
<IfModule mod_deflate.c>
	<IfModule mod_setenvif.c>
		SetEnvIfNoCase Request_URI "\.(?:gif|jpe?g|png|webp|woff2|ico|zip|gz)$" no-gzip dont-vary
	</IfModule>
	AddOutputFilterByType DEFLATE text/html text/plain text/css application/javascript text/javascript application/json image/svg+xml
	<IfModule mod_headers.c>
		Header merge Vary Accept-Encoding
	</IfModule>
</IfModule>

<IfModule mod_brotli.c>
	<IfModule mod_setenvif.c>
		SetEnvIfNoCase Request_URI "\.(?:gif|jpe?g|png|webp|woff2|ico|zip|gz)$" no-brotli
	</IfModule>
	AddOutputFilterByType BROTLI_COMPRESS text/html text/plain text/css application/javascript text/javascript application/json image/svg+xml
</IfModule>
```

### Sesudah

```apache
<IfModule mod_filter.c>
	<IfModule mod_deflate.c>
		<IfModule mod_setenvif.c>
			SetEnvIfNoCase Request_URI "\.(?:gif|jpe?g|png|webp|woff2|ico|zip|gz)$" no-gzip dont-vary
		</IfModule>
		AddOutputFilterByType DEFLATE text/html text/plain text/css application/javascript text/javascript application/json image/svg+xml
		<IfModule mod_headers.c>
			Header merge Vary Accept-Encoding
		</IfModule>
	</IfModule>

	<IfModule mod_brotli.c>
		<IfModule mod_setenvif.c>
			SetEnvIfNoCase Request_URI "\.(?:gif|jpe?g|png|webp|woff2|ico|zip|gz)$" no-brotli
		</IfModule>
		AddOutputFilterByType BROTLI_COMPRESS text/html text/plain text/css application/javascript text/javascript application/json image/svg+xml
		<IfModule mod_headers.c>
			Header merge Vary Accept-Encoding
		</IfModule>
	</IfModule>
</IfModule>
```

**Yang tidak berubah:** `Options -Indexes`, `ServerSignature Off`, seluruh aturan `mod_rewrite.c` CodeIgniter (`index.php`), dan blok `Cache-Control` (`mod_headers.c` + `mod_setenvif.c`). Tidak ada perubahan pada `.env`, `ContentSecurityPolicy.php`, file PHP/TSX/CSS, maupun `public/build/`.

---

## 3. Hasil Verifikasi Aktual

| Pemeriksaan | Status | Detail Aktual |
|---|---|---|
| Guard `<IfModule mod_filter.c>` membungkus `mod_deflate.c` & `mod_brotli.c` | **PASS** | Diverifikasi pada `public/.htaccess` baris 67–87 |
| `Header merge Vary Accept-Encoding` pada kedua jalur kompresi | **PASS** | Keduanya dibungkus `<IfModule mod_headers.c>` |
| Pengecualian re-kompresi (`gif\|jpe?g\|png\|webp\|woff2\|ico\|zip\|gz`) | **PASS** | `no-gzip dont-vary` (`mod_deflate`) & `no-brotli` (`mod_brotli`) tetap aktif |
| `C:\xampp\apache\bin\httpd.exe -M` | **SKIPPED** | `Access is denied` (`UnauthorizedAccessException`) di sandbox |
| Uji HTTP `curl.exe` ke Apache XAMPP lokal | **SKIPPED** | Server Apache lokal tidak dapat diakses dari dalam sandbox |

---

## 4. Panduan Verifikasi Manual di Lokal (XAMPP)

### 1. Cek modul yang dimuat Apache
```powershell
C:\xampp\apache\bin\httpd.exe -M | Select-String "filter|deflate|brotli|headers|setenvif|rewrite"
```

- Jika `filter_module` belum tampil namun Anda ingin kompresi gzip/brotli aktif di XAMPP, buka `C:\xampp\apache\conf\httpd.conf`, aktifkan baris berikut (hapus `#` di depan), lalu restart Apache:
  ```apache
  LoadModule filter_module modules/mod_filter.so
  LoadModule deflate_module modules/mod_deflate.so
  LoadModule headers_module modules/mod_headers.so
  ```
- Jika `filter_module` tetap dimatikan, aplikasi **tetap berjalan normal tanpa HTTP 500** (kompresi dilewati dengan aman oleh `<IfModule mod_filter.c>`).

### 2. Uji response header dengan `curl.exe`
```powershell
# Halaman HTML (tidak boleh 500, tidak boleh immutable)
curl.exe -sI -H "Accept-Encoding: gzip, br" http://localhost:8080/login

# Aset build ber-hash (cek Cache-Control immutable & Content-Encoding bila mod_filter aktif)
curl.exe -sI -H "Accept-Encoding: gzip, br" http://localhost:8080/build/assets/main-Dqk3vKw4.css
```

---

## 5. Catatan `git --no-pager status --short`

Perubahan dari tugas ini:
- `M public/.htaccess`
- `?? docs/HTACCESS-MOD-FILTER-FIX-REPORT.md`
- `?? docs/PERFORMANCE-OPTIMIZATION-REPORT.md` (diperbarui bagian rujukan)

*(Tidak ada `git add`, `git commit`, `git push`, `npm install`, `npm audit fix`, maupun `composer update`. File lain di working tree berasal dari tugas sebelumnya dan dibiarkan utuh.)*
