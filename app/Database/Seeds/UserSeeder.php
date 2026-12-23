<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now      = date('Y-m-d H:i:s');
        $adminPassword = env('seed.adminPassword');

        if (empty($adminPassword)) {
            // Tanpa password di .env: buat acak dan tampilkan sekali di console
            $adminPassword = bin2hex(random_bytes(8));
            echo "[UserSeeder] seed.adminPassword kosong. Password admin sementara: {$adminPassword}\n";
        }

        $users = [
            [
                'name'     => 'Pemilik Toko',
                'email'    => env('seed.adminEmail', 'admin@majujaya.test'),
                'role'     => 'admin',
                'password' => $adminPassword,
            ],
        ];

        // Akun staff demo hanya untuk non-produksi dan wajib memakai password terpisah
        if (ENVIRONMENT !== 'production') {
            $staffPassword = env('seed.staffPassword');
            if (empty($staffPassword)) {
                echo "[UserSeeder] seed.staffPassword kosong. Akun staff demo (staff@majujaya.test) dilewati.\n";
            } else {
                $users[] = [
                    'name'     => 'Staff Gudang',
                    'email'    => 'staff@majujaya.test',
                    'role'     => 'staff',
                    'password' => $staffPassword,
                ];
            }
        }

        foreach ($users as $user) {
            // Idempoten: aman dijalankan berulang
            if ($this->db->table('users')->where('email', $user['email'])->countAllResults() > 0) {
                continue;
            }

            $rawPassword = $user['password'];
            unset($user['password']);

            $this->db->table('users')->insert($user + [
                'password'   => password_hash($rawPassword, PASSWORD_DEFAULT),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
