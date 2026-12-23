<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

class AddSnapshotAndKindToStockTransactions extends BaseMigration
{
    public function up(): void
    {
        $this->forge->addColumn('stock_transactions', [
            'movement_kind' => [
                'type'       => 'VARCHAR',
                'constraint' => 12,
                'default'    => 'regular',
                'after'      => 'type',
            ],
            'stock_before' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
                'after'      => 'quantity',
            ],
            'stock_after' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
                'after'      => 'stock_before',
            ],
        ]);

        $this->addCheck('stock_transactions', 'chk_stx_kind', "movement_kind IN ('regular','opname')");
    }

    public function down(): void
    {
        if ($this->isMySql()) {
            $this->db->query('ALTER TABLE stock_transactions DROP CHECK chk_stx_kind');
        }

        $this->forge->dropColumn('stock_transactions', ['movement_kind', 'stock_before', 'stock_after']);
    }
}
