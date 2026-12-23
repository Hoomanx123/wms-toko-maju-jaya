<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

/**
 * Lepas ON DELETE CASCADE pada item_audit_logs.item_id agar riwayat audit
 * barang tetap tersimpan (ON DELETE SET NULL + snapshot kode/nama barang)
 * ketika data barang dihapus.
 */
class DetachItemAuditLogsCascade extends BaseMigration
{
    public function up(): void
    {
        if ($this->isMySql()) {
            $table = $this->db->prefixTable('item_audit_logs');
            $items = $this->db->prefixTable('items');

            // 1. Tambah kolom snapshot jika belum ada
            if (! $this->db->fieldExists('item_code', 'item_audit_logs')) {
                $this->forge->addColumn('item_audit_logs', [
                    'item_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'item_id'],
                    'item_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'item_code'],
                ]);
            }

            // Isi snapshot untuk baris audit lama
            $this->db->query(
                "UPDATE {$table} a INNER JOIN {$items} i ON i.id = a.item_id "
                . 'SET a.item_code = COALESCE(a.item_code, i.code), a.item_name = COALESCE(a.item_name, i.name)'
            );

            // 2. Lepas FK lama pada kolom item_id (nama constraint dicari dari information_schema)
            $dbName = $this->db->getDatabase();
            $fkRows = $this->db->query(
                'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE '
                . 'WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
                [$dbName, $table, 'item_id']
            )->getResultArray();

            foreach ($fkRows as $row) {
                $fkName = $row['CONSTRAINT_NAME'] ?? '';
                if ($fkName !== '') {
                    $this->db->query("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fkName}`");
                }
            }

            // 3. Ubah item_id menjadi nullable dan pasang FK baru ON DELETE SET NULL
            $this->db->query("ALTER TABLE `{$table}` MODIFY `item_id` INT(10) UNSIGNED NULL");
            $this->db->query(
                "ALTER TABLE `{$table}` ADD CONSTRAINT `fk_item_audit_logs_item_set_null` "
                . "FOREIGN KEY (`item_id`) REFERENCES `{$items}`(`id`) ON DELETE SET NULL ON UPDATE CASCADE"
            );

            return;
        }

        // SQLite3 (lingkungan testing): bangun ulang tabel agar FK ON DELETE SET NULL & kolom snapshot berlaku
        $this->rebuildSqliteTable(true);
    }

    public function down(): void
    {
        if ($this->isMySql()) {
            $table = $this->db->prefixTable('item_audit_logs');
            $items = $this->db->prefixTable('items');

            // Hapus baris yatim bila ada agar FK NOT NULL bisa dipasang kembali
            $this->db->query("DELETE FROM `{$table}` WHERE `item_id` IS NULL");

            $dbName = $this->db->getDatabase();
            $fkRows = $this->db->query(
                'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE '
                . 'WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
                [$dbName, $table, 'item_id']
            )->getResultArray();

            foreach ($fkRows as $row) {
                $fkName = $row['CONSTRAINT_NAME'] ?? '';
                if ($fkName !== '') {
                    $this->db->query("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fkName}`");
                }
            }

            $this->db->query("ALTER TABLE `{$table}` MODIFY `item_id` INT(10) UNSIGNED NOT NULL");
            $this->db->query(
                "ALTER TABLE `{$table}` ADD CONSTRAINT `item_audit_logs_item_id_foreign` "
                . "FOREIGN KEY (`item_id`) REFERENCES `{$items}`(`id`) ON DELETE CASCADE ON UPDATE CASCADE"
            );

            if ($this->db->fieldExists('item_code', 'item_audit_logs')) {
                $this->forge->dropColumn('item_audit_logs', ['item_code', 'item_name']);
            }

            return;
        }

        $this->rebuildSqliteTable(false);
    }

    private function rebuildSqliteTable(bool $detachCascade): void
    {
        $table  = $this->db->prefixTable('item_audit_logs');
        $backup = $this->db->prefixTable('item_audit_logs_old');
        $items  = $this->db->prefixTable('items');

        $this->db->query('PRAGMA foreign_keys = OFF');
        $this->db->query("DROP TABLE IF EXISTS `{$backup}`");
        $this->db->query("ALTER TABLE `{$table}` RENAME TO `{$backup}`");
        // SQLite index names are database-wide and survive the table rename.
        $this->db->query('DROP INDEX IF EXISTS idx_audit_item_date');

        if ($detachCascade) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
                'item_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'item_code'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'item_name'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'user_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'action'       => ['type' => 'VARCHAR', 'constraint' => 16],
                'changes_json' => ['type' => 'TEXT'],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['item_id', 'created_at'], false, false, 'idx_audit_item_date');
            $this->forge->addForeignKey('item_id', 'items', 'id', 'CASCADE', 'SET NULL');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
            $this->forge->createTable('item_audit_logs', true);

            $this->db->query(
                "INSERT INTO `{$table}` (id, item_id, item_code, item_name, user_id, action, changes_json, created_at) "
                . "SELECT a.id, a.item_id, i.code, i.name, a.user_id, a.action, a.changes_json, a.created_at "
                . "FROM `{$backup}` a LEFT JOIN `{$items}` i ON i.id = a.item_id"
            );
        } else {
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
            $this->forge->createTable('item_audit_logs', true);

            $this->db->query(
                "INSERT INTO `{$table}` (id, item_id, user_id, action, changes_json, created_at) "
                . "SELECT id, item_id, user_id, action, changes_json, created_at "
                . "FROM `{$backup}` WHERE item_id IS NOT NULL"
            );
        }

        $this->db->query("DROP TABLE `{$backup}`");
        $this->db->query('PRAGMA foreign_keys = ON');
    }
}
