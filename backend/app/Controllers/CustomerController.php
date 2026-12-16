<?php

namespace App\Controllers;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use App\Controllers\BaseController;
use Config\Database;

class CustomerController extends BaseController
{
    private function checkCustomer()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 2) {
            return redirect()->to('/')
                ->with('error', 'Halaman ini hanya untuk Customer.');
        }

        return null;
    }

    // ==========================================
    // PROSES OTOMATIS BOOKING EXPIRED
    // ==========================================
    private function expireCustomerBookings($db, $userId)
    {
        $now = date('Y-m-d H:i:s');

        // Cari booking pending milik customer yang sudah melewati expired_at
        $expiredBookings = $db->table('bookings')
            ->select('id')
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->where('expired_at <=', $now)
            ->get()
            ->getResultArray();

        $processed = 0;

        foreach ($expiredBookings as $candidate) {
            try {
                $db->transBegin();

                // Kunci booking agar tidak diproses bersamaan
                $booking = $db->query(
                    "SELECT * FROM bookings
                     WHERE id = ?
                     AND user_id = ?
                     FOR UPDATE",
                    [$candidate['id'], $userId]
                )->getRowArray();

                // Periksa ulang status dan waktu expired
                if (
                    !$booking ||
                    $booking['status'] !== 'pending' ||
                    empty($booking['expired_at']) ||
                    $booking['expired_at'] > date('Y-m-d H:i:s')
                ) {
                    $db->transRollback();
                    continue;
                }

                // Ambil detail item booking
                $items = $db->query(
                    "SELECT * FROM booking_items
                     WHERE booking_id = ?
                     ORDER BY ticket_category_id ASC",
                    [$booking['id']]
                )->getResultArray();

                if (empty($items)) {
                    throw new \RuntimeException(
                        'Detail booking tidak ditemukan.'
                    );
                }

                // Kelompokkan jumlah tiket berdasarkan kategori
                $reservedByCategory = [];

                foreach ($items as $item) {
                    $ticketId = (int) $item['ticket_category_id'];

                    $reservedByCategory[$ticketId] =
                        ($reservedByCategory[$ticketId] ?? 0)
                        + (int) $item['quantity'];
                }

                ksort($reservedByCategory);

                // Kembalikan reserved quantity
                foreach ($reservedByCategory as $ticketId => $quantity) {
                    $ticket = $db->query(
                        "SELECT * FROM ticket_categories
                         WHERE id = ?
                         FOR UPDATE",
                        [$ticketId]
                    )->getRowArray();

                    if (
                        !$ticket ||
                        (int) $ticket['reserved_qty'] < $quantity
                    ) {
                        throw new \RuntimeException(
                            'Stok reserved tidak sesuai.'
                        );
                    }

                    $db->table('ticket_categories')
                        ->where('id', $ticketId)
                        ->update([
                            'reserved_qty' =>
                                (int) $ticket['reserved_qty'] - $quantity,
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                }

                // Ubah status booking menjadi expired
                $db->table('bookings')
                    ->where('id', $booking['id'])
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'expired',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                // Ubah status payment menjadi expired
                $db->table('payments')
                    ->where('booking_id', $booking['id'])
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'expired',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException(
                        'Transaksi gagal.'
                    );
                }

                $db->transCommit();
                $processed++;

            } catch (\Throwable $e) {
                $db->transRollback();

                log_message(
                    'error',
                    'Customer booking expiration error: '
                    . $e->getMessage()
                );
            }
        }

        return $processed;
    }

    // ==========================================
    // HALAMAN MY E-TICKETS
    // ==========================================
    public function tickets()
    {
        $access = $this->checkCustomer();

        if ($access !== null) {
            return $access;
        }

        $db = Database::connect();

        $tickets = $db->table('e_tickets')
            ->select('
                e_tickets.*,
                booking_items.quantity,
                ticket_categories.ticket_name,
                events.event_name,
                events.event_date,
                events.venue,
                bookings.booking_code
            ')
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
            ->where('bookings.user_id', session()->get('user_id'))
            ->orderBy('e_tickets.issued_at', 'DESC')
            ->get()
            ->getResultArray();

        // Membuat QR Code untuk setiap tiket
        $writer = new SvgWriter();

        foreach ($tickets as &$ticket) {
            if (!empty($ticket['qr_token'])) {
                $qrCode = QrCode::create($ticket['qr_token'])
                    ->setSize(180)
                    ->setMargin(10);

                $result = $writer->write($qrCode);

                $ticket['qr_image'] = $result->getDataUri();
            } else {
                $ticket['qr_image'] = null;
            }
        }

        unset($ticket);

        return view('customer/tickets', [
            'tickets' => $tickets
        ]);
    }

    // ==========================================
    // CUSTOMER DASHBOARD
    // ==========================================
    public function dashboard()
    {
        $access = $this->checkCustomer();

        if ($access !== null) {
            return $access;
        }

        $db = Database::connect();
        $userId = session()->get('user_id');

        // Proses booking yang sudah melewati expired_at
        $this->expireCustomerBookings($db, $userId);

        // Total seluruh booking
        $totalBookings = $db->table('bookings')
            ->where('user_id', $userId)
            ->countAllResults();

        // Booking yang sudah dibayar
        $paidBookings = $db->table('bookings')
            ->where('user_id', $userId)
            ->where('status', 'paid')
            ->countAllResults();

        // Booking yang masih menunggu pembayaran
        $pendingBookings = $db->table('bookings')
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->countAllResults();

        // Booking yang sudah expired
        $expiredBookings = $db->table('bookings')
            ->where('user_id', $userId)
            ->where('status', 'expired')
            ->countAllResults();

        // Total pengeluaran dari booking yang sudah dibayar
        $expenseResult = $db->table('bookings')
            ->selectSum('total_amount', 'total_expense')
            ->where('user_id', $userId)
            ->where('status', 'paid')
            ->get()
            ->getRowArray();

        $totalExpense = $expenseResult['total_expense'] ?? 0;

        // Riwayat booking terbaru
        $recentBookings = $db->table('bookings')
            ->select('bookings.*, events.event_name, events.poster')
            ->join(
                'events',
                'events.id = bookings.event_id'
            )
            ->where('bookings.user_id', $userId)
            ->orderBy('bookings.created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('customer/dashboard', [
            'totalBookings' => $totalBookings,
            'paidBookings' => $paidBookings,
            'pendingBookings' => $pendingBookings,
            'expiredBookings' => $expiredBookings,
            'totalExpense' => $totalExpense,
            'recentBookings' => $recentBookings,
        ]);
    }

    // ==========================================
    // HALAMAN MY BOOKINGS
    // ==========================================
    public function bookings()
    {
        $access = $this->checkCustomer();

        if ($access !== null) {
            return $access;
        }

        $db = Database::connect();

        $bookings = $db->table('bookings')
            ->select('
                bookings.*,
                events.event_name,
                events.slug
            ')
            ->join(
                'events',
                'events.id = bookings.event_id'
            )
            ->where(
                'bookings.user_id',
                session()->get('user_id')
            )
            ->orderBy('bookings.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('customer/bookings', [
            'bookings' => $bookings
        ]);
    }
}
