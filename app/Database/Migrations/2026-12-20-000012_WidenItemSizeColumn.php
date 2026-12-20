<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class WidenItemSizeColumn extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        $this->forge->modifyColumn('items', [
            'size' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => false,
            ],
        ]);

        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();

        $this->forge->modifyColumn('items', [
            'size' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => false,
            ],
        ]);

        $this->db->resetDataCache();
    }
}
