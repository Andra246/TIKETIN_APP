<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class CheckoutController extends BaseController
{
    public function index()
    {
        // Pastikan Customer sudah login
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        // Checkout hanya untuk Customer (role_id = 2)
        if ((int) session()->get('role_id') !== 2) {
            return redirect()->to('/')
                ->with('error', 'Hanya Customer yang dapat melakukan pembelian.');
        }

        // Checkout hanya menerima POST
        if (!$this->request->is('post')) {
            return redirect()->to('/');
        }

        $ticketCategoryId = filter_var(
            $this->request->getPost('ticket_category_id'),
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $this->request->getPost('quantity'),
            FILTER_VALIDATE_INT
        );

        if (
            $ticketCategoryId === false ||
            $ticketCategoryId <= 0 ||
            $quantity === false ||
            $quantity <= 0
        ) {
            return redirect()->back()
                ->with('error', 'Pilihan tiket atau jumlah pembelian tidak valid.');
        }

        $ticketModel = new TicketCategoryModel();
        $eventModel = new EventModel();

        // Ambil kategori tiket yang aktif
        $ticket = $ticketModel
            ->where('id', $ticketCategoryId)
            ->where('status', 'active')
            ->first();

        if (!$ticket) {
            return redirect()->back()
                ->with('error', 'Kategori tiket tidak ditemukan atau tidak aktif.');
        }

        // Ambil event yang terkait
        $event = $eventModel
            ->where('id', $ticket['event_id'])
            ->where('status', 'published')
            ->first();

        if (!$event) {
            return redirect()->to('/')
                ->with('error', 'Event tidak tersedia.');
        }

        // Periksa periode penjualan
        $now = time();

        if (!empty($ticket['sale_start'])) {
            $saleStart = strtotime($ticket['sale_start']);

            if ($saleStart !== false && $now < $saleStart) {
                return redirect()->to('/events/' . $event['slug'])
                    ->with('error', 'Penjualan tiket belum dimulai.');
            }
        }

        if (!empty($ticket['sale_end'])) {
            $saleEnd = strtotime($ticket['sale_end']);

            if ($saleEnd !== false && $now > $saleEnd) {
                return redirect()->to('/events/' . $event['slug'])
                    ->with('error', 'Masa penjualan tiket sudah berakhir.');
            }
        }

        // Hitung stok tersedia
        $remainingQuota =
            (int) $ticket['quota']
            - (int) $ticket['reserved_qty']
            - (int) $ticket['sold_qty'];

        $maxPerOrder = (int) $ticket['max_per_order'];

        if ($remainingQuota <= 0) {
            return redirect()->to('/events/' . $event['slug'])
                ->with('error', 'Maaf, tiket sudah habis.');
        }

        if ($quantity > $maxPerOrder) {
            return redirect()->to('/events/' . $event['slug'])
                ->with('error', 'Jumlah tiket melebihi batas pembelian per pesanan.');
        }

        if ($quantity > $remainingQuota) {
            return redirect()->to('/events/' . $event['slug'])
                ->with('error', 'Stok tiket tidak mencukupi.');
        }

        // Harga diambil langsung dari database
        $unitPrice = (float) $ticket['price'];
        $subtotal = $unitPrice * $quantity;

        return view('booking/checkout', [
            'event' => $event,
            'ticket' => $ticket,
            'quantity' => $quantity,
            'unitPrice' => $unitPrice,
            'subtotal' => $subtotal,
        ]);
    }
}
