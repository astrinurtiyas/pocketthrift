<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMidtransFieldsAndPaymentNotificationsTable extends Migration
{
    public function up()
    {
        // Convert orders.payment_method from ENUM('bca','qris') to VARCHAR(40) NULL without losing existing rows
        $this->forge->modifyColumn('orders', [
            'payment_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
        ]);

        // Add Midtrans Snap & transaction tracking fields to orders
        $this->forge->addColumn('orders', [
            'midtrans_order_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => true,
                'after'      => 'order_number',
            ],
            'snap_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'payment_proof_path',
            ],
            'payment_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
                'after'      => 'snap_token',
            ],
            'transaction_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'payment_type',
            ],
            'transaction_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'after'      => 'transaction_id',
            ],
            'needs_refund' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
                'after'      => 'transaction_status',
            ],
        ]);

        $this->forge->addUniqueKey('midtrans_order_id', 'uq_orders_midtrans_order_id');
        $this->forge->processIndexes('orders');

        // Audit log table for gateway webhooks and status API checks
        $payloadField = $this->db->DBDriver === 'MySQLi'
            ? ['type' => 'JSON', 'null' => false]
            : ['type' => 'TEXT', 'null' => false];

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'order_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'order_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'transaction_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'signature_valid' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'payload'    => $payloadField,
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('order_number', false, false, 'idx_payment_notifications_order_number');
        $this->forge->addKey('order_id', false, false, 'idx_payment_notifications_order_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'SET NULL', 'fk_payment_notifications_order_id');

        $attributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        $this->forge->createTable('payment_notifications', true, $attributes);
    }

    public function down()
    {
        $this->forge->dropTable('payment_notifications', true);

        $this->forge->dropKey('orders', 'uq_orders_midtrans_order_id', false);
        $this->forge->dropColumn('orders', [
            'midtrans_order_id',
            'snap_token',
            'payment_type',
            'transaction_id',
            'transaction_status',
            'needs_refund',
        ]);

        $this->db->table('orders')
            ->whereNotIn('payment_method', ['bca', 'qris'])
            ->update(['payment_method' => null]);

        $this->forge->modifyColumn('orders', [
            'payment_method' => [
                'type'       => 'ENUM',
                'constraint' => ['bca', 'qris'],
                'null'       => true,
            ],
        ]);
    }
}
