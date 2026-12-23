<?php

namespace App\Models;

use App\Libraries\AvatarService;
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
    private const PUBLIC_FIELDS_INTERNAL = 'id, name, email, role, avatar_path, created_at, updated_at';

    // bcrypt hanya memakai 72 byte pertama, sisanya diabaikan diam-diam
    public const PASSWORD_MAX = 72;
    public const PASSWORD_MIN = 8;

    /** Daftar password sangat umum/lemah yang selalu ditolak (perbandingan huruf kecil). */
    private const COMMON_PASSWORDS = [
        'password', 'password1', 'password123', 'pass1234', 'passw0rd',
        '12345678', '123456789', '1234567890', '12341234', '00000000',
        '11111111', '87654321', 'abcd1234', 'qwerty123', 'qwertyui',
        'admin123', 'admin1234', 'administrator', 'root1234', 'staff123',
        'letmein1', 'welcome1', 'changeme', 'default1', 'iloveyou',
        'secret123', 'majujaya', 'majujaya123', 'tokomajujaya', 'gudang123',
    ];

    /** Rule validasi closure untuk menolak password umum atau karakter tunggal berulang (sesuai signature CI4 4.7.6). */
    private function notCommonPasswordRule(): \Closure
    {
        return static function (mixed $value, ?array $data = null, ?string &$error = null, ?string $field = null): bool {
            if (! is_string($value)) {
                $error = 'Password harus berupa teks.';

                return false;
            }

            $lower = strtolower(trim($value));
            if (in_array($lower, self::COMMON_PASSWORDS, true) || preg_match('/^(.)\1+$/u', $value) === 1) {
                $error = 'Password terlalu umum atau mudah ditebak. Gunakan kombinasi yang lebih kuat.';

                return false;
            }

            return true;
        };
    }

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
                'rules'  => ['required', "min_length[{$min}]", "max_length[{$max}]", $this->notCommonPasswordRule()],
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

    public function profileRules(): array
    {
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
        ];
    }

    public function passwordChangeRules(): array
    {
        $min = self::PASSWORD_MIN;
        $max = self::PASSWORD_MAX;

        return [
            'current_password' => [
                'label'  => 'Password saat ini',
                'rules'  => "required|max_length[{$max}]",
                'errors' => [
                    'required'   => 'Password saat ini wajib diisi.',
                    'max_length' => 'Password terlalu panjang.',
                ],
            ],
            'new_password' => [
                'label'  => 'Password baru',
                'rules'  => ['required', "min_length[{$min}]", "max_length[{$max}]", $this->notCommonPasswordRule()],
                'errors' => [
                    'required'   => 'Password baru wajib diisi.',
                    'min_length' => "Password baru minimal {$min} karakter.",
                    'max_length' => "Password baru maksimal {$max} karakter.",
                ],
            ],
            'new_password_confirm' => [
                'label'  => 'Konfirmasi password baru',
                'rules'  => 'required|matches[new_password]',
                'errors' => [
                    'required' => 'Konfirmasi password baru wajib diisi.',
                    'matches'  => 'Konfirmasi password baru tidak sama.',
                ],
            ],
        ];
    }

    public function adminCreateRules(): array
    {
        return array_merge($this->registerRules(), $this->roleRules());
    }

    public function adminResetPasswordRules(): array
    {
        $min = self::PASSWORD_MIN;
        $max = self::PASSWORD_MAX;

        return [
            'password' => [
                'label'  => 'Password baru',
                'rules'  => ['required', "min_length[{$min}]", "max_length[{$max}]", $this->notCommonPasswordRule()],
                'errors' => [
                    'required'   => 'Password baru wajib diisi.',
                    'min_length' => "Password minimal {$min} karakter.",
                    'max_length' => "Password maksimal {$max} karakter.",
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

    /** Satu pengguna tanpa kolom password maupun path file mentah. */
    public function findPublic(int $id): ?array
    {
        $row = $this->select(self::PUBLIC_FIELDS_INTERNAL)->find($id);

        return $row ? $this->formatPublicRow($row) : null;
    }

    public function getAvatarPath(int $id): ?string
    {
        $row = $this->db->table($this->table)
            ->select('avatar_path')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        $path = $row['avatar_path'] ?? null;

        return is_string($path) && $path !== '' ? $path : null;
    }

    public function setAvatarPath(int $id, ?string $filename): bool
    {
        return (bool) $this->db->table($this->table)
            ->where('id', $id)
            ->update([
                'avatar_path' => $filename,
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function formatPublicRow(array $row): array
    {
        $avatarPath = isset($row['avatar_path']) && is_string($row['avatar_path'])
            ? $row['avatar_path']
            : null;
        unset($row['avatar_path']);
        $row['avatar_url'] = AvatarService::buildUrl($avatarPath);

        return $row;
    }

    /**
     * Daftar pengguna (Kelola Pengguna): cari nama/email, filter role, paginasi.
     *
     * @param array{q?:string,role?:string,page?:mixed} $filters
     */
    public function listPaged(array $filters = []): array
    {
        $this->select(self::PUBLIC_FIELDS_INTERNAL);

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
        $rows = array_map(fn (array $row): array => $this->formatPublicRow($row), $rows);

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

    /** True bila pengguna sudah mencatat transaksi stok atau audit log (FK RESTRICT). */
    public function hasTransactions(int $id): bool
    {
        return $this->db->table('stock_transactions')->where('user_id', $id)->countAllResults() > 0;
    }

    public function hasAuditLogs(int $id): bool
    {
        return $this->db->table('item_audit_logs')->where('user_id', $id)->countAllResults() > 0;
    }

    /** Naikkan session_version untuk mencabut sesi aktif user di semua perangkat lain. */
    public function bumpSessionVersion(int $id): int
    {
        $row     = $this->db->table('users')->select('session_version')->where('id', $id)->get()->getRowArray();
        $nextVer = ((int) ($row['session_version'] ?? 1)) + 1;

        $this->db->table('users')->where('id', $id)->update(['session_version' => $nextVer]);

        return $nextVer;
    }
}
