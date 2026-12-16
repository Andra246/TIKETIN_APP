
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TicketIn</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f7fb;
            color: #25233a;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            background: #17152b;
            color: white;
            padding: 25px 18px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .logo {
            color: #ff4d8d;
            font-size: 26px;
            font-weight: bold;
            text-decoration: none;
            padding: 5px 12px;
            margin-bottom: 40px;
        }

        .sidebar-label {
            color: #aaa6c3;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 0 12px;
            margin-bottom: 12px;
        }

        .menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .menu a {
            display: block;
            padding: 13px 14px;
            color: #d5d2e5;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: .2s;
        }

        .menu a:hover,
        .menu a.active {
            background: #6738d3;
            color: white;
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 25px;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 17px;
            background: #eee9fa;
            color: #6738d3;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: bold;
            transition: .2s;
        }

        .back-button:hover {
            background: #e2d9f7;
            color: #542bb5;
        }

        .sidebar-bottom a {
            display: block;
            padding: 13px 14px;
            color: #ff8caf;
            text-decoration: none;
            font-size: 14px;
            border-radius: 8px;
        }

        .sidebar-bottom a:hover {
            background: #302346;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            min-width: 0;
        }

        .topbar {
            height: 75px;
            background: white;
            padding: 0 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        .topbar h2 {
            font-size: 20px;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }

        .admin-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #eee8ff;
            color: #6738d3;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .content {
            padding: 35px;
        }

        .welcome {
            margin-bottom: 28px;
        }

        .welcome h1 {
            font-size: 25px;
            margin-bottom: 8px;
        }

        .welcome p {
            color: #888;
            font-size: 14px;
        }

        /* STATISTICS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 23px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .stat-label {
            color: #888;
            font-size: 13px;
            margin-bottom: 14px;
        }

        .stat-value {
            font-size: 27px;
            font-weight: bold;
            color: #6738d3;
        }

        .stat-description {
            color: #aaa;
            font-size: 12px;
            margin-top: 8px;
        }

        /* TABLE */
        .table-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
            overflow-x: auto;
        }

        .table-header {
            margin-bottom: 20px;
        }

        .table-header h3 {
            font-size: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        th {
            color: #888;
            font-weight: 600;
            background: #fafafa;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .status.pending {
            background: #fff3d9;
            color: #b77900;
        }

        .status.paid {
            background: #e5f8ed;
            color: #21864b;
        }

        .status.expired,
        .status.cancelled {
            background: #ffe8e8;
            color: #d33;
        }

        .empty {
            text-align: center;
            color: #999;
            padding: 30px;
        }

        /* RESPONSIVE */
        @media (max-width: 1000px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .sidebar {
                width: 75px;
                padding: 20px 8px;
            }

            .logo {
                font-size: 18px;
                padding: 5px;
                text-align: center;
            }

            .sidebar-label {
                display: none;
            }

            .menu a,
            .sidebar-bottom a {
                font-size: 0;
                text-align: center;
                padding: 13px 5px;
            }

            .menu a::first-letter,
            .sidebar-bottom a::first-letter {
                font-size: 18px;
            }

            .topbar {
                padding: 0 15px;
            }

            .content {
                padding: 20px 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a href="<?= base_url('admin/dashboard') ?>" class="logo">
            TicketIn.
        </a>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="menu">

            <a href="<?= base_url('admin/dashboard') ?>" class="active">
                🏠 Dashboard
            </a>

            <a href="<?= base_url('admin/events') ?>">
                🎤 Events
            </a>

            <a href="<?= base_url('admin/ticket-categories') ?>">
                🎟️ Ticket Categories
            </a>

            <a href="<?= site_url('admin/users') ?>">
                👥 Customers
            </a>

            <a href="<?= site_url('admin/bookings') ?>">
                📋 Bookings
            </a>

            <a href="<?= base_url('admin/payments') ?>">
                💳 Payments
            </a>

            <a href="<?= site_url('admin/e-tickets') ?>">
                🎫 E-Tickets
            </a>

            <a href="<?= base_url('admin/check-in') ?>">
                📷 Check-in
            </a>

            <a href="<?= site_url('admin/reports') ?>">
                📊 Reports
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="<?= base_url('/') ?>">
                🌐 View Website
            </a>

            <a href="<?= base_url('logout') ?>">
                ↪ Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <header class="topbar">

            <h2>Dashboard</h2>

            <div class="admin-profile">
                <div class="admin-avatar">
                    A
                </div>

                <span>
                    <?= esc(session()->get('user_name')) ?>
                </span>
            </div>

        </header>

        <main class="content">

            <div class="welcome">
                <h1>Welcome, Administrator!</h1>
                <p>Berikut ringkasan aktivitas sistem TicketIn.</p>
            </div>

            <!-- STATISTICS -->
            <section class="stats-grid">

                <div class="stat-card">
                    <p class="stat-label">Total Events</p>
                    <h2 class="stat-value">
                        <?= number_format($totalEvents) ?>
                    </h2>
                    <p class="stat-description">
                        Event yang terdaftar
                    </p>
                </div>

                <div class="stat-card">
                    <p class="stat-label">Total Customers</p>
                    <h2 class="stat-value">
                        <?= number_format($totalCustomers) ?>
                    </h2>
                    <p class="stat-description">
                        Pengguna terdaftar
                    </p>
                </div>

                <div class="stat-card">
                    <p class="stat-label">Total Bookings</p>
                    <h2 class="stat-value">
                        <?= number_format($totalBookings) ?>
                    </h2>
                    <p class="stat-description">
                        Seluruh pemesanan
                    </p>
                </div>

                <div class="stat-card">
                    <p class="stat-label">Pending Bookings</p>
                    <h2 class="stat-value">
                        <?= number_format($pendingBookings) ?>
                    </h2>
                    <p class="stat-description">
                        Menunggu pembayaran
                    </p>
                </div>

            </section>

            <!-- REVENUE -->
            <section class="stat-card" style="margin-bottom: 30px;">

                <p class="stat-label">Total Revenue</p>

                <h2 class="stat-value">
                    Rp<?= number_format((float) $totalRevenue, 0, ',', '.') ?>
                </h2>

                <p class="stat-description">
                    Total pembayaran dengan status berhasil
                </p>

            </section>

            <!-- RECENT BOOKINGS -->
            <section class="table-card">

                <div class="table-header">
                    <h3>Recent Bookings</h3>
                </div>

                <?php if (!empty($recentBookings)): ?>

                    <table>

                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Customer</th>
                                <th>Event</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($recentBookings as $booking): ?>

                                <tr>

                                    <td>
                                        <?= esc($booking['booking_code']) ?>
                                    </td>

                                    <td>
                                        <?= esc($booking['name']) ?>
                                    </td>

                                    <td>
                                        <?= esc($booking['event_name']) ?>
                                    </td>

                                    <td>
                                        Rp<?= number_format(
                                            (float) $booking['total_amount'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="status <?= esc($booking['status']) ?>">
                                            <?= ucfirst(esc($booking['status'])) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                <?php else: ?>

                    <div class="empty">
                        Belum ada data booking.
                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</div>

</body>
</html>
