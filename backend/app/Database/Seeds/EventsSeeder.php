<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EventsSeeder extends Seeder
{
    public function run()
    {
        $events = [
            [
                'category_id' => 4,
                'event_name' => 'ENHYPEN WORLD TOUR',
                'slug' => 'enhypen-blood-saga',
                'artist_name' => 'ENHYPEN',
                'description' => 'BLOOD SAGA',
                'poster' => 'enhy.jfif',
                'event_date' => '2027-01-23',
                'start_time' => '19:00:00',
                'end_time' => '22:00:00',
                'venue' => 'Jakarta International Stadium',
                'address' => 'Jakarta, Indonesia',
                'status' => 'published',
            ],
            [
                'category_id' => 4,
                'event_name' => 'SEVENTEEN WORLD TOUR',
                'slug' => 'seventeen-new',
                'artist_name' => 'SEVENTEEN',
                'description' => 'NEW',
                'poster' => '17.jfif',
                'event_date' => '2025-09-13',
                'start_time' => '19:00:00',
                'end_time' => '22:00:00',
                'venue' => 'Incheon Asiad Main Stadium',
                'address' => 'Korea Selatan',
                'status' => 'published',
            ],
            [
                'category_id' => 4,
                'event_name' => 'CORTIS WORLD TOUR',
                'slug' => 'cortis-world-tour',
                'artist_name' => 'CORTIS',
                'description' => '2026 CORTIS TOUR',
                'poster' => 'cor.jfif',
                'event_date' => '2026-07-18',
                'start_time' => '19:00:00',
                'end_time' => '21:30:00',
                'venue' => 'Inspire Arena',
                'address' => 'Incheon, Korea Selatan',
                'status' => 'published',
            ],
        ];

        foreach ($events as $event) {
            $exists = $this->db
                ->table('events')
                ->where('slug', $event['slug'])
                ->countAllResults();

            if ($exists == 0) {
                $this->db->table('events')->insert($event);
            }
        }
    }
}
