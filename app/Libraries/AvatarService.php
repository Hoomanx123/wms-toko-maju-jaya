<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;
use finfo;
use RuntimeException;

/**
 * Mengelola validasi, re-encode opsional (GD), penyimpanan di luar web root
 * (writable/uploads/avatars/), dan penghapusan aman foto profil pengguna.
 */
class AvatarService
{
    public const MAX_BYTES     = 2097152; // 2 MB
    public const MAX_DIMENSION = 4096;
    public const MAX_PIXELS    = 16777216; // 4096 x 4096

    /** @var array<string, string> */
    public const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private string $baseDir;

    public function __construct(?string $baseDir = null)
    {
        $this->baseDir = rtrim($baseDir ?? (WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'avatars'), "\\/");
    }

    public function getBaseDir(): string
    {
        return $this->baseDir;
    }

    public static function buildUrl(?string $storedName): ?string
    {
        if (! is_string($storedName) || $storedName === '') {
            return null;
        }

        if (basename($storedName) !== $storedName) {
            return null;
        }

        $version = substr(hash('sha256', $storedName), 0, 12);

        return site_url('profile/avatar') . '?v=' . rawurlencode($version);
    }

    /**
     * @return array{ok:true,filename:string,mime:string,reencoded:bool}|array{ok:false,message:string}
     */
    public function store(UploadedFile $file): array
    {
        $errorCode = $file->getError();
        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'message' => 'Ukuran foto profil maksimal 2 MB.'];
        }

        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'message' => 'File foto profil wajib dipilih.'];
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return ['ok' => false, 'message' => 'File foto profil gagal diunggah.'];
        }

        return $this->processAndSave(
            $file->getTempName(),
            (int) $file->getSize(),
            fn (string $dir, string $filename) => $file->move($dir, $filename)
        );
    }

    /**
     * Jalur utilitas untuk pengujian/CLI dengan file lokal tanpa HTTP upload SAPI.
     *
     * @return array{ok:true,filename:string,mime:string,reencoded:bool}|array{ok:false,message:string}
     */
    public function storeLocalFile(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            return ['ok' => false, 'message' => 'File foto profil tidak dapat dibaca.'];
        }

        $size = (int) filesize($path);

        return $this->processAndSave(
            $path,
            $size,
            static function (string $dir, string $filename) use ($path): bool {
                return copy($path, $dir . DIRECTORY_SEPARATOR . $filename);
            }
        );
    }

    /**
     * Pastikan path hasil resolve selalu berada tepat di dalam direktori avatar (cegah path traversal).
     */
    public function resolveSafePath(?string $storedName): ?string
    {
        if (! is_string($storedName) || $storedName === '') {
            return null;
        }

        if (str_contains($storedName, "\0") || basename($storedName) !== $storedName) {
            return null;
        }

        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $storedName) !== 1) {
            return null;
        }

        $realDir = realpath($this->baseDir);
        if ($realDir === false) {
            return null;
        }

        $realFile = realpath($realDir . DIRECTORY_SEPARATOR . $storedName);
        if ($realFile === false || ! is_file($realFile)) {
            return null;
        }

        $prefix = rtrim($realDir, "\\/") . DIRECTORY_SEPARATOR;
        if (! str_starts_with($realFile, $prefix)) {
            return null;
        }

        return $realFile;
    }

    public function delete(?string $storedName): void
    {
        $realFile = $this->resolveSafePath($storedName);
        if ($realFile !== null) {
            @unlink($realFile);
        }
    }

    public function detectMime(string $path): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($path);

        return is_string($mime) ? strtolower($mime) : '';
    }

    /**
     * @param callable(string,string):bool $fallbackMover
     * @return array{ok:true,filename:string,mime:string,reencoded:bool}|array{ok:false,message:string}
     */
    private function processAndSave(string $tempPath, int $size, callable $fallbackMover): array
    {
        if ($size <= 0) {
            return ['ok' => false, 'message' => 'File foto profil kosong atau rusak.'];
        }

        if ($size > self::MAX_BYTES) {
            return ['ok' => false, 'message' => 'Ukuran foto profil maksimal 2 MB.'];
        }

        $mime = $this->detectMime($tempPath);
        if (! isset(self::ALLOWED_MIMES[$mime])) {
            return ['ok' => false, 'message' => 'Format foto harus JPG, PNG, atau WebP.'];
        }

        $imageInfo = @getimagesize($tempPath);
        if (! is_array($imageInfo)) {
            return ['ok' => false, 'message' => 'Isi file bukan gambar yang valid.'];
        }

        $width    = (int) ($imageInfo[0] ?? 0);
        $height   = (int) ($imageInfo[1] ?? 0);
        $infoMime = strtolower((string) ($imageInfo['mime'] ?? ''));

        if ($infoMime !== $mime) {
            return ['ok' => false, 'message' => 'Tipe isi gambar tidak sesuai dengan format file.'];
        }

        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION || ($width * $height) > self::MAX_PIXELS) {
            return ['ok' => false, 'message' => 'Dimensi gambar terlalu besar (maksimal 4096×4096 piksel).'];
        }

        try {
            $this->ensureDirectory();
        } catch (RuntimeException) {
            return ['ok' => false, 'message' => 'Folder penyimpanan foto profil tidak dapat dibuat.'];
        }

        $ext      = self::ALLOWED_MIMES[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $this->baseDir . DIRECTORY_SEPARATOR . $filename;

        $reencoded = $this->reencodeWithGd($tempPath, $destPath, $mime);
        if (! $reencoded) {
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') {
                @unlink($destPath);

                return ['ok' => false, 'message' => 'Pemrosesan keamanan foto profil gagal. Pastikan ekstensi GD aktif dan file valid.'];
            }

            try {
                $moved = $fallbackMover($this->baseDir, $filename);
            } catch (\Throwable) {
                $moved = false;
            }

            if (! $moved || ! is_file($destPath)) {
                return ['ok' => false, 'message' => 'Foto profil gagal disimpan ke server.'];
            }
        }

        @chmod($destPath, 0640);

        return [
            'ok'        => true,
            'filename'  => $filename,
            'mime'      => $mime,
            'reencoded' => $reencoded,
        ];
    }

    /**
     * Re-encode gambar lewat GD untuk menghapus metadata EXIF dan potensi payload polyglot.
     */
    private function reencodeWithGd(string $sourcePath, string $destPath, string $mime): bool
    {
        if (! extension_loaded('gd')) {
            return false;
        }

        $image = match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') && function_exists('imagejpeg')
                ? @imagecreatefromjpeg($sourcePath)
                : false,
            'image/png' => function_exists('imagecreatefrompng') && function_exists('imagepng')
                ? @imagecreatefrompng($sourcePath)
                : false,
            'image/webp' => function_exists('imagecreatefromwebp') && function_exists('imagewebp')
                ? @imagecreatefromwebp($sourcePath)
                : false,
            default => false,
        };

        if ($image === false) {
            return false;
        }

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        $saved = match ($mime) {
            'image/jpeg' => @imagejpeg($image, $destPath, 88),
            'image/png'  => @imagepng($image, $destPath, 6),
            'image/webp' => @imagewebp($image, $destPath, 88),
            default      => false,
        };

        unset($image);

        return $saved && is_file($destPath) && filesize($destPath) > 0;
    }

    private function ensureDirectory(): void
    {
        if (! is_dir($this->baseDir) && ! @mkdir($this->baseDir, 0750, true) && ! is_dir($this->baseDir)) {
            throw new RuntimeException('Gagal membuat direktori avatar.');
        }

        $htaccess = $this->baseDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (! is_file($htaccess)) {
            @file_put_contents(
                $htaccess,
                "<IfModule authz_core_module>\n\tRequire all denied\n</IfModule>\n<IfModule !authz_core_module>\n\tDeny from all\n</IfModule>\n"
            );
        }

        $indexFile = $this->baseDir . DIRECTORY_SEPARATOR . 'index.html';
        if (! is_file($indexFile)) {
            @file_put_contents($indexFile, '');
        }
    }
}
