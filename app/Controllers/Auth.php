<?php

namespace App\Controllers;

use App\Libraries\AvatarService;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Autentikasi (Backend 1): Login, Register, Logout, profil sendiri, token CSRF.
 *
 * Session berisi `user_id` dan `role` (kontrak dengan ApiController milik Backend 2).
 *
 * Keputusan keamanan:
 *  - Register SELALU membuat role `staff`. Role dari input diabaikan (mencegah privilege escalation).
 *  - Login memberi pesan sama untuk email salah dan password salah, dan tetap menjalankan
 *    password_verify() pada hash palsu bila email tidak ada (waktu respons seragam).
 *  - Percobaan login dibatasi (Throttler) per kombinasi IP+email dan per IP.
 *  - session()->regenerate() setelah login berhasil (mencegah session fixation).
 */
class Auth extends ApiController
{
    /**
     * Hash bcrypt untuk menyeragamkan waktu bila email tidak ditemukan.
     * Menggunakan cost 10 sesuai default PASSWORD_DEFAULT PHP 8.2/8.3.
     * Catatan: bila runtime produksi naik ke PHP 8.4+ (default cost 12),
     * perbarui hash dummy ini agar tetap seimbang dengan cost default runtime.
     */
    private const DUMMY_HASH = '$2y$10$ryw5D2deoPqmzSALKanR9Ox7jZXpRztWzWtyVOV/yovbRduExnJPy';

    private const LOGIN_PER_EMAIL    = 5;   // percobaan per menit untuk satu IP + email
    private const LOGIN_PER_IP       = 30;  // percobaan per menit untuk satu IP
    private const REGISTER_PER_IP    = 10;  // pendaftaran per jam untuk satu IP
    private const PASSWORD_PER_USER  = 5;   // percobaan ubah password per menit per user + IP
    private const AVATAR_PER_USER    = 10;  // aksi upload/hapus avatar per menit per user + IP

    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    /** POST login : email + password. */
    public function login(): ResponseInterface
    {
        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $email    = $this->text($input['email'] ?? null);
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        $email    = strtolower($email);

        if (! $this->validateData(['email' => $email, 'password' => $password], $this->users->loginRules())) {
            return $this->failure('Data login tidak valid.', 422, $this->validator->getErrors());
        }

        $ip       = $this->request->getIPAddress();
        $keyEmail = 'login_' . md5($ip . '|' . $email);
        $keyIp    = 'login_ip_' . md5($ip);
        $throttle = service('throttler');

        $okEmail = $throttle->check($keyEmail, self::LOGIN_PER_EMAIL, MINUTE);
        $okIp    = $throttle->check($keyIp, self::LOGIN_PER_IP, MINUTE);
        if (! $okEmail || ! $okIp) {
            $this->auditSecurity('auth.login.throttled', 'user', null, ['email' => $email], null);

            return $this->failure('Terlalu banyak percobaan login. Coba lagi beberapa saat lagi.', 429)
                ->setHeader('Retry-After', (string) max(1, $throttle->getTokenTime()));
        }

        $user  = $this->users->findByEmail($email);
        $valid = password_verify($password, $user['password'] ?? self::DUMMY_HASH) && $user !== null;

        if (! $valid) {
            $this->auditSecurity('auth.login.failed', 'user', $user['id'] ?? null, ['email' => $email], null);

            return $this->failure('Email atau password salah.', 401);
        }

        $throttle->remove($keyEmail);

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->users->update((int) $user['id'], ['password' => $password]);
        }

        $session = session();
        $session->regenerate(true);
        $session->set([
            self::SESSION_USER_ID => (int) $user['id'],
            self::SESSION_ROLE    => $user['role'],
            'name'                => $user['name'],
            'email'               => $user['email'],
            'session_version'     => (int) ($user['session_version'] ?? 1),
        ]);

        $this->auditSecurity('auth.login.success', 'user', (int) $user['id'], ['role' => $user['role']], (int) $user['id']);

        return $this->success(['user' => $this->users->findPublic((int) $user['id'])], 'Login berhasil.');
    }

    /** POST register : name, email, password, password_confirm (opsional). Role selalu staff. */
    public function register(): ResponseInterface
    {
        if (! $this->registrationOpen()) {
            return $this->failure('Pendaftaran akun sedang ditutup. Hubungi Admin.', 403);
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $throttle = service('throttler');
        if (! $throttle->check('register_' . md5($this->request->getIPAddress()), self::REGISTER_PER_IP, HOUR)) {
            $this->auditSecurity('auth.register.throttled', 'user', null, [], null);

            return $this->failure('Terlalu banyak pendaftaran dari alamat ini. Coba lagi nanti.', 429)
                ->setHeader('Retry-After', (string) max(1, $throttle->getTokenTime()));
        }

        // Whitelist field. Kunci `role` dari input TIDAK pernah dibaca.
        $data = [
            'name'             => $this->text($input['name'] ?? null),
            'email'            => strtolower($this->text($input['email'] ?? null)),
            'password'         => is_string($input['password'] ?? null) ? $input['password'] : '',
            'password_confirm' => is_string($input['password_confirm'] ?? null) ? $input['password_confirm'] : '',
            'role'             => 'staff',
        ];

        $this->users->setValidationRules($this->users->registerRules());

        try {
            $id = $this->users->insert($data);
        } catch (DatabaseException $e) {
            // Dua pendaftaran bersamaan lolos is_unique, lalu ditolak UNIQUE KEY di database.
            if ($this->users->findByEmail($data['email']) !== null) {
                return $this->failure('Data pendaftaran tidak valid.', 422, ['email' => 'Email sudah terdaftar.']);
            }

            throw $e;
        }

        if ($id === false) {
            $errors = $this->users->errors();

            // Di production DBDebug=false: UNIQUE KEY yang menolak insert tidak melempar exception.
            if ($errors === [] && $this->users->findByEmail($data['email']) !== null) {
                $errors = ['email' => 'Email sudah terdaftar.'];
            }

            return $this->failure('Data pendaftaran tidak valid.', 422, $errors);
        }

        $this->auditSecurity('auth.register.success', 'user', (int) $id, ['role' => 'staff', 'email' => $data['email']], (int) $id);

        return $this->success(['user' => $this->users->findPublic((int) $id)], 'Pendaftaran berhasil. Silakan login.', 201);
    }

    /** POST logout : hapus session. Aman dipanggil berulang. */
    public function logout(): ResponseInterface
    {
        $sessionUserId = session()->get(self::SESSION_USER_ID);
        $actorId       = ctype_digit((string) $sessionUserId) && (int) $sessionUserId > 0 ? (int) $sessionUserId : null;

        session()->destroy();

        if ($actorId !== null) {
            $this->auditSecurity('auth.logout', 'user', $actorId, [], $actorId);
        }

        return $this->success(null, 'Anda telah logout.');
    }

    /** GET me : profil pengguna yang sedang login (untuk topbar "Nama Pengguna [Admin]"). */
    public function me(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $user = $this->users->findPublic((int) $this->currentUserId());

        return $user ? $this->success(['user' => $user]) : $this->failure('Silakan login terlebih dahulu.', 401);
    }

    /** POST profile : perbarui nama pengguna yang sedang login. */
    public function updateProfile(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $name = $this->text($input['name'] ?? null);
        $this->users->setValidationRules($this->users->profileRules());

        $userId = $this->currentUserId();
        if ($this->users->update($userId, ['name' => $name]) === false) {
            return $this->failure('Data profil tidak valid.', 422, $this->users->errors());
        }

        session()->set('name', $name);
        $this->auditSecurity('auth.profile.updated', 'user', $userId, ['name' => $name], $userId);

        return $this->success(['user' => $this->users->findPublic($userId)], 'Profil berhasil diperbarui.');
    }

    /** POST profile/password : ganti password akun sendiri. */
    public function updatePassword(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $payload = [
            'current_password'     => is_string($input['current_password'] ?? null) ? $input['current_password'] : '',
            'new_password'         => is_string($input['new_password'] ?? null) ? $input['new_password'] : '',
            'new_password_confirm' => is_string($input['new_password_confirm'] ?? null) ? $input['new_password_confirm'] : '',
        ];

        if (! $this->validateData($payload, $this->users->passwordChangeRules())) {
            return $this->failure('Data password tidak valid.', 422, $this->validator->getErrors());
        }

        $userId      = $this->currentUserId();
        $throttle    = service('throttler');
        $passwordKey = 'pwd_' . $userId . '_' . md5($this->request->getIPAddress());
        if (! $throttle->check($passwordKey, self::PASSWORD_PER_USER, MINUTE)) {
            $this->auditSecurity('auth.password.throttled', 'user', $userId, [], $userId);

            return $this->failure('Terlalu banyak percobaan ubah password. Coba lagi beberapa saat lagi.', 429)
                ->setHeader('Retry-After', (string) max(1, $throttle->getTokenTime()));
        }

        $user = $this->users->find($userId);
        if ($user === null || ! password_verify($payload['current_password'], (string) $user['password'])) {
            $this->auditSecurity('auth.password.failed', 'user', $userId, [], $userId);

            return $this->failure('Password saat ini tidak sesuai.', 422, [
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        $throttle->remove($passwordKey);

        if ($this->users->update($userId, ['password' => $payload['new_password']]) === false) {
            return $this->failure('Password baru gagal disimpan.', 422, $this->users->errors());
        }

        $nextVersion = $this->users->bumpSessionVersion($userId);
        $session     = session();
        $session->set('session_version', $nextVersion);
        $session->regenerate(true);

        $this->auditSecurity('auth.password.changed', 'user', $userId, ['session_version' => $nextVersion], $userId);

        return $this->success(null, 'Password berhasil diperbarui.');
    }

    /** GET profile/avatar : kirim foto profil pengguna yang sedang login. */
    public function avatar(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $service  = new AvatarService();
        $stored   = $this->users->getAvatarPath($this->currentUserId());
        $realPath = $service->resolveSafePath($stored);

        if ($realPath === null) {
            return $this->failure('Foto profil tidak ditemukan.', 404);
        }

        $mime = $service->detectMime($realPath);
        if (! isset(AvatarService::ALLOWED_MIMES[$mime])) {
            return $this->failure('Foto profil tidak ditemukan.', 404);
        }

        $bytes = @file_get_contents($realPath);
        if ($bytes === false) {
            return $this->failure('Foto profil tidak ditemukan.', 404);
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) strlen($bytes))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody($bytes);
    }

    /** POST profile/avatar : unggah/ganti foto profil akun sendiri di writable/uploads/avatars/. */
    public function uploadAvatar(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $userId = $this->currentUserId();
        if ($limited = $this->checkAvatarThrottle($userId, 'upload')) {
            return $limited;
        }

        $file = $this->request->getFile('avatar');
        if ($file === null) {
            return $this->failure('File foto profil wajib dipilih.', 422, [
                'avatar' => 'File foto profil wajib dipilih.',
            ]);
        }

        $service = new AvatarService();
        $result  = $service->store($file);
        if (! $result['ok']) {
            $this->auditSecurity('auth.avatar.rejected', 'user', $userId, [
                'reason' => $result['message'],
            ], $userId);

            return $this->failure($result['message'], 422, [
                'avatar' => $result['message'],
            ]);
        }

        $oldPath = $this->users->getAvatarPath($userId);

        if (! $this->users->setAvatarPath($userId, $result['filename'])) {
            $service->delete($result['filename']);

            return $this->failure('Foto profil gagal disimpan ke database.', 500);
        }

        if ($oldPath !== null && $oldPath !== $result['filename']) {
            $service->delete($oldPath);
        }

        $this->auditSecurity('auth.avatar.updated', 'user', $userId, [
            'mime'      => $result['mime'],
            'reencoded' => $result['reencoded'],
        ], $userId);

        return $this->success(['user' => $this->users->findPublic($userId)], 'Foto profil berhasil diperbarui.');
    }

    /** DELETE profile/avatar : hapus foto profil akun sendiri. */
    public function deleteAvatar(): ResponseInterface
    {
        if ($denied = $this->guard()) {
            return $denied;
        }

        $userId = $this->currentUserId();
        if ($limited = $this->checkAvatarThrottle($userId, 'delete')) {
            return $limited;
        }

        $oldPath = $this->users->getAvatarPath($userId);

        if (! $this->users->setAvatarPath($userId, null)) {
            return $this->failure('Foto profil gagal dihapus.', 500);
        }

        if ($oldPath !== null) {
            (new AvatarService())->delete($oldPath);
            $this->auditSecurity('auth.avatar.deleted', 'user', $userId, [], $userId);
        }

        return $this->success(['user' => $this->users->findPublic($userId)], 'Foto profil berhasil dihapus.');
    }

    /** GET csrf : token untuk request POST dari JavaScript (header X-CSRF-TOKEN) atau field form. */
    public function csrf(): ResponseInterface
    {
        return $this->success([
            'token'  => csrf_hash(),
            'header' => csrf_header(),
            'field'  => csrf_token(),
        ]);
    }

    private function registrationOpen(): bool
    {
        // Fail-closed: registrasi publik tertutup kecuali diaktifkan eksplisit via .env
        $flag = filter_var(env('auth.allowRegistration', false), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $flag ?? false;
    }

    private function checkAvatarThrottle(int $userId, string $action): ?ResponseInterface
    {
        $throttle = service('throttler');
        $key      = 'avatar_' . $userId . '_' . md5($this->request->getIPAddress());
        if (! $throttle->check($key, self::AVATAR_PER_USER, MINUTE)) {
            $this->auditSecurity('auth.avatar.throttled', 'user', $userId, ['operation' => $action], $userId);

            return $this->failure('Terlalu banyak permintaan foto profil. Coba lagi beberapa saat lagi.', 429)
                ->setHeader('Retry-After', (string) max(1, $throttle->getTokenTime()));
        }

        return null;
    }

    /** Nilai teks aman: bukan string (misalnya array dari input nakal) menjadi string kosong. */
    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
