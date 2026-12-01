<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan wajib: item bergantung pada kategori dan supplier
        $this->call('UserSeeder');
        $this->call('CategorySeeder');
        $this->call('SupplierSeeder');

        if (ENVIRONMENT !== 'production') {
            $this->call('ItemSeeder');
        }
    }
}
