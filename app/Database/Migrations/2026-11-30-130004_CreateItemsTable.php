<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateItemsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'category_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'supplier_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 30],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'unit'           => ['type' => 'VARCHAR', 'constraint' => 20],
            'stock'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'min_stock'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'purchase_price' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'selling_price'  => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('code');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('items', true, ['ENGINE' => 'InnoDB']);

        // Stok tidak boleh minus, bahkan jika ada bug di lapisan aplikasi
        $this->db->query('ALTER TABLE items ADD CONSTRAINT chk_items_stock CHECK (stock >= 0 AND min_stock >= 0)');
    }

    public function down(): void
    {
        $this->forge->dropTable('items', true);
    }
}
