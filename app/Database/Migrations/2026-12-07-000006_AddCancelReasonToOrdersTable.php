<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCancelReasonToOrdersTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('orders', [
            'cancel_reason' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'completed_at',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('orders', 'cancel_reason');
    }
}
