<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [
            ['name' => 'CV Sumber Pangan', 'phone' => '081200000001', 'address' => 'Jl. Pasar Induk No. 12'],
            ['name' => 'PT Tirta Segar',   'phone' => '081200000002', 'address' => 'Jl. Industri Raya No. 5'],
            ['name' => 'UD Berkah Jaya',   'phone' => '081200000003', 'address' => 'Jl. Merdeka No. 77'],
        ];

        foreach ($rows as $row) {
            if ($this->db->table('suppliers')->where('name', $row['name'])->countAllResults() === 0) {
                $this->db->table('suppliers')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
