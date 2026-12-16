<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Models\BookingModel;
use App\Models\BookingItemModel;

class BookingController extends BaseController
{
    public function create()
    {
        // Pastikan Customer sudah login
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        // Hanya Customer yang boleh booking
        if ((int) session()->get('role_id') !== 2) {
            return redirect()->to('/')
                ->with('error', 'Hanya Customer yang dapat memesan tiket.');
        }

        // Validasi input harus berupa bilangan bulat positif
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
                ->with('error', 'Data pemesanan tidak valid.');
        }

        $db = \Config\Database::connect();

        $ticketModel = new TicketCategoryModel();
        $eventModel = new EventModel();
        $bookingModel = new BookingModel();
        $bookingItemModel = new BookingItemModel();

        try {
            // Mulai transaksi
            $db->transBegin();

            // Kunci kategori tiket untuk mencegah overselling
            $ticket = $db->query(
                'SELECT * FROM ticket_categories
                 WHERE id = ?
                 FOR UPDATE',
                [$ticketCategoryId]
            )->getRowArray();

            if (!$ticket || $ticket['status'] !== 'active') {
                $db->transRollback();

                return redirect()->back()
                    ->with('error', 'Kategori tiket tidak tersedia.');
            }

            // Periksa event
            $event = $eventModel
                ->where('id', $ticket['event_id'])
                ->where('status', 'published')
                ->first();

            if (!$event) {
                $db->transRollback();

                return redirect()->back()
                    ->with('error', 'Event tidak tersedia.');
            }

            // Periksa periode penjualan
            $now = date('Y-m-d H:i:s');

            if (
                !empty($ticket['sale_start']) &&
                $now < $ticket['sale_start']
            ) {
                $db->transRollback();

                return redirect()->to('/events/' . $event['slug'])
                    ->with('error', 'Penjualan tiket belum dimulai.');
            }

            if (
                !empty($ticket['sale_end']) &&
                $now > $ticket['sale_end']
            ) {
                $db->transRollback();

                return redirect()->to('/events/' . $event['slug'])
                    ->with('error', 'Masa penjualan tiket sudah berakhir.');
            }

            // Validasi batas pembelian dan kuota
            $remainingQuota =
                (int) $ticket['quota']
                - (int) $ticket['reserved_qty']
                - (int) $ticket['sold_qty'];

            $maxPerOrder = (int) $ticket['max_per_order'];

            if ($quantity > $maxPerOrder) {
                $db->transRollback();

                return redirect()->to('/events/' . $event['slug'])
                    ->with('error', 'Jumlah tiket melebihi batas pembelian.');
            }

            if ($remainingQuota <= 0 || $quantity > $remainingQuota) {
                $db->transRollback();

                return redirect()->to('/events/' . $event['slug'])
                    ->with('error', 'Stok tiket tidak mencukupi.');
            }

            // Harga berasal dari database
            $unitPrice = (float) $ticket['price'];
            $subtotal = $unitPrice * $quantity;

            // Buat kode booking unik
            $bookingCode = 'TKT-' . date('YmdHis') . '-'
                . strtoupper(bin2hex(random_bytes(4)));

            // Masa pembayaran 15 menit
            $expiredAt = date(
                'Y-m-d H:i:s',
                strtotime('+15 minutes')
            );

            // Simpan booking utama
            $bookingId = $bookingModel->insert([
                'booking_code' => $bookingCode,
                'user_id' => session()->get('user_id'),
                'event_id' => $event['id'],
                'booking_date' => $now,
                'subtotal' => $subtotal,
                'admin_fee' => 0,
                'discount' => 0,
                'total_amount' => $subtotal,
                'status' => 'pending',
                'expired_at' => $expiredAt,
            ]);

            if (!$bookingId) {
                throw new \RuntimeException('Gagal menyimpan booking.');
            }

            // Simpan detail booking
            $itemId = $bookingItemModel->insert([
                'booking_id' => $bookingId,
                'ticket_category_id' => $ticket['id'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ]);

            if (!$itemId) {
                throw new \RuntimeException(
                    'Gagal menyimpan detail booking.'
                );
            }

            // Tambahkan jumlah tiket yang di-reserve
            $db->table('ticket_categories')
                ->where('id', $ticket['id'])
                ->update([
                    'reserved_qty' =>
                        (int) $ticket['reserved_qty'] + $quantity,
                    'updated_at' => $now,
                ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Transaksi database gagal.'
                );
            }

            // Simpan seluruh perubahan
            $db->transCommit();

            return view('booking/success', [
                'bookingCode' => $bookingCode,
                'event' => $event,
                'ticket' => $ticket,
                'quantity' => $quantity,
                'totalAmount' => $subtotal,
                'expiredAt' => $expiredAt,
            ]);

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'Booking error: ' . $e->getMessage()
            );

            return redirect()->to('/')
                ->with(
                    'error',
                    'Pemesanan gagal. Silakan coba kembali.'
                );
        }
    }
}
