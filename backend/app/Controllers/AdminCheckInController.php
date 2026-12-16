<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class AdminCheckInController extends BaseController
{
    private function checkAdmin()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 1) {
            return redirect()->to('/')
                ->with('error', 'Halaman ini hanya untuk Admin.');
        }

        return null;
    }

    // HALAMAN CHECK-IN

    public function index()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $db = \Config\Database::connect();

        // Total check-in berhasil
        $totalSuccess = $db->table('check_ins')
            ->where('status', 'success')
            ->countAllResults();

        // Total check-in ditolak
        $totalRejected = $db->table('check_ins')
            ->where('status', 'rejected')
            ->countAllResults();

        // Riwayat check-in
        $history = $db->table('check_ins')
            ->select('
                check_ins.*,
                e_tickets.ticket_code,
                e_tickets.attendee_name,
                e_tickets.attendee_email,
                bookings.booking_code,
                events.event_name,
                users.name AS admin_name
            ')
            ->join(
                'e_tickets',
                'e_tickets.id = check_ins.e_ticket_id'
            )
            ->join(
                'booking_items',
                'booking_items.id = e_tickets.booking_item_id'
            )
            ->join(
                'bookings',
                'bookings.id = booking_items.booking_id'
            )
            ->join(
                'events',
                'events.id = bookings.event_id'
            )
            ->join(
                'users',
                'users.id = check_ins.admin_id'
            )
            ->orderBy('check_ins.checkin_time', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/check_in', [
            'totalSuccess' => $totalSuccess,
            'totalRejected' => $totalRejected,
            'history' => $history,
        ]);
    }


    // VALIDASI QR CODE
    public function validateTicket()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $token = trim($this->request->getPost('qr_token'));

        if ($token === '') {
            return redirect()->back()
                ->with('checkin_error', 'QR Code tidak boleh kosong.');
        }

        $db = \Config\Database::connect();

        $db->transBegin();

        try {
            // Cari tiket dan kunci baris selama transaksi
            $ticket = $db->query(
                "SELECT * FROM e_tickets
                 WHERE qr_token = ?
                 LIMIT 1 FOR UPDATE",
                [$token]
            )->getRowArray();

            if (!$ticket) {
                $db->transRollback();

                return redirect()->back()
                    ->with('checkin_error', 'QR Code tidak valid. Tiket tidak ditemukan.');
            }

            // Tiket sudah digunakan atau dibatalkan
            if ($ticket['status'] !== 'active') {

                $db->table('check_ins')->insert([
                    'e_ticket_id' => $ticket['id'],
                    'admin_id' => session()->get('user_id'),
                    'checkin_time' => date('Y-m-d H:i:s'),
                    'status' => 'rejected',
                ]);

                $db->transCommit();

                return redirect()->back()
                    ->with(
                        'checkin_error',
                        $ticket['status'] === 'used'
                            ? 'Tiket sudah pernah digunakan!'
                            : 'Tiket sudah dibatalkan!'
                    );
            }

            // Ubah status tiket menjadi Used
            $db->table('e_tickets')
                ->where('id', $ticket['id'])
                ->where('status', 'active')
                ->update([
                    'status' => 'used',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            // Simpan riwayat check-in
            $db->table('check_ins')->insert([
                'e_ticket_id' => $ticket['id'],
                'admin_id' => session()->get('user_id'),
                'checkin_time' => date('Y-m-d H:i:s'),
                'status' => 'success',
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan data check-in.');
            }

            $db->transCommit();

            return redirect()->back()
                ->with('checkin_success', [
                    'message' => 'Check-in berhasil! Selamat menikmati konser.',
                    'ticket_code' => $ticket['ticket_code'],
                    'attendee_name' => $ticket['attendee_name'],
                ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'Check-in error: ' . $e->getMessage());

            return redirect()->back()
                ->with('checkin_error', 'Terjadi kesalahan saat memproses check-in.');
        }
    }
}
