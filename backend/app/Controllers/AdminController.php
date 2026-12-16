<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class AdminController extends BaseController
{
    public function dashboard()
    {
        // Pastikan pengguna sudah login
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        // Hanya Admin yang boleh masuk
        if ((int) session()->get('role_id') !== 1) {
            return redirect()->to('/')
                ->with('error', 'Kamu tidak memiliki akses ke halaman Admin.');
        }

        $db = \Config\Database::connect();

        // Total event
        $totalEvents = $db->table('events')
            ->countAllResults();

        // Total customer
        $totalCustomers = $db->table('users')
            ->where('role_id', 2)
            ->countAllResults();

        // Total booking
        $totalBookings = $db->table('bookings')
            ->countAllResults();

        // Booking yang masih menunggu pembayaran
        $pendingBookings = $db->table('bookings')
            ->where('status', 'pending')
            ->countAllResults();

        // Total pembayaran yang berhasil
        $revenueResult = $db->table('payments')
            ->selectSum('amount', 'total_revenue')
            ->where('status', 'success')
            ->get()
            ->getRowArray();

        $totalRevenue = $revenueResult['total_revenue'] ?? 0;

        // Booking terbaru
        $recentBookings = $db->table('bookings')
            ->select('bookings.*, users.name, events.event_name')
            ->join('users', 'users.id = bookings.user_id')
            ->join('events', 'events.id = bookings.event_id')
            ->orderBy('bookings.created_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('admin/dashboard', [
            'totalEvents' => $totalEvents,
            'totalCustomers' => $totalCustomers,
            'totalBookings' => $totalBookings,
            'pendingBookings' => $pendingBookings,
            'totalRevenue' => $totalRevenue,
            'recentBookings' => $recentBookings,
        ]);
    }
}
