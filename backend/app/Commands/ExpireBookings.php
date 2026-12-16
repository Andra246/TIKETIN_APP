<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class ExpireBookings extends BaseCommand
{
    protected $group = 'TicketIn';
    protected $name = 'bookings:expire';
    protected $description = 'Mengakhiri booking yang melewati batas pembayaran dan mengembalikan stok tiket.';

    public function run(array $params)
    {
        $db = Database::connect();

        $now = date('Y-m-d H:i:s');

        // Ambil kandidat booking yang sudah melewati batas waktu
        $expiredBookings = $db->table('bookings')
            ->select('id')
            ->where('status', 'pending')
            ->where('expired_at <=', $now)
            ->get()
            ->getResultArray();

        $processed = 0;
        $failed = 0;

        foreach ($expiredBookings as $candidate) {
            try {
                $db->transBegin();

                // Kunci booking dan periksa ulang statusnya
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

                // Ambil item booking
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

                // Jumlahkan kuantitas berdasarkan kategori tiket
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

                // Kembalikan stok reserved
                foreach ($reservedByCategory as $ticketId => $quantity) {

                    $ticket = $db->query(
                        "SELECT * FROM ticket_categories
                         WHERE id = ?
                         FOR UPDATE",
                        [$ticketId]
                    )->getRowArray();

                    if (!$ticket) {
                        throw new \RuntimeException(
                            'Kategori tiket tidak ditemukan: ' . $ticketId
                        );
                    }

                    if ((int) $ticket['reserved_qty'] < $quantity) {
                        throw new \RuntimeException(
                            'Jumlah reserved tidak mencukupi untuk kategori: ' . $ticketId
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

                // Ubah status booking
                $db->table('bookings')
                    ->where('id', $booking['id'])
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'expired',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                // Ubah pembayaran pending menjadi expired
                $db->table('payments')
                    ->where('booking_id', $booking['id'])
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'expired',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                if ($db->transStatus() === false) {
                    throw new \RuntimeException(
                        'Transaksi expiration gagal.'
                    );
                }

                $db->transCommit();

                $processed++;

                CLI::write(
                    'Booking ' . $booking['booking_code'] . ' expired.',
                    'green'
                );

            } catch (\Throwable $e) {

                $db->transRollback();

                $failed++;

                log_message(
                    'error',
                    'Booking expiration error: ' . $e->getMessage()
                );

                CLI::error(
                    'Gagal memproses booking ID ' .
                    $candidate['id'] . ': ' . $e->getMessage()
                );
            }
        }

        CLI::write('------------------------------');
        CLI::write('Booking expired: ' . $processed);
        CLI::write('Gagal diproses: ' . $failed);
        CLI::write('Selesai.');
    }
}
