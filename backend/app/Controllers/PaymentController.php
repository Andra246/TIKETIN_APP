<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class PaymentController extends BaseController
{
    // HALAMAN PEMBAYARAN
    public function show($bookingCode)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 2) {
            return redirect()->to('/')
                ->with('error', 'Halaman ini hanya untuk Customer.');
        }

        $db = \Config\Database::connect();

        $booking = $db->table('bookings')
            ->where('booking_code', $bookingCode)
            ->where('user_id', session()->get('user_id'))
            ->get()
            ->getRowArray();

        if (!$booking) {
            return redirect()->to('/')
                ->with('error', 'Booking tidak ditemukan.');
        }

        if ($booking['status'] === 'paid') {
            return redirect()->to('/customer/tickets')
                ->with('success', 'Pembayaran sudah berhasil.');
        }

        if (
            $booking['status'] !== 'pending' ||
            empty($booking['expired_at']) ||
            $booking['expired_at'] <= date('Y-m-d H:i:s')
        ) {
            return redirect()->to('/customer/bookings')
                ->with('error', 'Booking sudah kedaluwarsa atau tidak tersedia.');
        }

        $event = $db->table('events')
            ->where('id', $booking['event_id'])
            ->get()
            ->getRowArray();

        $items = $db->table('booking_items')
            ->select('booking_items.*, ticket_categories.ticket_name')
            ->join(
                'ticket_categories',
                'ticket_categories.id = booking_items.ticket_category_id'
            )
            ->where('booking_id', $booking['id'])
            ->get()
            ->getResultArray();

        $payment = $db->table('payments')
            ->where('booking_id', $booking['id'])
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return view('payment/index', [
            'booking' => $booking,
            'event' => $event,
            'items' => $items,
            'payment' => $payment
        ]);
    }


    // MEMBUAT DATA PEMBAYARAN
    public function create()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 2) {
            return redirect()->to('/')
                ->with('error', 'Hanya Customer yang dapat membayar.');
        }

        $bookingCode = trim(
            (string) $this->request->getPost('booking_code')
        );

        $paymentMethod = $this->request->getPost('payment_method');

        $allowedMethods = [
            'bank_transfer',
            'e_wallet'
        ];

        if (
            $bookingCode === '' ||
            !in_array($paymentMethod, $allowedMethods, true)
        ) {
            return redirect()->back()
                ->with('error', 'Data pembayaran tidak valid.');
        }

        $db = \Config\Database::connect();

        try {
            $db->transBegin();

            $booking = $db->query(
                "SELECT * FROM bookings
                 WHERE booking_code = ?
                 AND user_id = ?
                 FOR UPDATE",
                [
                    $bookingCode,
                    session()->get('user_id')
                ]
            )->getRowArray();

            if (!$booking) {
                throw new \RuntimeException(
                    'Booking tidak ditemukan.'
                );
            }

            if ($booking['status'] === 'paid') {
                $db->transCommit();

                return redirect()->to('/customer/tickets')
                    ->with('success', 'Booking sudah dibayar.');
            }

            if (
                $booking['status'] !== 'pending' ||
                empty($booking['expired_at']) ||
                $booking['expired_at'] <= date('Y-m-d H:i:s')
            ) {
                throw new \RuntimeException(
                    'Booking sudah kedaluwarsa atau tidak tersedia.'
                );
            }

            $existingPayment = $db->table('payments')
                ->where('booking_id', $booking['id'])
                ->get()
                ->getRowArray();

            // Jika pembayaran sudah pernah dibuat, gunakan data tersebut.
            if ($existingPayment) {
                $db->transCommit();

                if ($existingPayment['status'] === 'success') {
                    return redirect()->to('/customer/tickets')
                        ->with('success', 'Pembayaran sudah berhasil.');
                }

                return redirect()->to('/payment/' . $bookingCode);
            }

            $db->table('payments')->insert([
                'booking_id' => $booking['id'],
                'payment_method' => $paymentMethod,
                'payment_reference' => null,
                'amount' => $booking['total_amount'],
                'status' => 'pending',
                'paid_at' => null
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Gagal membuat pembayaran.'
                );
            }

            $db->transCommit();

            return redirect()->to('/payment/' . $bookingCode)
                ->with('success', 'Silakan lanjutkan simulasi pembayaran.');

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message('error', 'Payment error: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }


    // SIMULASI PEMBAYARAN BERHASIL
    public function confirm()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 2) {
            return redirect()->to('/')
                ->with('error', 'Hanya Customer yang dapat membayar.');
        }

        $bookingCode = trim(
            (string) $this->request->getPost('booking_code')
        );

        if ($bookingCode === '') {
            return redirect()->back()
                ->with('error', 'Kode booking tidak valid.');
        }

        $db = \Config\Database::connect();

        try {
            $db->transBegin();

            // Kunci booking
            $booking = $db->query(
                "SELECT * FROM bookings
                 WHERE booking_code = ?
                 AND user_id = ?
                 FOR UPDATE",
                [
                    $bookingCode,
                    session()->get('user_id')
                ]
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

            if (
                $booking['status'] !== 'pending' ||
                empty($booking['expired_at']) ||
                $booking['expired_at'] <= date('Y-m-d H:i:s')
            ) {
                throw new \RuntimeException(
                    'Booking sudah kedaluwarsa.'
                );
            }

            // Kunci data pembayaran
            $payment = $db->query(
                "SELECT * FROM payments
                 WHERE booking_id = ?
                 FOR UPDATE",
                [$booking['id']]
            )->getRowArray();

            if (!$payment) {
                throw new \RuntimeException(
                    'Data pembayaran tidak ditemukan.'
                );
            }

            if ($payment['status'] !== 'pending') {
                throw new \RuntimeException(
                    'Pembayaran tidak dalam status pending.'
                );
            }

            if ((float) $payment['amount'] !== (float) $booking['total_amount']) {
                throw new \RuntimeException(
                    'Nominal pembayaran tidak sesuai.'
                );
            }

            // Ambil item booking
            $items = $db->table('booking_items')
                ->where('booking_id', $booking['id'])
                ->get()
                ->getResultArray();

            if (empty($items)) {
                throw new \RuntimeException(
                    'Item booking tidak ditemukan.'
                );
            }

            // Pindahkan kuota reserved menjadi sold
            foreach ($items as $item) {

                $quantity = (int) $item['quantity'];
                $categoryId = (int) $item['ticket_category_id'];

                $category = $db->query(
                    "SELECT * FROM ticket_categories
                     WHERE id = ?
                     FOR UPDATE",
                    [$categoryId]
                )->getRowArray();

                if (!$category) {
                    throw new \RuntimeException(
                        'Kategori tiket tidak ditemukan.'
                    );
                }

                if ((int) $category['reserved_qty'] < $quantity) {
                    throw new \RuntimeException(
                        'Jumlah reservasi tiket tidak valid.'
                    );
                }

                $db->table('ticket_categories')
                    ->where('id', $categoryId)
                    ->update([
                        'reserved_qty' => (int) $category['reserved_qty'] - $quantity,
                        'sold_qty' => (int) $category['sold_qty'] + $quantity,
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);

                // Buat e-ticket untuk setiap tiket
                for ($i = 0; $i < $quantity; $i++) {

                    $ticketCode = 'TKT-' . strtoupper(bin2hex(random_bytes(5)));
                    $qrToken = bin2hex(random_bytes(32));

                    $attendeeName = session()->get('user_name');
                    $attendeeEmail = session()->get('user_email');

                    if (empty($attendeeName) || empty($attendeeEmail)) {
                        throw new \RuntimeException(
                            'Data nama atau email Customer tidak ditemukan.'
                        );
                    }
                    $db->table('e_tickets')->insert([
                        'booking_item_id' => $item['id'],
                        'ticket_code' => $ticketCode,
                        'attendee_name' => $attendeeName,
                        'attendee_email' => $attendeeEmail,
                        'qr_token' => $qrToken,
                        'status' => 'active',
                        'issued_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }

            // Update pembayaran menjadi berhasil
            $db->table('payments')
                ->where('id', $payment['id'])
                ->update([
                    'status' => 'success',
                    'payment_reference' => 'SIM-' . strtoupper(bin2hex(random_bytes(5))),
                    'paid_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            // Update booking menjadi paid
            $db->table('bookings')
                ->where('id', $booking['id'])
                ->update([
                    'status' => 'paid',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Gagal memproses pembayaran.'
                );
            }

            $db->transCommit();

            return redirect()->to('/customer/tickets')
                ->with('success', 'Pembayaran berhasil! E-ticket kamu sudah diterbitkan.');

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message('error', 'Payment confirmation error: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }
}
