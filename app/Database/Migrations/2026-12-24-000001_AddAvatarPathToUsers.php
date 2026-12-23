<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

class AddAvatarPathToUsers extends BaseMigration
{
    public function up(): void
    {
        if ($this->db->fieldExists('avatar_path', 'users')) {
            return;
        }

        $column = [
            'avatar_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
            ],
        ];

        if ($this->isMySql()) {
            $column['avatar_path']['after'] = 'role';
        }

        $this->forge->addColumn('users', $column);
    }

    public function down(): void
    {
        if (! $this->db->fieldExists('avatar_path', 'users')) {
            return;
        }

        $this->forge->dropColumn('users', 'avatar_path');
    }
}
