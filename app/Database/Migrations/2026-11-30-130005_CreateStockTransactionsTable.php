<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

class CreateStockTransactionsTable extends BaseMigration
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
        $this->forge->createTable('stock_transactions', true, $this->tableOptions());

        $this->addCheck('stock_transactions', 'chk_stx_type', "type IN ('in','out')");
        $this->addCheck('stock_transactions', 'chk_stx_qty', "quantity > 0");
    }

    public function down(): void
    {
        $this->forge->dropTable('stock_transactions', true);
    }
}
