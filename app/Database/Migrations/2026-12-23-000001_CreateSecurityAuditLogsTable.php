<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

/**
 * Tabel append-only untuk mencatat kejadian keamanan penting.
 * Tidak memakai FK ON DELETE CASCADE ke users/items agar jejak audit tetap
 * bertahan meskipun akun atau data master yang terkait sudah dihapus.
 */
class CreateSecurityAuditLogsTable extends BaseMigration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'actor_user_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'action'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'target_type'   => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'target_id'     => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'ip_address'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'metadata_json' => ['type' => 'TEXT', 'null' => true],
            'created_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['action', 'created_at'], false, false, 'idx_sec_audit_action_date');
        $this->forge->addKey(['actor_user_id', 'created_at'], false, false, 'idx_sec_audit_actor_date');
        $this->forge->addKey(['target_type', 'target_id'], false, false, 'idx_sec_audit_target');
        $this->forge->createTable('security_audit_logs', true, $this->tableOptions());
    }

    public function down(): void
    {
        $this->forge->dropTable('security_audit_logs', true);
    }
}
