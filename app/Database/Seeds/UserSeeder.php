<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now      = date('Y-m-d H:i:s');
        $password = env('seed.adminPassword');

        if (empty($password)) {
            // Tanpa password di .env: buat acak dan tampilkan sekali di console
            $password = bin2hex(random_bytes(6));
            echo "[UserSeeder] seed.adminPassword kosong. Password admin sementara: {$password}\n";
        }

        $users = [
            [
                'name'  => 'Pemilik Toko',
                'email' => env('seed.adminEmail', 'admin@majujaya.test'),
                'role'  => 'admin',
            ],
        ];

        // Akun staff demo hanya untuk development
        if (ENVIRONMENT !== 'production') {
            $users[] = [
                'name'  => 'Staff Gudang',
                'email' => 'staff@majujaya.test',
                'role'  => 'staff',
            ];
        }

        foreach ($users as $user) {
            // Idempoten: aman dijalankan berulang
            if ($this->db->table('users')->where('email', $user['email'])->countAllResults() > 0) {
                continue;
            }

            $this->db->table('users')->insert($user + [
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
