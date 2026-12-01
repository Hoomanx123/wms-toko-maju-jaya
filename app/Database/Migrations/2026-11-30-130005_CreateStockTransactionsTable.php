<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStockTransactionsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'item_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'user_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'type'             => ['type' => 'VARCHAR', 'constraint' => 3],
            'quantity'         => ['type' => 'INT', 'constraint' => 11],
            'transaction_date' => ['type' => 'DATE'],
            'notes'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        // Mempercepat riwayat per barang dan filter tanggal
        $this->forge->addKey(['item_id', 'transaction_date'], false, false, 'idx_item_date');
        $this->forge->addForeignKey('item_id', 'items', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('stock_transactions', true, ['ENGINE' => 'InnoDB']);

        $this->db->query("ALTER TABLE stock_transactions ADD CONSTRAINT chk_stx_type CHECK (type IN ('in','out'))");
        $this->db->query('ALTER TABLE stock_transactions ADD CONSTRAINT chk_stx_qty CHECK (quantity > 0)');
    }

    public function down(): void
    {
        $this->forge->dropTable('stock_transactions', true);
    }
}
