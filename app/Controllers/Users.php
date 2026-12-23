<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Kelola Pengguna dan Role (UC-01b, Tabel 1.1 proposal: khusus Admin).
 *
 * Dua aturan menjaga agar sistem tidak kehilangan Admin:
 *  - Admin tidak dapat mengubah role atau menghapus akunnya sendiri.
 *  - Karena yang bertindak selalu seorang Admin dan target bukan dirinya,
 *    minimal satu Admin (si pelaku) selalu tersisa.
 */
class Users extends ApiController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    /** GET users?q=&role=&page= : daftar pengguna (tanpa password). */
    public function index(): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        return $this->success($this->users->listPaged([
            'q'    => $this->request->getGet('q'),
            'role' => $this->request->getGet('role'),
            'page' => $this->request->getGet('page'),
        ]));
    }

    /** GET users/(id) : detail pengguna. */
    public function show(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $user = $this->users->findPublic($id);

        return $user ? $this->success(['user' => $user]) : $this->failure('Pengguna tidak ditemukan.', 404);
    }

    /** POST users : tambah pengguna baru (khusus Admin). */
    public function create(): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $data = [
            'name'             => is_string($input['name'] ?? null) ? trim($input['name']) : '',
            'email'            => is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '',
            'password'         => is_string($input['password'] ?? null) ? $input['password'] : '',
            'password_confirm' => is_string($input['password_confirm'] ?? null) ? $input['password_confirm'] : (is_string($input['password'] ?? null) ? $input['password'] : ''),
            'role'             => is_string($input['role'] ?? null) ? $input['role'] : '',
        ];

        $this->users->setValidationRules($this->users->adminCreateRules());

        try {
            $id = $this->users->insert($data);
        } catch (DatabaseException) {
            if ($this->users->findByEmail($data['email']) !== null) {
                return $this->failure('Data pengguna tidak valid.', 422, ['email' => 'Email sudah terdaftar.']);
            }

            return $this->failure('Data pengguna bentrok.', 409);
        }

        if ($id === false) {
            $errors = $this->users->errors();
            if ($errors === [] && $this->users->findByEmail($data['email']) !== null) {
                $errors = ['email' => 'Email sudah terdaftar.'];
            }

            return $this->failure('Data pengguna tidak valid.', 422, $errors);
        }

        $created = $this->users->findPublic((int) $id);
        $this->auditSecurity('user.created', 'user', (int) $id, [
            'email' => $data['email'],
            'role'  => $data['role'],
        ]);

        return $this->success(['user' => $created], 'Pengguna baru berhasil ditambahkan.', 201);
    }

    /** POST users/(id)/role : ubah role (field `role` = admin atau staff). */
    public function updateRole(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $target = $this->users->findPublic($id);
        if ($target === null) {
            return $this->failure('Pengguna tidak ditemukan.', 404);
        }

        if ($id === $this->currentUserId()) {
            return $this->failure('Anda tidak dapat mengubah role akun sendiri.', 403);
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $role = is_string($input['role'] ?? null) ? $input['role'] : null;

        $this->users->setValidationRules($this->users->roleRules());

        if ($this->users->update($id, ['role' => $role]) === false) {
            return $this->failure('Role tidak valid.', 422, $this->users->errors());
        }

        $this->auditSecurity('user.role_updated', 'user', $id, [
            'old_role' => $target['role'] ?? null,
            'new_role' => $role,
        ]);

        return $this->success(['user' => $this->users->findPublic($id)], 'Role pengguna berhasil diubah.');
    }

    /** POST users/(id)/reset-password : Admin mereset password pengguna lain. */
    public function resetPassword(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $target = $this->users->findPublic($id);
        if ($target === null) {
            return $this->failure('Pengguna tidak ditemukan.', 404);
        }

        $input = $this->input();
        if ($input === null) {
            return $this->failure('Format data tidak valid.', 400);
        }

        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        $this->users->setValidationRules($this->users->adminResetPasswordRules());

        if ($this->users->update($id, ['password' => $password]) === false) {
            return $this->failure('Password tidak valid.', 422, $this->users->errors());
        }

        $nextVersion = $this->users->bumpSessionVersion($id);
        $this->auditSecurity('user.password_reset', 'user', $id, [
            'email'           => $target['email'] ?? null,
            'session_version' => $nextVersion,
        ]);

        return $this->success(null, 'Password pengguna berhasil direset.');
    }

    /** POST users/(id)/delete : hapus pengguna, ditolak bila sudah mencatat transaksi/audit. */
    public function delete(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        $target = $this->users->findPublic($id);
        if ($target === null) {
            return $this->failure('Pengguna tidak ditemukan.', 404);
        }

        if ($id === $this->currentUserId()) {
            return $this->failure('Anda tidak dapat menghapus akun sendiri.', 403);
        }

        $message = 'Pengguna tidak dapat dihapus karena sudah tercatat pada riwayat stok atau audit.';

        if ($this->users->hasTransactions($id) || $this->users->hasAuditLogs($id)) {
            return $this->failure($message, 409);
        }

        // Di production DBDebug=false: pelanggaran FK mengembalikan false, bukan melempar exception.
        try {
            $deleted = $this->users->delete($id);
        } catch (DatabaseException) {
            $deleted = false;
        }

        if ($deleted === false) {
            return $this->failure($message, 409);
        }

        $this->auditSecurity('user.deleted', 'user', $id, [
            'email' => $target['email'] ?? null,
            'role'  => $target['role'] ?? null,
        ]);

        return $this->success(null, 'Pengguna berhasil dihapus.');
    }
}
