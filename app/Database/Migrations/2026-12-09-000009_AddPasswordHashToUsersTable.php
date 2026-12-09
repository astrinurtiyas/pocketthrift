<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPasswordHashToUsersTable extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        $this->forge->modifyColumn('users', [
            'google_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'default'    => null,
            ],
        ]);

        if (! $this->db->fieldExists('password_hash', 'users')) {
            $this->forge->addColumn('users', [
                'password_hash' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'email',
                ],
            ]);
        }

        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->fieldExists('password_hash', 'users')) {
            $this->forge->dropColumn('users', 'password_hash');
        }

        $this->db->resetDataCache();
    }
}
