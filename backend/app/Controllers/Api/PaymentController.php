<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class PaymentController extends BaseController
{
    /**
     * Membuat pembayaran untuk booking.
     * Metode: bank_transfer / e_wallet.
     */
    public function create($bookingId)
    {
        $userId = $this->request->userId;

        $body = $this->request->getJSON(true) ?? [];

        $paymentMethod = $body['payment_method']
            ?? $this->request->getPost('payment_method');

        if (!in_array($paymentMethod, ['bank_transfer', 'e_wallet'], true)) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Metode pembayaran tidak valid.'
                ]);
        }

        $db = \Config\Database::connect();

        try {
            $db->transBegin();

            // Kunci booking agar tidak diproses bersamaan.
            $booking = $db->query(
                'SELECT * FROM bookings
                 WHERE id = ? AND user_id = ?
                 FOR UPDATE',
                [$bookingId, $userId]
            )->getRowArray();

            if (!$booking) {
                throw new \RuntimeException(
                    'Booking tidak ditemukan.'
                );
            }

            if ($booking['status'] === 'paid') {
                throw new \RuntimeException(
                    'Booking ini sudah dibayar.'
                );
            }

            if ($booking['status'] !== 'pending') {
                throw new \RuntimeException(
                    'Booking tidak dapat dibayar.'
                );
            }

            // Periksa batas waktu pembayaran.
            $now = date('Y-m-d H:i:s');

            if (
                !empty($booking['expired_at']) &&
                $now >= $booking['expired_at']
            ) {
                $items = $db->table('booking_items')
                    ->where('booking_id', $bookingId)
                    ->get()
                    ->getResultArray();

                foreach ($items as $item) {
                    $db->query(
                        'UPDATE ticket_categories
                         SET reserved_qty = GREATEST(
                             reserved_qty - ?, 0
                         )
                         WHERE id = ?',
                        [
                            $item['quantity'],
                            $item['ticket_category_id']
                        ]
                    );
                }

                $db->table('bookings')
                    ->where('id', $bookingId)
                    ->update([
                        'status' => 'expired'
                    ]);

                $db->table('payments')
                    ->where('booking_id', $bookingId)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'expired',
                        'updated_at' => $now
                    ]);

                if (!$db->transStatus()) {
                    throw new \RuntimeException(
                        'Gagal memperbarui status booking.'
                    );
                }

                $db->transCommit();

                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'status' => 'error',
                        'message' => 'Batas waktu pembayaran telah berakhir.'
                    ]);
            }

            // Periksa pembayaran sebelumnya.
            $payment = $db->table('payments')
                ->where('booking_id', $bookingId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            if ($payment && $payment['status'] === 'success') {
                throw new \RuntimeException(
                    'Pembayaran sudah berhasil.'
                );
            }

            $paymentReference = 'PAY-' . date('YmdHis')
                . '-' . strtoupper(bin2hex(random_bytes(4)));

            if ($payment && $payment['status'] === 'pending') {
                // Gunakan transaksi pending yang sudah ada.
                $db->table('payments')
                    ->where('id', $payment['id'])
                    ->update([
                        'payment_method' => $paymentMethod,
                        'amount' => $booking['total_amount'],
                        'updated_at' => $now
                    ]);

                $paymentId = $payment['id'];
                $paymentReference = $payment['payment_reference'];
            } else {
                // Buat transaksi baru.
                $db->table('payments')->insert([
                    'booking_id' => $bookingId,
                    'payment_reference' => $paymentReference,
                    'payment_method' => $paymentMethod,
                    'amount' => $booking['total_amount'],
                    'status' => 'pending',
                    'paid_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now
                ]);

                $paymentId = $db->insertID();
            }

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Gagal menyimpan pembayaran.'
                );
            }

            $db->transCommit();

            return $this->response
                ->setStatusCode(201)
                ->setJSON([
                    'status' => 'success',
                    'message' => 'Pembayaran berhasil dibuat.',
                    'data' => [
                        'payment_id' => $paymentId,
                        'booking_id' => (int) $bookingId,
                        'booking_code' => $booking['booking_code'],
                        'payment_reference' => $paymentReference,
                        'payment_method' => $paymentMethod,
                        'amount' => (float) $booking['total_amount'],
                        'status' => 'pending',
                        'expired_at' => $booking['expired_at']
                    ]
                ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'Create payment error: ' . $e->getMessage()
            );

            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
        }
    }


    /**
     * Simulasi pembayaran berhasil.
     * Hanya untuk kebutuhan proyek / pengujian.
     */
    public function simulateSuccess($bookingId)
    {
        $userId = $this->request->userId;

        $db = \Config\Database::connect();

        try {
            $db->transBegin();

            // Kunci booking.
            $booking = $db->query(
                'SELECT * FROM bookings
                 WHERE id = ? AND user_id = ?
                 FOR UPDATE',
                [$bookingId, $userId]
            )->getRowArray();

            if (!$booking) {
                throw new \RuntimeException(
                    'Booking tidak ditemukan.'
                );
            }

            // Jika sudah dibayar, jangan menerbitkan tiket lagi.
            if ($booking['status'] === 'paid') {
                $db->transCommit();

                return $this->response->setJSON([
                    'status' => 'success',
                    'message' => 'Booking sudah dibayar sebelumnya.',
                    'data' => [
                        'booking_id' => (int) $bookingId,
                        'booking_status' => 'paid'
                    ]
                ]);
            }

            if ($booking['status'] !== 'pending') {
                throw new \RuntimeException(
                    'Booking tidak dapat diproses.'
                );
            }

            $now = date('Y-m-d H:i:s');

            // Periksa expired_at.
            if (
                !empty($booking['expired_at']) &&
                $now >= $booking['expired_at']
            ) {
                $this->expireBooking($db, $bookingId);

                if (!$db->transStatus()) {
                    throw new \RuntimeException(
                        'Gagal memperbarui booking kedaluwarsa.'
                    );
                }

                $db->transCommit();

                return $this->response
                    ->setStatusCode(400)
                    ->setJSON([
                        'status' => 'error',
                        'message' => 'Booking sudah kedaluwarsa.'
                    ]);
            }

            // Ambil pembayaran.
            $payment = $db->query(
                'SELECT * FROM payments
                 WHERE booking_id = ?
                 AND status = ?
                 ORDER BY id DESC
                 LIMIT 1
                 FOR UPDATE',
                [$bookingId, 'pending']
            )->getRowArray();

            if (!$payment) {
                throw new \RuntimeException(
                    'Pembayaran pending tidak ditemukan. Buat pembayaran terlebih dahulu.'
                );
            }

            // Ambil detail booking.
            $items = $db->table('booking_items')
                ->where('booking_id', $bookingId)
                ->get()
                ->getResultArray();

            if (empty($items)) {
                throw new \RuntimeException(
                    'Detail tiket booking tidak ditemukan.'
                );
            }

            // Perbarui status pembayaran.
            $db->table('payments')
                ->where('id', $payment['id'])
                ->update([
                    'status' => 'success',
                    'paid_at' => $now,
                    'updated_at' => $now
                ]);

            // Perbarui status booking.
            $db->table('bookings')
                ->where('id', $bookingId)
                ->update([
                    'status' => 'paid'
                ]);

            // Ambil informasi customer.
            $user = $db->table('users')
                ->where('id', $userId)
                ->get()
                ->getRowArray();

            $attendeeName = $this->getUserValue(
                $user,
                ['name', 'user_name', 'full_name', 'username']
            );

            $attendeeEmail = $this->getUserValue(
                $user,
                ['email', 'user_email']
            );

            // Pindahkan kuota dan terbitkan e-ticket.
            foreach ($items as $item) {
                $category = $db->query(
                    'SELECT * FROM ticket_categories
                     WHERE id = ?
                     FOR UPDATE',
                    [$item['ticket_category_id']]
                )->getRowArray();

                if (!$category) {
                    throw new \RuntimeException(
                        'Kategori tiket tidak ditemukan.'
                    );
                }

                $quantity = (int) $item['quantity'];

                if ((int) $category['reserved_qty'] < $quantity) {
                    throw new \RuntimeException(
                        'Jumlah reserved tiket tidak sesuai.'
                    );
                }

                $db->table('ticket_categories')
                    ->where('id', $category['id'])
                    ->update([
                        'reserved_qty' =>
                            (int) $category['reserved_qty'] - $quantity,
                        'sold_qty' =>
                            (int) $category['sold_qty'] + $quantity,
                        'updated_at' => $now
                    ]);

                // Periksa apakah e-ticket sudah pernah diterbitkan.
                $existingTickets = $db->table('e_tickets')
                    ->where('booking_item_id', $item['id'])
                    ->countAllResults();

                if ($existingTickets > 0) {
                    continue;
                }

                // Satu e-ticket untuk setiap tiket yang dibeli.
                for ($i = 0; $i < $quantity; $i++) {
                    $ticketCode = 'ETK-' . date('YmdHis')
                        . '-' . strtoupper(bin2hex(random_bytes(5)));

                    $qrToken = bin2hex(random_bytes(32));

                    $db->table('e_tickets')->insert([
                        'booking_item_id' => $item['id'],
                        'ticket_code' => $ticketCode,
                        'attendee_name' => $attendeeName,
                        'attendee_email' => $attendeeEmail,
                        'qr_token' => $qrToken,
                        'status' => 'active',
                        'issued_at' => $now
                    ]);
                }
            }

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Gagal memproses pembayaran dan e-ticket.'
                );
            }

            $db->transCommit();

            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Pembayaran berhasil disimulasikan. E-ticket telah diterbitkan.',
                'data' => [
                    'booking_id' => (int) $bookingId,
                    'booking_code' => $booking['booking_code'],
                    'payment_reference' => $payment['payment_reference'],
                    'payment_method' => $payment['payment_method'],
                    'amount' => (float) $payment['amount'],
                    'payment_status' => 'success',
                    'booking_status' => 'paid',
                    'paid_at' => $now
                ]
            ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'Simulate payment error: ' . $e->getMessage()
            );

            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'status' => 'error',
                    'message' => $e->getMessage()
                ]);
        }
    }


    /**
     * Mengembalikan kuota jika booking kedaluwarsa.
     */
    private function expireBooking($db, $bookingId)
    {
        $items = $db->table('booking_items')
            ->where('booking_id', $bookingId)
            ->get()
            ->getResultArray();

        foreach ($items as $item) {
            $db->query(
                'UPDATE ticket_categories
                 SET reserved_qty = GREATEST(
                     reserved_qty - ?, 0
                 )
                 WHERE id = ?',
                [
                    $item['quantity'],
                    $item['ticket_category_id']
                ]
            );
        }

        $now = date('Y-m-d H:i:s');

        $db->table('bookings')
            ->where('id', $bookingId)
            ->update([
                'status' => 'expired'
            ]);

        $db->table('payments')
            ->where('booking_id', $bookingId)
            ->where('status', 'pending')
            ->update([
                'status' => 'expired',
                'updated_at' => $now
            ]);
    }


    /**
     * Mengambil nama / email berdasarkan kolom users yang tersedia.
     */
    private function getUserValue(?array $user, array $candidates): string
    {
        if (!$user) {
            return '';
        }

        foreach ($candidates as $column) {
            if (!empty($user[$column])) {
                return (string) $user[$column];
            }
        }

        return '';
    }
}
