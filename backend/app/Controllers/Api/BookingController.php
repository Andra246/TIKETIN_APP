<?php

namespace App\Controllers\Api;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use App\Controllers\BaseController;

class BookingController extends BaseController
{
    public function index()
    {
        // ID Customer diperoleh dari token autentikasi
        $userId = $this->request->userId;

        $db = \Config\Database::connect();

        // Ambil seluruh booking milik Customer
        $bookings = $db->table('bookings')
            ->select([
                'bookings.id',
                'bookings.booking_code',
                'bookings.booking_date',
                'bookings.subtotal',
                'bookings.admin_fee',
                'bookings.discount',
                'bookings.total_amount',
                'bookings.status',
                'bookings.expired_at',
                'events.event_name',
                'events.event_date',
                'events.venue',
            ])
            ->join(
                'events',
                'events.id = bookings.event_id'
            )
            ->where('bookings.user_id', $userId)
            ->orderBy('bookings.booking_date', 'DESC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data booking berhasil diambil.',
            'data' => [
                'total' => count($bookings),
                'bookings' => $bookings,
            ],
        ]);
    }


    public function tickets()
    {
        // ID Customer diperoleh dari token autentikasi
        $userId = $this->request->userId;

        $db = \Config\Database::connect();

        // Ambil seluruh e-ticket milik Customer
        $tickets = $db->table('e_tickets')
            ->select([
                'e_tickets.id',
                'e_tickets.ticket_code',
                'e_tickets.attendee_name',
                'e_tickets.attendee_email',
                'e_tickets.qr_token',
                'e_tickets.status AS ticket_status',
                'e_tickets.issued_at',

                'booking_items.quantity',

                'ticket_categories.ticket_name',

                'bookings.id AS booking_id',
                'bookings.booking_code',
                'bookings.status AS booking_status',

                'events.event_name',
                'events.event_date',
                'events.venue',
            ])
            ->join(
                'booking_items',
                'booking_items.id = e_tickets.booking_item_id'
            )
            ->join(
                'bookings',
                'bookings.id = booking_items.booking_id'
            )
            ->join(
                'ticket_categories',
                'ticket_categories.id = booking_items.ticket_category_id'
            )
            ->join(
                'events',
                'events.id = bookings.event_id'
            )
            ->where('bookings.user_id', $userId)
            ->where('bookings.status', 'paid')
            ->orderBy('e_tickets.issued_at', 'DESC')
            ->get()
            ->getResultArray();

        // Generate QR Code berdasarkan qr_token asli
        $writer = new SvgWriter();

        foreach ($tickets as &$ticket) {
            if (!empty($ticket['qr_token'])) {
                $qrCode = QrCode::create($ticket['qr_token'])
                    ->setSize(250)
                    ->setMargin(10);

                $result = $writer->write($qrCode);

                // Kirim SVG sebagai string untuk React Native
                $ticket['qr_svg'] = $result->getString();
            } else {
                $ticket['qr_svg'] = null;
            }

            // Token tidak perlu ditampilkan secara terpisah di aplikasi
            unset($ticket['qr_token']);
        }

        unset($ticket);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data e-ticket berhasil diambil.',
            'data' => [
                'total' => count($tickets),
                'tickets' => $tickets,
            ],
        ]);
    }


    public function create()
    {
        // Identitas customer dari Bearer Token
        $userId = $this->request->userId;

        $ticketCategoryId = filter_var(
            $this->request->getJSON(true)['ticket_category_id']
                ?? $this->request->getPost('ticket_category_id'),
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $this->request->getJSON(true)['quantity']
                ?? $this->request->getPost('quantity'),
            FILTER_VALIDATE_INT
        );

        if (
            $ticketCategoryId === false ||
            $ticketCategoryId <= 0 ||
            $quantity === false ||
            $quantity <= 0
        ) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Data pemesanan tidak valid.'
                ]);
        }

        $db = \Config\Database::connect();

        try {
            $db->transBegin();

            // Kunci kategori tiket agar tidak terjadi overselling
            $ticket = $db->query(
                'SELECT * FROM ticket_categories
                 WHERE id = ?
                 FOR UPDATE',
                [$ticketCategoryId]
            )->getRowArray();

            if (!$ticket || $ticket['status'] !== 'active') {
                throw new \RuntimeException(
                    'Kategori tiket tidak tersedia.'
                );
            }

            // Periksa event
            $event = $db->table('events')
                ->where('id', $ticket['event_id'])
                ->where('status', 'published')
                ->get()
                ->getRowArray();

            if (!$event) {
                throw new \RuntimeException(
                    'Event tidak tersedia.'
                );
            }

            $now = date('Y-m-d H:i:s');

            // Periksa periode penjualan
            if (
                !empty($ticket['sale_start']) &&
                $now < $ticket['sale_start']
            ) {
                throw new \RuntimeException(
                    'Penjualan tiket belum dimulai.'
                );
            }

            if (
                !empty($ticket['sale_end']) &&
                $now > $ticket['sale_end']
            ) {
                throw new \RuntimeException(
                    'Masa penjualan tiket sudah berakhir.'
                );
            }

            // Periksa batas pembelian
            $maxPerOrder = (int) $ticket['max_per_order'];

            if ($quantity > $maxPerOrder) {
                throw new \RuntimeException(
                    'Jumlah tiket melebihi batas pembelian.'
                );
            }

            // Periksa kuota tersedia
            $remainingQuota =
                (int) $ticket['quota']
                - (int) $ticket['reserved_qty']
                - (int) $ticket['sold_qty'];

            if (
                $remainingQuota <= 0 ||
                $quantity > $remainingQuota
            ) {
                throw new \RuntimeException(
                    'Stok tiket tidak mencukupi.'
                );
            }

            // Harga selalu berasal dari database
            $unitPrice = (float) $ticket['price'];
            $subtotal = $unitPrice * $quantity;

            $bookingCode = 'TKT-' . date('YmdHis') . '-'
                . strtoupper(bin2hex(random_bytes(4)));

            $expiredAt = date(
                'Y-m-d H:i:s',
                strtotime('+15 minutes')
            );

            // Simpan booking utama
            $db->table('bookings')->insert([
                'booking_code' => $bookingCode,
                'user_id' => $userId,
                'event_id' => $event['id'],
                'booking_date' => $now,
                'subtotal' => $subtotal,
                'admin_fee' => 0,
                'discount' => 0,
                'total_amount' => $subtotal,
                'status' => 'pending',
                'expired_at' => $expiredAt
            ]);

            $bookingId = $db->insertID();

            if (!$bookingId) {
                throw new \RuntimeException(
                    'Gagal menyimpan booking.'
                );
            }

            // Simpan detail booking
            $db->table('booking_items')->insert([
                'booking_id' => $bookingId,
                'ticket_category_id' => $ticket['id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal
            ]);

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Transaksi database gagal.'
                );
            }

            // Tambahkan kuota yang di-reserve
            $db->table('ticket_categories')
                ->where('id', $ticket['id'])
                ->update([
                    'reserved_qty' =>
                        (int) $ticket['reserved_qty'] + $quantity,
                    'updated_at' => $now
                ]);

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Gagal memperbarui kuota tiket.'
                );
            }

            $db->transCommit();

            return $this->response
                ->setStatusCode(201)
                ->setJSON([
                    'status' => 'success',
                    'message' => 'Booking berhasil dibuat.',
                    'data' => [
                        'booking_id' => $bookingId,
                        'booking_code' => $bookingCode,
                        'event_name' => $event['event_name'],
                        'ticket_name' => $ticket['ticket_name'],
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'subtotal' => $subtotal,
                        'total_amount' => $subtotal,
                        'status' => 'pending',
                        'expired_at' => $expiredAt
                    ]
                ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'Mobile booking error: ' . $e->getMessage()
            );

            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
        }
    }

}
