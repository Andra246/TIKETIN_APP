<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateETicketsTable extends Migration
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
            'booking_item_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'ticket_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'unique'     => true,
            ],
            'attendee_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'attendee_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'qr_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'unique'     => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'active',
                    'used',
                    'cancelled',
                ],
                'default' => 'active',
            ],
            'issued_at' => [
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
        $this->forge->addKey('booking_item_id');

        $this->forge->addForeignKey(
            'booking_item_id',
            'booking_items',
            'id',
            'CASCADE',
            'RESTRICT'
        );

        $this->forge->createTable('e_tickets');
    }

    public function down()
    {
        $this->forge->dropTable('e_tickets');
    }
}