<?php

namespace App\Controllers;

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
    /** Hash bcrypt (cost sama dengan PASSWORD_DEFAULT) untuk menyeragamkan waktu bila email tidak ditemukan. */
    private const DUMMY_HASH = '$2y$10$ryw5D2deoPqmzSALKanR9Ox7jZXpRztWzWtyVOV/yovbRduExnJPy';

    private const LOGIN_PER_EMAIL = 5;   // percobaan per menit untuk satu IP + email
    private const LOGIN_PER_IP    = 30;  // percobaan per menit untuk satu IP
    private const REGISTER_PER_IP = 10;  // pendaftaran per jam untuk satu IP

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

        if (! $throttle->check($keyEmail, self::LOGIN_PER_EMAIL, MINUTE) || ! $throttle->check($keyIp, self::LOGIN_PER_IP, MINUTE)) {
            return $this->failure('Terlalu banyak percobaan login. Coba lagi beberapa saat lagi.', 429)
                ->setHeader('Retry-After', (string) max(1, $throttle->getTokenTime()));
        }

        $user  = $this->users->findByEmail($email);
        $valid = password_verify($password, $user['password'] ?? self::DUMMY_HASH) && $user !== null;

        if (! $valid) {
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
        ]);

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
            return $this->failure('Terlalu banyak pendaftaran dari alamat ini. Coba lagi nanti.', 429);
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

        return $this->success(['user' => $this->users->findPublic((int) $id)], 'Pendaftaran berhasil. Silakan login.', 201);
    }

    /** POST logout : hapus session. Aman dipanggil berulang. */
    public function logout(): ResponseInterface
    {
        session()->destroy();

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
        $flag = filter_var(env('auth.allowRegistration', true), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $flag ?? true;
    }

    /** Nilai teks aman: bukan string (misalnya array dari input nakal) menjadi string kosong. */
    private function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
