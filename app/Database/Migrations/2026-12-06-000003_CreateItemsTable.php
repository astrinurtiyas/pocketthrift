<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateItemsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'category_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'sku' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
            ],
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 160,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 160,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'style' => [
                'type'       => 'ENUM',
                'constraint' => ['girly', 'y2k', 'oversize', 'sporty_casual'],
            ],
            'garment_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'size' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'price' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'measure_chest_cm' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => true,
            ],
            'measure_length_cm' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => true,
            ],
            'measure_shoulder_cm' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => true,
            ],
            'condition_grade' => [
                'type'       => 'ENUM',
                'constraint' => ['pristine', 'great', 'raw'],
            ],
            'condition_note' => [
                'type' => 'TEXT',
            ],
            'styling_tips' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'image_front' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'image_hover' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'extra_images' => [
                'type' => $this->db->DBDriver === 'MySQLi' ? 'JSON' : 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['available', 'booked', 'sold'],
                'default'    => 'available',
            ],
            'booked_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'booked_until' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'sold_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sku');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey('status');
        $this->forge->addKey('category_id');
        $this->forge->addKey('style');
        $this->forge->addKey('price');
        $this->forge->addKey('garment_type');
        $this->forge->addKey('name');

        $this->forge->addForeignKey('category_id', 'categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('booked_by', 'users', 'id', 'CASCADE', 'SET NULL');

        $attributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        $this->forge->createTable('items', true, $attributes);
    }

    public function down()
    {
        $this->forge->dropTable('items', true);
    }
}
