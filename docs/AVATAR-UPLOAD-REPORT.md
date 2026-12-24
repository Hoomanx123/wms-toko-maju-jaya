# Laporan Implementasi: Upload & Hapus Foto Profil (Avatar)

**Proyek:** Manajemen Gudang Toko Maju Jaya (React 19 + Vite 6, CodeIgniter 4.7.7, MySQL/XAMPP)  
**Branch:** `exp/react-vite-security`  
**Penyimpanan:** `writable/uploads/avatars/` (di luar `public/`)

---

## 1. Skema Migrasi Database

File migrasi baru: `app/Database/Migrations/2026-12-24-000001_AddAvatarPathToUsers.php`

- **`up()`**: Menambahkan kolom nullable `avatar_path VARCHAR(255) DEFAULT NULL` pada tabel `users` (posisi `AFTER role` pada MySQLi; aman di SQLite3 dan idempoten via `fieldExists()`).
- **`down()`**: Menghapus kolom `avatar_path` bila ada.
- **Proteksi mass assignment**: Kolom `avatar_path` sengaja **tidak** dimasukkan ke `UserModel::$allowedFields`. Perubahan hanya dilakukan lewat `UserModel::setAvatarPath(int $id, ?string $filename)`.
- **Privasi path**: `UserModel::findPublic()` dan `listPaged()` memetakan `avatar_path` menjadi `avatar_url` same-origin lalu menghapus field `avatar_path` sebelum dikirim ke klien.

---

## 2. Daftar Endpoint API

Seluruh endpoint berada di balik grup filter `auth` (`app/Config/Routes.php`) dan selalu terikat ke `session('user_id')` (tidak menerima `user_id` dari body/query).

| Method | Route | Handler | CSRF | Keterangan |
|---|---|---|---|---|
| `GET` | `/profile/avatar` | `Auth::avatar` | Tidak | Mengirim file avatar milik user login (`Content-Type` aktual, `X-Content-Type-Options: nosniff`, `Cache-Control: private, max-age=3600`). Mengembalikan `404` bila kosong/tidak ditemukan. |
| `POST` | `/profile/avatar` | `Auth::uploadAvatar` | Wajib | Menerima `multipart/form-data` field `avatar` (JPG/PNG/WebP, maks. 2 MB), mengganti & menghapus file lama secara aman, mengembalikan objek `user` terbaru dengan `avatar_url`. |
| `DELETE` | `/profile/avatar` | `Auth::deleteAvatar` | Wajib | Menghapus file avatar di `writable/uploads/avatars/` dan mengosongkan `users.avatar_path`. |

### Contoh Respons Sukses (`POST /profile/avatar` & `DELETE /profile/avatar`)

```json
{
  "status": "success",
  "message": "Foto profil berhasil diperbarui.",
  "data": {
    "user": {
      "id": 2,
      "name": "Staff Gudang",
      "email": "staff@majujaya.test",
      "role": "staff",
      "created_at": "2026-12-24 03:00:00",
      "updated_at": "2026-12-24 03:40:00",
      "avatar_url": "http://localhost:8080/profile/avatar?v=a1b2c3d4e5f6"
    }
  }
}
```

Untuk `DELETE`, `avatar_url` bernilai `null`.

### Contoh Respons Error (`422`)

```json
{
  "status": "error",
  "message": "Format foto harus JPG, PNG, atau WebP.",
  "errors": {
    "avatar": "Format foto harus JPG, PNG, atau WebP."
  }
}
```

---

## 3. Alur Validasi, Re-Encode & Penyimpanan

Dikelola terpusat oleh `app/Libraries/AvatarService.php`:

1. **Validasi dasar upload**: Menolak `UPLOAD_ERR_INI_SIZE`/`UPLOAD_ERR_FORM_SIZE`, file kosong, error upload, dan ukuran `> 2.097.152` byte (2 MB).
2. **Validasi MIME & isi gambar aktual**:
   - `finfo(FILEINFO_MIME_TYPE)` wajib berada pada allowlist: `image/jpeg` (`jpg`), `image/png` (`png`), `image/webp` (`webp`).
   - `getimagesize()` wajib valid, memiliki MIME yang sama dengan `finfo`, serta dimensi `1..4096 × 1..4096` (maks. `16.777.216` piksel untuk mencegah *image bomb*).
3. **Nama file acak**: `bin2hex(random_bytes(16)) . '.' . $ext` (nama asli dari client diabaikan).
4. **Re-encode GD (opsional)**:
   - Jika ekstensi PHP `gd` aktif dan fungsi create/save format tersedia, gambar di-re-encode (mempertahankan transparansi PNG/WebP, kualitas `88` untuk JPEG/WebP, kompresi `6` untuk PNG) guna membersihkan metadata EXIF dan payload polyglot.
   - Jika `gd` tidak aktif, file tervalidasi dipindahkan langsung dan status `reencoded: false` dicatat pada audit log `auth.avatar.updated`.
   - **Status `gd` di lingkungan audit**: `SKIPPED` — eksekusi `C:\xampp\php\php.exe` diblokir oleh sandbox (`Access is denied`). Verifikasi manual via perintah di Bagian 6.
5. **Penyimpanan & isolasi**:
   - Disimpan di `writable/uploads/avatars/` (permission folder `0750`, file `0640`).
   - Dilengkapi `.htaccess` (`Require all denied` / `Deny from all`) dan `index.html` kosong sebagai pertahanan berlapis bersama `writable/.htaccess`.
   - Sudah terabaikan Git melalui aturan `/writable/uploads/*` pada `.gitignore`.

---

## 4. Proteksi Keamanan

- **CSP (`img-src 'self' data:`)**: `app/Config/ContentSecurityPolicy.php` **tidak dilonggarkan**. Preview lokal sebelum upload di `ProfilePage.tsx` memakai `FileReader.readAsDataURL()` (bukan `URL.createObjectURL()` karena `blob:` diblokir CSP). Foto tersimpan selalu dimuat dari `avatar_url` same-origin.
- **Anti-IDOR**: Endpoint `GET`/`POST`/`DELETE /profile/avatar` selalu memakai `$this->currentUserId()`.
- **Anti Path Traversal**: `AvatarService::resolveSafePath()` menolak null byte, memverifikasi `basename($name) === $name`, mencocokkan regex `/^[a-f0-9]{32}\.(jpg|png|webp)$/`, dan memastikan `realpath()` berada tepat di dalam direktori avatar.
- **CSRF pada `FormData` & `DELETE`**: `resources/ts/lib/api.ts` mengirim header `X-CSRF-TOKEN` untuk semua metode non-`GET`/`HEAD` dan membiarkan browser menentukan boundary `multipart/form-data` saat body adalah `FormData`.
- **Audit Log**: Perubahan tercatat di `security_audit_logs` sebagai `auth.avatar.updated` (metadata `mime`, `reencoded`) dan `auth.avatar.deleted` tanpa menyimpan path file maupun secret.
- **Cache-busting & fallback**: Parameter `?v=<sha256(filename)[0:12]>` berubah otomatis setiap upload baru; `<img>` memiliki handler `onError` untuk fallback ke huruf inisial.
- **Anti inline `style` (`SEC-09`)**: Ukuran avatar besar di **Profil Saya** (`76px × 76px`, `object-fit: cover`) dan styling kompak topbar/sidebar diatur lewat class CSS di `resources/ts/styles/app.css`.

---

## 5. Daftar File Baru & Diubah

- **Baru:**
  - `app/Database/Migrations/2026-12-24-000001_AddAvatarPathToUsers.php`
  - `app/Libraries/AvatarService.php`
  - `tests/feature/AvatarTest.php`
  - `docs/AVATAR-UPLOAD-REPORT.md`
- **Diubah:**
  - `app/Models/UserModel.php`
  - `app/Controllers/Auth.php`
  - `app/Config/Routes.php`
  - `app/Views/react/shell.php`
  - `resources/ts/types.ts`
  - `resources/ts/components/AppShell.tsx`
  - `resources/ts/pages/ProfilePage.tsx`
  - `resources/ts/styles/app.css`
  - `tests/feature/FiltersTest.php`

---

## 6. Panduan Debug & Troubleshooting

- **Cek ekstensi `gd` aktif di PHP/XAMPP:**
  ```powershell
  C:\xampp\php\php.exe -r "var_dump(extension_loaded('gd'), function_exists('imagecreatefromwebp'));"
  ```
- **Foto sudah diunggah tetapi muncul `404` / fallback inisial:**
  - Pastikan migrasi sudah dijalankan (`spark migrate`).
  - Pastikan file benar-benar ada di `writable/uploads/avatars/<nama-hash>.(jpg|png|webp)` dan dapat dibaca oleh user proses web server/Apache.
  - Periksa kolom `users.avatar_path` — pastikan hanya nama file 32-hex + ekstensi (bukan path absolut).
- **Upload selalu gagal `422` pada file besar meski di bawah 2 MB:**
  - Cek `upload_max_filesize` dan `post_max_size` pada `C:\xampp\php\php.ini` (disarankan minimal `4M` / `8M`).
- **Foto lama masih tampil setelah ganti foto:**
  - Pastikan respons `POST /profile/avatar` mengembalikan `avatar_url` dengan query `?v=` baru dan DevTools Network tidak menampilkan kesalahan `403` CSRF.
- **Permission folder Windows/XAMPP:**
  - `writable/uploads/avatars/` dibuat otomatis saat upload pertama. Jika terjadi error pembuatan folder, buat manual dan pastikan writable oleh service PHP/Apache.

---

## 7. Checklist & Status Pengujian

| Item Uji | Status |
|---|---|
| `npm run build` (`tsc --noEmit && vite build`) | **PASS** (1595 modules, 3.91s, `0` file `.map`) |
| `php -l` file PHP baru/diubah | **SKIPPED** (`C:\xampp\php\php.exe` diblokir sandbox) |
| PHPUnit (`AvatarTest`, `FiltersTest`) | **SKIPPED** (`C:\xampp\php\php.exe` diblokir sandbox) |
| Upload valid PNG/JPEG/WebP & simpan di `writable/uploads/avatars/` | Tercakup di `tests/feature/AvatarTest.php` (jalankan lokal) |
| Tolak MIME palsu (PHP renamed `.png`) & ukuran > 2 MB | Tercakup di `tests/feature/AvatarTest.php` |
| Tolak guest (`401`) & path traversal (`../`, null byte, `.php`) | Tercakup di `tests/feature/FiltersTest.php` & `AvatarTest.php` |
| `GET` kosong `404`, ada `200` + `X-Content-Type-Options: nosniff` | Tercakup di `tests/feature/AvatarTest.php` |
| `DELETE` menghapus file & mengosongkan `users.avatar_path` | Tercakup di `tests/feature/AvatarTest.php` |
| Verifikasi visual browser (Light/Dark Mode, `360×800`, sync topbar/sidebar/profil) | Jalankan manual setelah `spark migrate` |
