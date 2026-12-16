<?php

namespace App\Controllers;

class Landing extends BaseController
{
    public function index()
    {
        $data = [
            'concerts' => [
                [
                    'name' => 'Summer Music Festival',
                    'artist' => 'Various Artists',
                    'date' => '20 December 2026',
                    'location' => 'Jakarta',
                    'price' => 'Rp350.000',
                    'image' => 'concert-1.jpg'
                ],
                [
                    'name' => 'Rock in The City',
                    'artist' => 'Live Rock Band',
                    'date' => '25 December 2026',
                    'location' => 'Surabaya',
                    'price' => 'Rp250.000',
                    'image' => 'concert-2.jpg'
                ],
                [
                    'name' => 'Melody of Love',
                    'artist' => 'Live Music',
                    'date' => '10 January 2027',
                    'location' => 'Bandung',
                    'price' => 'Rp200.000',
                    'image' => 'concert-3.jpg'
                ],
                [
                    'name' => 'Sound of Youth',
                    'artist' => 'Music Festival',
                    'date' => '15 January 2027',
                    'location' => 'Jakarta',
                    'price' => 'Rp300.000',
                    'image' => 'concert-4.jpg'
                ]
            ]
        ];

        return view('landing/index', $data);
    }
}
