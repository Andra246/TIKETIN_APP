<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class EventController extends BaseController
{
    /**
     * Mengambil daftar event yang memiliki tiket
     * dalam masa penjualan dan masih tersedia.
     */
    public function index()
    {
        $eventModel = new EventModel();
        $ticketModel = new TicketCategoryModel();

        $now = date('Y-m-d H:i:s');

        // Mengambil harga tiket termurah yang masih tersedia.
        $priceBuilder = $ticketModel
            ->select('event_id, MIN(price) AS starting_price')
            ->where('status', 'active');

        $priceBuilder
            ->groupStart()
                ->where('sale_start', null)
                ->orWhere('sale_start <=', $now)
            ->groupEnd();

        $priceBuilder
            ->groupStart()
                ->where('sale_end', null)
                ->orWhere('sale_end >=', $now)
            ->groupEnd();

        $priceBuilder
            ->where(
                'quota > reserved_qty + sold_qty',
                null,
                false
            );

        $prices = $priceBuilder
            ->groupBy('event_id')
            ->findAll();

        // Membuat pemetaan harga berdasarkan event_id.
        $priceMap = [];

        foreach ($prices as $price) {
            $priceMap[$price['event_id']] =
                $price['starting_price'];
        }

        // Jika tidak ada tiket yang tersedia,
        // tidak ada event yang ditampilkan.
        if (empty($priceMap)) {
            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Tidak ada event yang tersedia.',
                'data' => []
            ]);
        }

        // Mengambil hanya event yang memiliki tiket tersedia.
        $eventIds = array_keys($priceMap);

        $events = $eventModel
            ->select('events.*, event_categories.category_name')
            ->join(
                'event_categories',
                'event_categories.id = events.category_id'
            )
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'))
            ->whereIn('events.id', $eventIds)
            ->orderBy('events.event_date', 'ASC')
            ->findAll();

        // Menambahkan harga tiket dan URL poster.
        foreach ($events as &$event) {
            $event['starting_price'] =
                $priceMap[$event['id']] ?? null;

            $event['poster_url'] = !empty($event['poster'])
                ? base_url('assets/image/' . $event['poster'])
                : null;
        }

        unset($event);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data event berhasil diambil.',
            'data' => $events
        ]);
    }


    /**
     * Mengambil detail event beserta tiket yang tersedia.
     */
    public function show($id)
    {
        $eventModel = new EventModel();
        $ticketModel = new TicketCategoryModel();

        $event = $eventModel
            ->where('id', $id)
            ->where('status', 'published')
            ->first();

        if (!$event) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Event tidak ditemukan.'
                ]);
        }

        $event['poster_url'] = !empty($event['poster'])
            ? base_url('assets/image/' . $event['poster'])
            : null;

        $now = date('Y-m-d H:i:s');

        $ticketBuilder = $ticketModel
            ->where('event_id', $id)
            ->where('status', 'active');

        $ticketBuilder
            ->groupStart()
                ->where('sale_start', null)
                ->orWhere('sale_start <=', $now)
            ->groupEnd();

        $ticketBuilder
            ->groupStart()
                ->where('sale_end', null)
                ->orWhere('sale_end >=', $now)
            ->groupEnd();

        $tickets = $ticketBuilder
            ->where(
                'quota > reserved_qty + sold_qty',
                null,
                false
            )
            ->orderBy('price', 'ASC')
            ->findAll();

        // Jika tidak ada tiket yang tersedia,
        // event tidak dapat dibuka.
        if (empty($tickets)) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Event tidak tersedia karena masa penjualan tiket telah berakhir atau tiket sudah habis.'
                ]);
        }

        foreach ($tickets as &$ticket) {
            $ticket['available_qty'] =
                (int) $ticket['quota']
                - (int) $ticket['reserved_qty']
                - (int) $ticket['sold_qty'];
        }

        unset($ticket);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Detail event berhasil diambil.',
            'data' => [
                'event' => $event,
                'tickets' => $tickets
            ]
        ]);
    }


    /**
     * Mengambil kategori tiket yang masih dijual.
     */
    public function tickets($id)
    {
        $eventModel = new EventModel();
        $ticketModel = new TicketCategoryModel();

        $event = $eventModel
            ->where('id', $id)
            ->where('status', 'published')
            ->first();

        if (!$event) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Event tidak ditemukan.'
                ]);
        }

        $now = date('Y-m-d H:i:s');

        $ticketBuilder = $ticketModel
            ->where('event_id', $id)
            ->where('status', 'active');

        $ticketBuilder
            ->groupStart()
                ->where('sale_start', null)
                ->orWhere('sale_start <=', $now)
            ->groupEnd();

        $ticketBuilder
            ->groupStart()
                ->where('sale_end', null)
                ->orWhere('sale_end >=', $now)
            ->groupEnd();

        $tickets = $ticketBuilder
            ->where(
                'quota > reserved_qty + sold_qty',
                null,
                false
            )
            ->orderBy('price', 'ASC')
            ->findAll();

        foreach ($tickets as &$ticket) {
            $ticket['available_qty'] =
                (int) $ticket['quota']
                - (int) $ticket['reserved_qty']
                - (int) $ticket['sold_qty'];
        }

        unset($ticket);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Kategori tiket berhasil diambil.',
            'data' => $tickets
        ]);
    }
}
