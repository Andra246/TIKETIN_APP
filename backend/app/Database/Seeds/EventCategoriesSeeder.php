<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EventCategoriesSeeder extends Seeder
{
    public function run()
    {
        $categories = [
            [
                'category_name' => 'K-Pop Concert',
                'description' => 'Konser musik K-Pop yang menampilkan satu atau lebih grup maupun solois.',
            ],
            [
                'category_name' => 'Fan Meeting',
                'description' => 'Acara pertemuan antara artis K-Pop dan penggemarnya.',
            ],
            [
                'category_name' => 'K-Pop Festival',
                'description' => 'Festival musik yang menampilkan beberapa artis atau grup K-Pop.',
            ],
            [
                'category_name' => 'World Tour',
                'description' => 'Rangkaian konser artis atau grup K-Pop di berbagai negara.',
            ],
        ];

        foreach ($categories as $category) {
            $exists = $this->db
                ->table('event_categories')
                ->where('category_name', $category['category_name'])
                ->countAllResults();

            if ($exists == 0) {
                $this->db->table('event_categories')->insert($category);
            }
        }
    }
}
