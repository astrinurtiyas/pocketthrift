<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddReportIndexesToOrdersTable extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if ($this->db->DBDriver === 'MySQLi') {
            $existing = array_column(
                $this->db->query('SHOW INDEX FROM orders')->getResultArray(),
                'Key_name'
            );

            if (! in_array('idx_orders_status_confirmed_at', $existing, true)) {
                $this->db->query('CREATE INDEX idx_orders_status_confirmed_at ON orders (status, confirmed_at)');
            }

            if (! in_array('idx_orders_created_at', $existing, true)) {
                $this->db->query('CREATE INDEX idx_orders_created_at ON orders (created_at)');
            }
        } else {
            $this->forge->addKey(['status', 'confirmed_at'], false, false, 'idx_orders_status_confirmed_at');
            $this->forge->addKey('created_at', false, false, 'idx_orders_created_at');
            $this->forge->processIndexes('orders');
        }

        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->DBDriver === 'MySQLi') {
            $existing = array_column(
                $this->db->query('SHOW INDEX FROM orders')->getResultArray(),
                'Key_name'
            );

            if (in_array('idx_orders_status_confirmed_at', $existing, true)) {
                $this->db->query('DROP INDEX idx_orders_status_confirmed_at ON orders');
            }

            if (in_array('idx_orders_created_at', $existing, true)) {
                $this->db->query('DROP INDEX idx_orders_created_at ON orders');
            }
        }

        $this->db->resetDataCache();
    }
}
