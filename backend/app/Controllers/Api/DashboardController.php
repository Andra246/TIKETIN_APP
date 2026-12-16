<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index()
    {
        $userId = $this->request->userId;
        $db = \Config\Database::connect();

        // =====================================
        // 1. PROSES BOOKING YANG SUDAH EXPIRED
        // =====================================

        $this->expireCustomerBookings($db, $userId);

        // =====================================
        // 2. STATISTIK BOOKING CUSTOMER
        // =====================================

        $statistics = $db->table('bookings')
            ->select("
                COUNT(*) AS total_bookings,

                SUM(
                    CASE
                        WHEN status = 'paid' THEN 1
                        ELSE 0
                    END
                ) AS paid_bookings,

                SUM(
                    CASE
                        WHEN status = 'pending' THEN 1
                        ELSE 0
                    END
                ) AS pending_bookings,

                SUM(
                    CASE
                        WHEN status = 'expired' THEN 1
                        ELSE 0
                    END
                ) AS expired_bookings,

                COALESCE(
                    SUM(
                        CASE
                            WHEN status = 'paid' THEN total_amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS total_spending
            ")
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        // =====================================
        // 3. RECENT BOOKINGS
        // =====================================

        $recentBookings = $db->table('bookings')
            ->select("
                bookings.id,
                bookings.booking_code,
                bookings.booking_date,
                bookings.total_amount,
                bookings.status,
                events.event_name,
                events.event_date,
                events.venue
            ")
            ->join(
                'events',
                'events.id = bookings.event_id'
            )
            ->where('bookings.user_id', $userId)
            ->orderBy('bookings.booking_date', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // =====================================
        // 4. FORMAT DATA
        // =====================================

        $data = [
            'statistics' => [
                'total_bookings' => (int) ($statistics['total_bookings'] ?? 0),
                'paid_bookings' => (int) ($statistics['paid_bookings'] ?? 0),
                'pending_bookings' => (int) ($statistics['pending_bookings'] ?? 0),
                'expired_bookings' => (int) ($statistics['expired_bookings'] ?? 0),
                'total_spending' => (float) ($statistics['total_spending'] ?? 0),
            ],

            'recent_bookings' => $recentBookings,
        ];

        // =====================================
        // 5. RESPONSE JSON
        // =====================================

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Dashboard berhasil diambil.',
            'data' => $data,
        ]);
    }

    // =====================================
    // PROSES EXPIRED BOOKING CUSTOMER
    // =====================================

    private function expireCustomerBookings($db, $userId)
    {
        // Waktu sekarang dalam UTC karena expired_at disimpan dalam UTC.
        $now = gmdate('Y-m-d H:i:s');

        // Ambil booking pending milik customer yang sudah melewati batas waktu.
        $expiredBookings = $db->table('bookings')
            ->select('id')
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->where('expired_at <=', $now)
            ->get()
            ->getResultArray();

        foreach ($expiredBookings as $item) {
            $db->transBegin();

            try {
                $bookingId = $item['id'];

                // Lock booking agar tidak diproses bersamaan.
                $booking = $db->query(
                    "SELECT id, status, expired_at
                     FROM bookings
                     WHERE id = ?
                     AND user_id = ?
                     FOR UPDATE",
                    [$bookingId, $userId]
                )->getRowArray();

                // Periksa ulang status dan waktu expired.
                if (
                    !$booking ||
                    $booking['status'] !== 'pending' ||
                    $booking['expired_at'] > $now
                ) {
                    $db->transRollback();
                    continue;
                }

                // Lock booking items.
                $bookingItems = $db->query(
                    "SELECT ticket_category_id, quantity
                     FROM booking_items
                     WHERE booking_id = ?
                     FOR UPDATE",
                    [$bookingId]
                )->getResultArray();

                // Kelompokkan jumlah tiket berdasarkan kategori.
                $reservedTickets = [];

                foreach ($bookingItems as $bookingItem) {
                    $categoryId = $bookingItem['ticket_category_id'];
                    $quantity = (int) $bookingItem['quantity'];

                    if (!isset($reservedTickets[$categoryId])) {
                        $reservedTickets[$categoryId] = 0;
                    }

                    $reservedTickets[$categoryId] += $quantity;
                }

                // Kembalikan stok tiket yang sebelumnya di-reserve.
                foreach ($reservedTickets as $categoryId => $quantity) {

                    // Lock kategori tiket.
                    $db->query(
                        "SELECT id
                         FROM ticket_categories
                         WHERE id = ?
                         FOR UPDATE",
                        [$categoryId]
                    );

                    // Kurangi reserved_qty sesuai jumlah tiket booking.
                    $db->query(
                        "UPDATE ticket_categories
                         SET reserved_qty = GREATEST(reserved_qty - ?, 0)
                         WHERE id = ?",
                        [$quantity, $categoryId]
                    );
                }

                // Ubah status booking menjadi expired.
                $db->table('bookings')
                    ->where('id', $bookingId)
                    ->update([
                        'status' => 'expired',
                    ]);

                // Ubah status payment menjadi expired.
                $db->table('payments')
                    ->where('booking_id', $bookingId)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'expired',
                    ]);

                $db->transCommit();

            } catch (\Throwable $e) {

                $db->transRollback();

                log_message(
                    'error',
                    'Gagal memproses expired booking ID ' .
                    $item['id'] . ': ' . $e->getMessage()
                );
            }
        }
    }
}
