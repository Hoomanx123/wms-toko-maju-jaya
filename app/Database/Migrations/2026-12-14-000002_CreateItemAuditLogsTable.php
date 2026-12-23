<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

class CreateItemAuditLogsTable extends BaseMigration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'item_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'user_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'action'       => ['type' => 'VARCHAR', 'constraint' => 16],
            'changes_json' => ['type' => 'TEXT'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['item_id', 'created_at'], false, false, 'idx_audit_item_date');
        $this->forge->addForeignKey('item_id', 'items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('item_audit_logs', true, $this->tableOptions());
    }

    public function down(): void
    {
        $this->forge->dropTable('item_audit_logs', true);
    }
}
