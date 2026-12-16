<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentLogsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'payment_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'gateway_event_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'payload' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'signature_valid' => [
                'type' => 'BOOLEAN',
                'default' => false,
            ],
            'processed_at' => [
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
        $this->forge->addKey('payment_id');
        $this->forge->addKey('gateway_event_id');

        $this->forge->addForeignKey(
            'payment_id',
            'payments',
            'id',
            'CASCADE',
            'RESTRICT'
        );

        $this->forge->createTable('payment_logs');
    }

    public function down()
    {
        $this->forge->dropTable('payment_logs');
    }
}