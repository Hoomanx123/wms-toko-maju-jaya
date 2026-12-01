<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [
            ['name' => 'Sembako',            'description' => 'Beras, gula, minyak, tepung'],
            ['name' => 'Minuman',            'description' => 'Air mineral, teh, kopi, minuman kemasan'],
            ['name' => 'Makanan Ringan',     'description' => 'Snack, biskuit, permen'],
            ['name' => 'Kebutuhan Rumah',    'description' => 'Sabun, deterjen, tisu'],
            ['name' => 'Alat Tulis',         'description' => 'Buku, pulpen, kertas'],
        ];

        foreach ($rows as $row) {
            if ($this->db->table('categories')->where('name', $row['name'])->countAllResults() === 0) {
                $this->db->table('categories')->insert($row + ['created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
