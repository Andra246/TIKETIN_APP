<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use Config\Database;

class BookingExpirationController extends BaseController
{
    public function run()
    {
        // Hanya Admin yang boleh menjalankan proses ini
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 1) {
            return redirect()->to('/')
                ->with('error', 'Kamu tidak memiliki akses.');
        }

        $db = Database::connect();

        $expiredBookings = $db->table('bookings')
            ->select('id')
            ->where('status', 'pending')
            ->where('expired_at <=', date('Y-m-d H:i:s'))
            ->get()
            ->getResultArray();

        $processed = 0;

        foreach ($expiredBookings as $candidate) {
            try {
                $db->transBegin();

                $booking = $db->query(
                    "SELECT * FROM bookings
                     WHERE id = ?
                     FOR UPDATE",
                    [$candidate['id']]
                )->getRowArray();

                if (
                    !$booking ||
                    $booking['status'] !== 'pending' ||
                    empty($booking['expired_at']) ||
                    $booking['expired_at'] > date('Y-m-d H:i:s')
                ) {
                    $db->transRollback();
                    continue;
                }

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

                $reservedByCategory = [];

                foreach ($items as $item) {
                    $ticketId = (int) $item['ticket_category_id'];

                    $reservedByCategory[$ticketId] =
                        ($reservedByCategory[$ticketId] ?? 0)
                        + (int) $item['quantity'];
                }

                ksort($reservedByCategory);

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

                $db->table('bookings')
                    ->where('id', $booking['id'])
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'expired',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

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
                    'Expiration error: ' . $e->getMessage()
                );
            }
        }

        return redirect()->to('/admin/dashboard')
            ->with(
                'success',
                $processed . ' booking berhasil diproses sebagai expired.'
            );
    }
}
