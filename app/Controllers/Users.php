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

        return $user ? $this->success($user) : $this->failure('Pengguna tidak ditemukan.', 404);
    }

    /** POST users/(id)/role : ubah role (field `role` = admin atau staff). */
    public function updateRole(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        if ($this->users->findPublic($id) === null) {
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

        return $this->success($this->users->findPublic($id), 'Role pengguna berhasil diubah.');
    }

    /** POST users/(id)/delete : hapus pengguna, ditolak bila sudah mencatat transaksi stok. */
    public function delete(int $id): ResponseInterface
    {
        if ($denied = $this->guard('admin')) {
            return $denied;
        }

        if ($this->users->findPublic($id) === null) {
            return $this->failure('Pengguna tidak ditemukan.', 404);
        }

        if ($id === $this->currentUserId()) {
            return $this->failure('Anda tidak dapat menghapus akun sendiri.', 403);
        }

        $message = 'Pengguna tidak dapat dihapus karena sudah tercatat pada transaksi stok.';

        if ($this->users->hasTransactions($id)) {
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

        return $this->success(null, 'Pengguna berhasil dihapus.');
    }
}
