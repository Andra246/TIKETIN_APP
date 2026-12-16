<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class AdminTicketController extends BaseController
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
            'active', 'used', 'cancelled'
        ];

        $builder = $db->table('e_tickets')
            ->select('
                e_tickets.*,
                booking_items.quantity,
                bookings.booking_code,
                bookings.user_id,
                users.name AS customer_name,
                users.email AS customer_email,
                ticket_categories.ticket_name,
                events.event_name,
                events.event_date,
                events.venue
            ')
            ->join(
                'booking_items',
                'booking_items.id = e_tickets.booking_item_id'
            )
            ->join(
                'bookings',
                'bookings.id = booking_items.booking_id'
            )
            ->join('users', 'users.id = bookings.user_id')
            ->join(
                'ticket_categories',
                'ticket_categories.id = booking_items.ticket_category_id'
            )
            ->join('events', 'events.id = bookings.event_id');

        if (in_array($status, $allowedStatuses, true)) {
            $builder->where('e_tickets.status', $status);
        } else {
            $status = '';
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('e_tickets.ticket_code', $keyword)
                ->orLike('bookings.booking_code', $keyword)
                ->orLike('users.name', $keyword)
                ->orLike('users.email', $keyword)
                ->orLike('events.event_name', $keyword)
                ->groupEnd();
        }

        $tickets = $builder
            ->orderBy('e_tickets.issued_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/e_tickets/index', [
            'tickets' => $tickets,
            'status' => $status,
            'keyword' => $keyword
        ]);
    }
}
