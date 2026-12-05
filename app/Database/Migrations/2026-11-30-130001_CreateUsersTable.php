<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

class CreateUsersTable extends BaseMigration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'       => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'staff'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('users', true, $this->tableOptions());

        // Batasi nilai role di level database (MySQL 8.0.16+ / MariaDB 10.2+)
        $this->addCheck('users', 'chk_users_role', "role IN ('admin','staff')");
    }

    public function down(): void
    {
        $this->forge->dropTable('users', true);
    }
}
