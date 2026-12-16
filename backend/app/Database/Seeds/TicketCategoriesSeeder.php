<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TicketCategoriesSeeder extends Seeder
{
    public function run()
    {
        $ticketCategories = [
            // ENHYPEN - Event ID 1
            [
                'event_id' => 1,
                'ticket_name' => 'VIP',
                'price' => 3500000,
                'quota' => 100,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-01-01 10:00:00',
                'sale_end' => '2027-03-19 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 1,
                'ticket_name' => 'CAT 1',
                'price' => 2500000,
                'quota' => 200,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-01-01 10:00:00',
                'sale_end' => '2027-03-19 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 1,
                'ticket_name' => 'CAT 2',
                'price' => 1800000,
                'quota' => 300,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-01-01 10:00:00',
                'sale_end' => '2027-03-19 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 1,
                'ticket_name' => 'CAT 3',
                'price' => 1200000,
                'quota' => 400,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-01-01 10:00:00',
                'sale_end' => '2027-03-19 23:59:59',
                'status' => 'active',
            ],

            // SEVENTEEN - Event ID 2
            [
                'event_id' => 2,
                'ticket_name' => 'VIP',
                'price' => 4000000,
                'quota' => 100,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-01-15 10:00:00',
                'sale_end' => '2027-04-14 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 2,
                'ticket_name' => 'CAT 1',
                'price' => 2800000,
                'quota' => 200,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-01-15 10:00:00',
                'sale_end' => '2027-04-14 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 2,
                'ticket_name' => 'CAT 2',
                'price' => 2000000,
                'quota' => 300,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-01-15 10:00:00',
                'sale_end' => '2027-04-14 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 2,
                'ticket_name' => 'CAT 3',
                'price' => 1500000,
                'quota' => 400,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-01-15 10:00:00',
                'sale_end' => '2027-04-14 23:59:59',
                'status' => 'active',
            ],

            // CORTIS - Event ID 3
            [
                'event_id' => 3,
                'ticket_name' => 'VIP',
                'price' => 2500000,
                'quota' => 100,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-02-01 10:00:00',
                'sale_end' => '2027-05-09 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 3,
                'ticket_name' => 'CAT 1',
                'price' => 1800000,
                'quota' => 200,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-02-01 10:00:00',
                'sale_end' => '2027-05-09 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 3,
                'ticket_name' => 'CAT 2',
                'price' => 1300000,
                'quota' => 300,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-02-01 10:00:00',
                'sale_end' => '2027-05-09 23:59:59',
                'status' => 'active',
            ],
            [
                'event_id' => 3,
                'ticket_name' => 'CAT 3',
                'price' => 900000,
                'quota' => 400,
                'reserved_qty' => 0,
                'sold_qty' => 0,
                'max_per_order' => 4,
                'sale_start' => '2027-02-01 10:00:00',
                'sale_end' => '2027-05-09 23:59:59',
                'status' => 'active',
            ],
        ];

        foreach ($ticketCategories as $ticket) {
            $exists = $this->db
                ->table('ticket_categories')
                ->where('event_id', $ticket['event_id'])
                ->where('ticket_name', $ticket['ticket_name'])
                ->countAllResults();

            if ($exists == 0) {
                $this->db->table('ticket_categories')->insert($ticket);
            }
        }
    }
}
