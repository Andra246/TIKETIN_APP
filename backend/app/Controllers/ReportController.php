<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class ReportController extends BaseController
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

    public function index()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $db = \Config\Database::connect();

        // Ambil filter dari URL
        $startDate = $this->request->getGet('start_date');
        $endDate   = $this->request->getGet('end_date');
        $status    = $this->request->getGet('status');

        // Validasi tanggal
        if (
            $startDate &&
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
        ) {
            $startDate = null;
        }

        if (
            $endDate &&
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)
        ) {
            $endDate = null;
        }

        // Status yang diperbolehkan
        $allowedStatuses = [
            'pending',
            'paid',
            'expired',
            'cancelled'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        // Query laporan transaksi
        $builder = $db->table('bookings')
            ->select('
                bookings.*,
                events.event_name
            ')
            ->join(
                'events',
                'events.id = bookings.event_id',
                'left'
            );

        if (!empty($startDate)) {
            $builder->where(
                'bookings.booking_date >=',
                $startDate . ' 00:00:00'
            );
        }

        if (!empty($endDate)) {
            $builder->where(
                'bookings.booking_date <=',
                $endDate . ' 23:59:59'
            );
        }

        if (!empty($status)) {
            $builder->where('bookings.status', $status);
        }

        $bookings = $builder
            ->orderBy('bookings.booking_date', 'DESC')
            ->get()
            ->getResultArray();

        // Hitung ringkasan laporan
        $totalBookings = count($bookings);

        $paidBookings = 0;
        $pendingBookings = 0;
        $expiredBookings = 0;
        $cancelledBookings = 0;
        $totalRevenue = 0;

        foreach ($bookings as $booking) {

            switch ($booking['status']) {

                case 'paid':
                    $paidBookings++;

                    $totalRevenue += (float) $booking['total_amount'];
                    break;

                case 'pending':
                    $pendingBookings++;
                    break;

                case 'expired':
                    $expiredBookings++;
                    break;

                case 'cancelled':
                    $cancelledBookings++;
                    break;
            }
        }

        return view('admin/reports/index', [
            'bookings' => $bookings,

            'totalBookings' => $totalBookings,
            'paidBookings' => $paidBookings,
            'pendingBookings' => $pendingBookings,
            'expiredBookings' => $expiredBookings,
            'cancelledBookings' => $cancelledBookings,

            'totalRevenue' => $totalRevenue,

            'startDate' => $startDate,
            'endDate' => $endDate,
            'status' => $status
        ]);
    }
}
