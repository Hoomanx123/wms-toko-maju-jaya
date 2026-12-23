<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

class AddPerformanceIndexes extends BaseMigration
{
    public function up(): void
    {
        $this->addIndex('stock_transactions', 'idx_stx_date_type_qty', ['transaction_date', 'type', 'quantity']);
        $this->addIndex('stock_transactions', 'idx_stx_date_id', ['transaction_date', 'id']);
        $this->addIndex('stock_transactions', 'idx_stx_kind', ['movement_kind']);
        $this->addIndex('items', 'idx_items_stock_min', ['stock', 'min_stock']);
        $this->addIndex('items', 'idx_items_name', ['name']);
    }

    public function down(): void
    {
        $this->dropIndex('stock_transactions', 'idx_stx_date_type_qty');
        $this->dropIndex('stock_transactions', 'idx_stx_date_id');
        $this->dropIndex('stock_transactions', 'idx_stx_kind');
        $this->dropIndex('items', 'idx_items_stock_min');
        $this->dropIndex('items', 'idx_items_name');
    }

    /** @param list<string> $columns */
    private function addIndex(string $table, string $name, array $columns): void
    {
        $prefixed = $this->db->prefixTable($table);
        $cols     = implode(', ', $columns);

        if ($this->isMySql()) {
            $existing = $this->db->query("SHOW INDEX FROM {$prefixed} WHERE Key_name = ?", [$name])->getResultArray();
            if ($existing === []) {
                $this->db->query("CREATE INDEX {$name} ON {$prefixed} ({$cols})");
            }

            return;
        }

        $this->db->query("CREATE INDEX IF NOT EXISTS {$name} ON {$prefixed} ({$cols})");
    }

    private function dropIndex(string $table, string $name): void
    {
        $prefixed = $this->db->prefixTable($table);

        if ($this->isMySql()) {
            $existing = $this->db->query("SHOW INDEX FROM {$prefixed} WHERE Key_name = ?", [$name])->getResultArray();
            if ($existing !== []) {
                $this->db->query("DROP INDEX {$name} ON {$prefixed}");
            }

            return;
        }

        $this->db->query("DROP INDEX IF EXISTS {$name}");
    }
}
