<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data contoh agar Dashboard dan peringatan stok menipis bisa diuji.
 * Dua barang sengaja berstok <= min_stock.
 */
class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // [kode, nama, satuan, stok, min, harga beli, harga jual, kategori, supplier]
        $rows = [
            ['BRG-001', 'Beras Premium 5kg',  'pack', 40, 10, 62000, 68000, 'Sembako',         'CV Sumber Pangan'],
            ['BRG-002', 'Minyak Goreng 2L',   'pcs',   3,  8, 34000, 38000, 'Sembako',         'CV Sumber Pangan'],
            ['BRG-003', 'Air Mineral 600ml',  'dus',  25,  6, 38000, 45000, 'Minuman',         'PT Tirta Segar'],
            ['BRG-004', 'Teh Botol 450ml',    'dus',   2,  5, 52000, 60000, 'Minuman',         'PT Tirta Segar'],
            ['BRG-005', 'Deterjen 800g',      'pcs',  18,  5, 17000, 21000, 'Kebutuhan Rumah', 'UD Berkah Jaya'],
            ['BRG-006', 'Buku Tulis 38 Lbr',  'pack', 30, 10, 28000, 34000, 'Alat Tulis',      'UD Berkah Jaya'],
        ];

        foreach ($rows as [$code, $name, $unit, $stock, $min, $buy, $sell, $cat, $sup]) {
            if ($this->db->table('items')->where('code', $code)->countAllResults() > 0) {
                continue;
            }

            $category = $this->db->table('categories')->where('name', $cat)->get()->getRow();
            $supplier = $this->db->table('suppliers')->where('name', $sup)->get()->getRow();

            if (! $category || ! $supplier) {
                throw new \RuntimeException("Seeder {$code}: kategori atau supplier tidak ditemukan. Jalankan CategorySeeder dan SupplierSeeder dulu.");
            }

            $this->db->table('items')->insert([
                'category_id'    => $category->id,
                'supplier_id'    => $supplier->id,
                'code'           => $code,
                'name'           => $name,
                'unit'           => $unit,
                'stock'          => $stock,
                'min_stock'      => $min,
                'purchase_price' => $buy,
                'selling_price'  => $sell,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }
    }
}
