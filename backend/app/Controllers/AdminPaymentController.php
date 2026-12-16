<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class AdminPaymentController extends BaseController
{
    // DAFTAR PEMBAYARAN
    public function index()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 1) {
            return redirect()->to('/')
                ->with('error', 'Kamu tidak memiliki akses.');
        }

        $db = \Config\Database::connect();

        $payments = $db->table('payments')
            ->select('
                payments.*,
                bookings.booking_code,
                bookings.status AS booking_status,
                users.name AS customer_name,
                users.email AS customer_email
            ')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('users', 'users.id = bookings.user_id')
            ->orderBy('payments.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/payments', [
            'payments' => $payments
        ]);
    }

    // VERIFIKASI PEMBAYARAN
    public function verify($paymentId)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 1) {
            return redirect()->to('/')
                ->with('error', 'Kamu tidak memiliki akses.');
        }

        $db = \Config\Database::connect();

        try {
            $db->transBegin();

            // 1. Kunci pembayaran
            $payment = $db->query(
                "SELECT * FROM payments WHERE id = ? FOR UPDATE",
                [$paymentId]
            )->getRowArray();

            if (!$payment || $payment['status'] !== 'pending') {
                throw new \RuntimeException(
                    'Pembayaran tidak ditemukan atau sudah diproses.'
                );
            }

            // 2. Kunci booking
            $booking = $db->query(
                "SELECT * FROM bookings WHERE id = ? FOR UPDATE",
                [$payment['booking_id']]
            )->getRowArray();

            if (
                !$booking ||
                $booking['status'] !== 'pending' ||
                empty($booking['expired_at']) ||
                $booking['expired_at'] <= date('Y-m-d H:i:s')
            ) {
                throw new \RuntimeException(
                    'Booking sudah kedaluwarsa atau tidak dapat dibayar.'
                );
            }

            // 3. Periksa nominal pembayaran
            if (
                round((float) $payment['amount'], 2) !==
                round((float) $booking['total_amount'], 2)
            ) {
                throw new \RuntimeException(
                    'Nominal pembayaran tidak sesuai dengan total booking.'
                );
            }

            // 4. Ambil detail booking
            $items = $db->query(
                "SELECT * FROM booking_items
                 WHERE booking_id = ?
                 ORDER BY ticket_category_id ASC
                 FOR UPDATE",
                [$booking['id']]
            )->getResultArray();

            if (empty($items)) {
                throw new \RuntimeException(
                    'Detail tiket booking tidak ditemukan.'
                );
            }

            // 5. Pastikan e-ticket belum pernah diterbitkan
            $existingTickets = $db->table('e_tickets')
                ->join(
                    'booking_items',
                    'booking_items.id = e_tickets.booking_item_id'
                )
                ->where('booking_items.booking_id', $booking['id'])
                ->countAllResults();

            if ($existingTickets > 0) {
                throw new \RuntimeException(
                    'E-ticket untuk booking ini sudah pernah diterbitkan.'
                );
            }

            // 6. Kelompokkan jumlah tiket berdasarkan kategori
            $reservedByCategory = [];

            foreach ($items as $item) {
                $ticketId = (int) $item['ticket_category_id'];

                if (!isset($reservedByCategory[$ticketId])) {
                    $reservedByCategory[$ticketId] = 0;
                }

                $reservedByCategory[$ticketId] +=
                    (int) $item['quantity'];
            }

            ksort($reservedByCategory);

            // 7. Kunci kategori dan pindahkan stok
            foreach ($reservedByCategory as $ticketId => $quantity) {

                $ticket = $db->query(
                    "SELECT * FROM ticket_categories
                     WHERE id = ?
                     FOR UPDATE",
                    [$ticketId]
                )->getRowArray();

                if (!$ticket) {
                    throw new \RuntimeException(
                        'Kategori tiket tidak ditemukan.'
                    );
                }

                if ((int) $ticket['reserved_qty'] < $quantity) {
                    throw new \RuntimeException(
                        'Jumlah tiket yang di-reserve tidak mencukupi.'
                    );
                }

                $updated = $db->table('ticket_categories')
                    ->where('id', $ticketId)
                    ->where('reserved_qty >=', $quantity)
                    ->update([
                        'reserved_qty' =>
                            (int) $ticket['reserved_qty'] - $quantity,

                        'sold_qty' =>
                            (int) $ticket['sold_qty'] + $quantity,

                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                if (!$updated || $db->affectedRows() !== 1) {
                    throw new \RuntimeException(
                        'Gagal memperbarui stok kategori tiket.'
                    );
                }
            }

            // 8. Perbarui status pembayaran
            $db->table('payments')
                ->where('id', $paymentId)
                ->where('status', 'pending')
                ->update([
                    'status' => 'success',
                    'paid_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($db->affectedRows() !== 1) {
                throw new \RuntimeException(
                    'Gagal memperbarui status pembayaran.'
                );
            }

            // 9. Perbarui status booking
            $db->table('bookings')
                ->where('id', $booking['id'])
                ->where('status', 'pending')
                ->update([
                    'status' => 'paid',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($db->affectedRows() !== 1) {
                throw new \RuntimeException(
                    'Gagal memperbarui status booking.'
                );
            }

            // 10. Ambil data customer
            $customer = $db->table('users')
                ->where('id', $booking['user_id'])
                ->get()
                ->getRowArray();

            if (!$customer) {
                throw new \RuntimeException(
                    'Data customer tidak ditemukan.'
                );
            }

            // 11. Buat satu e-ticket untuk setiap tiket
            foreach ($items as $item) {

                for ($i = 0; $i < (int) $item['quantity']; $i++) {

                    $ticketCode = 'TKT-' .
                        date('Ymd') . '-' .
                        strtoupper(bin2hex(random_bytes(5)));

                    $qrToken = bin2hex(random_bytes(32));

                    $inserted = $db->table('e_tickets')->insert([
                        'booking_item_id' => $item['id'],
                        'ticket_code' => $ticketCode,
                        'attendee_name' => $customer['name'],
                        'attendee_email' => $customer['email'],
                        'qr_token' => $qrToken,
                        'status' => 'active',
                        'issued_at' => date('Y-m-d H:i:s'),
                    ]);

                    if (!$inserted) {
                        throw new \RuntimeException(
                            'Gagal menerbitkan e-ticket.'
                        );
                    }
                }
            }

            // 12. Periksa transaksi
            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Transaksi verifikasi gagal.'
                );
            }

            $db->transCommit();

            return redirect()->back()
                ->with(
                    'success',
                    'Pembayaran berhasil diverifikasi dan e-ticket berhasil diterbitkan.'
                );

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'Payment verification error: ' . $e->getMessage()
            );

            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }
}
