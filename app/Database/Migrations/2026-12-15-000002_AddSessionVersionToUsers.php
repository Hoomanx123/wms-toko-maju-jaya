<?php

namespace App\Database\Migrations;

use App\Database\BaseMigration;

class AddSessionVersionToUsers extends BaseMigration
{
    public function up(): void
    {
        $this->forge->addColumn('users', [
            'session_version' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 1,
                'after'      => 'role',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('users', ['session_version']);
    }
}
