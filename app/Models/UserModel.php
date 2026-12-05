<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model tabel `users`. Tanggung jawab: akun, hash password, dan query pengguna.
 *
 * Aturan keamanan yang dijaga di sini:
 *  - password HANYA disimpan sebagai hash (callback beforeInsert/beforeUpdate),
 *  - kolom yang boleh dikirim ke klien dibatasi lewat PUBLIC_FIELDS (tanpa password).
 */
class UserModel extends Model
{
    public const ROLES         = ['admin', 'staff'];
    public const PER_PAGE      = 10;
    public const PUBLIC_FIELDS = 'id, name, email, role, created_at, updated_at';

    // bcrypt hanya memakai 72 byte pertama, sisanya diabaikan diam-diam
    public const PASSWORD_MAX = 72;
    public const PASSWORD_MIN = 8;

    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'email', 'password', 'role'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $beforeInsert = ['hashPassword'];
    protected $beforeUpdate = ['hashPassword'];

    // Semua rule wajib dicek, termasuk saat field tidak dikirim.
    protected $cleanValidationRules = false;

    /** Aturan Register. Role TIDAK ada di sini: role selalu ditentukan server. */
    public function registerRules(): array
    {
        $min = self::PASSWORD_MIN;
        $max = self::PASSWORD_MAX;

        return [
            'name' => [
                'label'  => 'Nama',
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required'   => 'Nama wajib diisi.',
                    'min_length' => 'Nama minimal 3 karakter.',
                    'max_length' => 'Nama maksimal 100 karakter.',
                ],
            ],
            'email' => [
                'label'  => 'Email',
                'rules'  => 'required|max_length[100]|valid_email|is_unique[users.email]',
                'errors' => [
                    'required'    => 'Email wajib diisi.',
                    'max_length'  => 'Email maksimal 100 karakter.',
                    'valid_email' => 'Format email tidak valid.',
                    'is_unique'   => 'Email sudah terdaftar.',
                ],
            ],
            'password' => [
                'label'  => 'Password',
                'rules'  => "required|min_length[{$min}]|max_length[{$max}]",
                'errors' => [
                    'required'   => 'Password wajib diisi.',
                    'min_length' => "Password minimal {$min} karakter.",
                    'max_length' => "Password maksimal {$max} karakter.",
                ],
            ],
            'password_confirm' => [
                'label'  => 'Konfirmasi password',
                'rules'  => 'permit_empty|matches[password]',
                'errors' => [
                    'matches' => 'Konfirmasi password tidak sama.',
                ],
            ],
        ];
    }

    /** Aturan Login: hanya bentuk input, bukan keberadaan akun (agar tidak membocorkan email terdaftar). */
    public function loginRules(): array
    {
        return [
            'email' => [
                'label'  => 'Email',
                'rules'  => 'required|max_length[100]|valid_email',
                'errors' => [
                    'required'    => 'Email wajib diisi.',
                    'max_length'  => 'Format email tidak valid.',
                    'valid_email' => 'Format email tidak valid.',
                ],
            ],
            'password' => [
                'label'  => 'Password',
                'rules'  => 'required|max_length[' . self::PASSWORD_MAX . ']',
                'errors' => [
                    'required'   => 'Password wajib diisi.',
                    'max_length' => 'Password terlalu panjang.',
                ],
            ],
        ];
    }

    public function roleRules(): array
    {
        return [
            'role' => [
                'label'  => 'Role',
                'rules'  => 'required|in_list[' . implode(',', self::ROLES) . ']',
                'errors' => [
                    'required' => 'Role wajib diisi.',
                    'in_list'  => 'Role harus admin atau staff.',
                ],
            ],
        ];
    }

    /** Callback: ubah password polos menjadi hash. Dipanggil SETELAH validasi. */
    protected function hashPassword(array $event): array
    {
        if (isset($event['data']['password'])) {
            $event['data']['password'] = password_hash($event['data']['password'], PASSWORD_DEFAULT);
        }

        return $event;
    }

    /** Baris lengkap (termasuk hash password) untuk proses login. Jangan kirim ke klien. */
    public function findByEmail(string $email): ?array
    {
        $row = $this->where('email', $email)->first();

        return $row ?: null;
    }

    /** Satu pengguna tanpa kolom password. */
    public function findPublic(int $id): ?array
    {
        $row = $this->select(self::PUBLIC_FIELDS)->find($id);

        return $row ?: null;
    }

    /**
     * Daftar pengguna (Kelola Pengguna): cari nama/email, filter role, paginasi.
     *
     * @param array{q?:string,role?:string,page?:mixed} $filters
     */
    public function listPaged(array $filters = []): array
    {
        $this->select(self::PUBLIC_FIELDS);

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $safe = $this->db->escapeLikeString($q);
            $this->groupStart()
                ->like('name', $safe, 'both', true)
                ->orLike('email', $safe, 'both', true)
                ->groupEnd();
        }

        $role = $filters['role'] ?? null;
        if (is_string($role) && in_array($role, self::ROLES, true)) {
            $this->where('role', $role);
        }

        $page = $filters['page'] ?? 1;
        $page = (ctype_digit((string) $page) && (int) $page > 0) ? (int) $page : 1;

        $rows = $this->orderBy('name', 'ASC')->orderBy('id', 'ASC')->paginate(self::PER_PAGE, 'default', $page);

        return [
            'items'      => $rows,
            'pagination' => [
                'page'       => $page,
                'per_page'   => self::PER_PAGE,
                'total'      => $this->pager->getTotal(),
                'page_count' => $this->pager->getPageCount(),
            ],
        ];
    }

    /** True bila pengguna sudah mencatat transaksi stok (tidak boleh dihapus, FK RESTRICT). */
    public function hasTransactions(int $id): bool
    {
        return $this->db->table('stock_transactions')->where('user_id', $id)->countAllResults() > 0;
    }
}
