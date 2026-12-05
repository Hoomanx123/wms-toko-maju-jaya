<?php

namespace App\Database;

use CodeIgniter\Database\Migration;

/**
 * Dasar semua migration proyek ini.
 *
 * Produksi memakai MySQL/MariaDB (InnoDB + CHECK). Tes otomatis memakai SQLite
 * yang tidak mengenal ENGINE maupun ALTER TABLE ... ADD CONSTRAINT, sehingga
 * opsi khusus MySQL hanya dipasang bila drivernya MySQLi.
 */
abstract class BaseMigration extends Migration
{
    protected function isMySql(): bool
    {
        return $this->db->DBDriver === 'MySQLi';
    }

    /** Atribut CREATE TABLE. */
    protected function tableOptions(): array
    {
        return $this->isMySql() ? ['ENGINE' => 'InnoDB'] : [];
    }

    /** Tambah CHECK constraint (MySQL 8.0.16+ / MariaDB 10.2+). Diabaikan di driver lain. */
    protected function addCheck(string $table, string $name, string $expression): void
    {
        if ($this->isMySql()) {
            $this->db->query("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }
}
