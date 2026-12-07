<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCatalogAndLockIndexesToItemsTable extends Migration
{
    public function up()
    {
        $this->forge->addKey(['created_at', 'id'], false, false, 'idx_items_created_id');
        $this->forge->addKey(['status', 'style', 'price'], false, false, 'idx_items_status_style_price');
        $this->forge->addKey(['status', 'size', 'condition_grade'], false, false, 'idx_items_status_size_cond');
        $this->forge->addKey(['status', 'booked_until'], false, false, 'idx_items_status_booked_until');
        $this->forge->processIndexes('items');
    }

    public function down()
    {
        $this->forge->dropKey('items', 'idx_items_created_id', false);
        $this->forge->dropKey('items', 'idx_items_status_style_price', false);
        $this->forge->dropKey('items', 'idx_items_status_size_cond', false);
        $this->forge->dropKey('items', 'idx_items_status_booked_until', false);
    }
}
