<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class AdminBookingController extends BaseController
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

        $status = $this->request->getGet('status');
        $keyword = trim((string) $this->request->getGet('keyword'));

        $allowedStatuses = [
            'pending', 'paid', 'expired', 'cancelled'
        ];

        $builder = $db->table('bookings')
            ->select('
                bookings.*,
                users.name AS customer_name,
                users.email AS customer_email,
                events.event_name
            ')
            ->join('users', 'users.id = bookings.user_id')
            ->join('events', 'events.id = bookings.event_id');

        if (in_array($status, $allowedStatuses, true)) {
            $builder->where('bookings.status', $status);
        } else {
            $status = '';
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('bookings.booking_code', $keyword)
                ->orLike('users.name', $keyword)
                ->orLike('users.email', $keyword)
                ->orLike('events.event_name', $keyword)
                ->groupEnd();
        }

        $bookings = $builder
            ->orderBy('bookings.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/bookings/index', [
            'bookings' => $bookings,
            'status' => $status,
            'keyword' => $keyword
        ]);
    }
}
