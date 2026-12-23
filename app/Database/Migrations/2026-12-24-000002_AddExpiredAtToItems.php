<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

class AddExpiredAtToItems extends BaseMigration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('expired_at', 'items')) {
            $column = [
                'expired_at' => [
                    'type'    => 'DATE',
                    'null'    => true,
                    'default' => null,
                ],
            ];

            if ($this->isMySql()) {
                $column['expired_at']['after'] = 'selling_price';
            }

            $this->forge->addColumn('items', $column);
        }

        $table = $this->db->prefixTable('items');
        if ($this->isMySql()) {
            $dbName = $this->db->getDatabase();
            $exists = $this->db->query(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$dbName, $table, 'idx_items_expired_at']
            )->getRowArray();

            if ($exists === null) {
                $this->db->query("CREATE INDEX `idx_items_expired_at` ON `{$table}` (`expired_at`)");
            }
        } else {
            $this->db->query("CREATE INDEX IF NOT EXISTS `idx_items_expired_at` ON `{$table}` (`expired_at`)");
        }
    }

    public function down(): void
    {
        $table = $this->db->prefixTable('items');
        if ($this->isMySql()) {
            $dbName = $this->db->getDatabase();
            $exists = $this->db->query(
                'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$dbName, $table, 'idx_items_expired_at']
            )->getRowArray();

            if ($exists !== null) {
                $this->db->query("DROP INDEX `idx_items_expired_at` ON `{$table}`");
            }
        } else {
            $this->db->query('DROP INDEX IF EXISTS `idx_items_expired_at`');
        }

        if ($this->db->fieldExists('expired_at', 'items')) {
            $this->forge->dropColumn('items', 'expired_at');
        }
    }
}
