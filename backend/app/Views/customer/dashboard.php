
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - TicketIn</title>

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
            width: 245px;
            flex-shrink: 0;
            background: #17152b;
            color: white;
            padding: 25px 18px;
            display: flex;
            flex-direction: column;
        }

        .logo {
            color: #ff4d8d;
            font-size: 26px;
            font-weight: bold;
            text-decoration: none;
            padding: 5px 12px;
            margin-bottom: 40px;
        }

        .menu-label {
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

        .menu a,
        .sidebar-bottom a {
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

        .sidebar-bottom a {
            color: #ff8caf;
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

        .profile {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
        }

        .avatar {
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
            font-size: 26px;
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
            min-height: 190px;
            padding: 25px;
            border-radius: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: none;
        }

        .stat-icon {
            font-size: 27px;
            margin-bottom: 20px;
        }

        .stat-label {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 18px;
        }

        .stat-value {
            font-size: 34px;
            font-weight: bold;
            word-break: break-word;
        }

        /* WARNA CARD */

        .stat-total {
            background: #eee8ff;
            color: #7040c9;
        }

        .stat-paid {
            background: #e1f7eb;
            color: #07945c;
        }

        .stat-pending {
            background: #fff3d9;
            color: #d28a08;
        }

        .stat-expired {
            background: #ffe8eb;
            color: #d94b68;
        }


/* TOTAL SPENDING - DI BAWAH 4 CARD */
    .stat-spending {
        background: #fce8f3;
        color: #c02f83;

        /* Melebar memenuhi seluruh baris */
        grid-column: 1 / -1;

        min-height: 150px;
        padding: 28px 30px;

        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }

    .stat-spending .stat-icon {
        font-size: 30px;
        margin-bottom: 12px;
    }

    .stat-spending .stat-label {
        font-size: 18px;
        margin-bottom: 0;
    }

    .stat-spending .stat-value {
        font-size: 36px;
        text-align: right;
    }


        /* RECENT BOOKINGS */

        .table-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
            overflow-x: auto;
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .table-heading h3 {
            font-size: 18px;
        }

        .see-all {
            color: #6738d3;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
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
            background: #fafafa;
            color: #888;
            font-weight: 600;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .pending {
            background: #fff3d9;
            color: #b77900;
        }

        .paid {
            background: #e5f8ed;
            color: #21864b;
        }

        .expired,
        .cancelled {
            background: #ffe8e8;
            color: #d33;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
            color: #999;
        }

        .browse-button {
            display: inline-block;
            margin-top: 15px;
            padding: 11px 18px;
            background: #6738d3;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
        }

        .browse-button:hover {
            background: #5428b8;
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

            .menu-label {
                display: none;
            }

            .menu a,
            .sidebar-bottom a {
                font-size: 0;
                text-align: center;
                padding: 13px 5px;
            }

            .topbar {
                padding: 0 15px;
            }

            .content {
                padding: 20px 15px;
            }

            /* Dua kolom pada tampilan mobile */
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 14px;
            }

            .stat-card {
                min-height: 185px;
                padding: 20px;
                border-radius: 20px;
            }

            .stat-icon {
                font-size: 25px;
                margin-bottom: 20px;
            }

            .stat-label {
                font-size: 15px;
                line-height: 1.4;
                margin-bottom: 18px;
            }

            .stat-value {
                font-size: 29px;
            }

            .stat-spending .stat-value {
                font-size: 21px;
            }
        }

        @media (max-width: 360px) {
            .stat-card {
                padding: 15px;
            }

            .stat-label {
                font-size: 13px;
            }

            .stat-value {
                font-size: 25px;
            }

            .stat-spending .stat-value {
                font-size: 18px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <a href="<?= base_url('customer/dashboard') ?>" class="logo">
            TicketIn.
        </a>

        <p class="menu-label">MY ACCOUNT</p>

        <nav class="menu">

            <a href="<?= base_url('customer/dashboard') ?>" class="active">
                🏠 Dashboard
            </a>

            <a href="<?= site_url('customer/bookings') ?>">
                📋 My Bookings
            </a>

            <a href="<?= base_url('customer/tickets') ?>">
                🎫 My E-Tickets
            </a>

            <a href="<?= site_url('events') ?>">
                🎤 Explore Events
            </a>

        </nav>

        <div class="sidebar-bottom">

            <a href="<?= base_url('logout') ?>">
                ↪ Logout
            </a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <div class="main-content">

        <header class="topbar">

            <h2>My Dashboard</h2>

            <div class="profile">

                <div class="avatar">
                    <?= strtoupper(substr(session()->get('user_name'), 0, 1)) ?>
                </div>

                <span>
                    <?= esc(session()->get('user_name')) ?>
                </span>

            </div>

        </header>


        <main class="content">

            <!-- WELCOME -->

            <section class="welcome">

                <h1>
                    Welcome, <?= esc(session()->get('user_name')) ?>!
                </h1>

                <p>
                    Kelola pemesanan dan tiket konser favoritmu di sini.
                </p>

            </section>


            <!-- STATISTICS -->

            <section class="stats-grid">

                <!-- TOTAL BOOKINGS -->

                <div class="stat-card stat-total">

                    <div>
                        <div class="stat-icon">🎟️</div>

                        <p class="stat-label">
                            Total Bookings
                        </p>
                    </div>

                    <h2 class="stat-value">
                        <?= number_format($totalBookings) ?>
                    </h2>

                </div>


                <!-- PAID BOOKINGS -->

                <div class="stat-card stat-paid">

                    <div>
                        <div class="stat-icon">✓</div>

                        <p class="stat-label">
                            Paid Bookings
                        </p>
                    </div>

                    <h2 class="stat-value">
                        <?= number_format($paidBookings) ?>
                    </h2>

                </div>


                <!-- PENDING BOOKINGS -->

                <div class="stat-card stat-pending">

                    <div>
                        <div class="stat-icon">◷</div>

                        <p class="stat-label">
                            Pending Bookings
                        </p>
                    </div>

                    <h2 class="stat-value">
                        <?= number_format($pendingBookings) ?>
                    </h2>

                </div>


                <!-- EXPIRED BOOKINGS -->

                <div class="stat-card stat-expired">

                    <div>
                        <div class="stat-icon">⌛</div>

                        <p class="stat-label">
                            Expired Bookings
                        </p>
                    </div>

                    <h2 class="stat-value">
                        <?= number_format($expiredBookings) ?>
                    </h2>

                </div>


                <!-- TOTAL SPENDING -->

                <div class="stat-card stat-spending">

                    <div>
                        <div class="stat-icon">💰</div>

                        <p class="stat-label">
                            Total Spending
                        </p>
                    </div>

                    <h2 class="stat-value">
                        Rp<?= number_format(
                            (float) $totalExpense,
                            0,
                            ',',
                            '.'
                        ) ?>
                    </h2>

                    <p class="stat-description">
                        Total pemesanan yang sudah dibayar
                    </p>

                </div>

            </section>


            <!-- RECENT BOOKINGS -->

            <section class="table-card">

                <div class="table-heading">

                    <h3>Recent Bookings</h3>

                    <a
                        href="<?= site_url('customer/bookings') ?>"
                        class="see-all"
                    >
                        View All
                    </a>

                </div>


                <?php if (!empty($recentBookings)): ?>

                    <table>

                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Event</th>
                                <th>Tanggal Booking</th>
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
                                        <?= esc($booking['event_name']) ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            'd M Y',
                                            strtotime($booking['booking_date'])
                                        ) ?>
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

                        <p>Kamu belum memiliki pemesanan.</p>

                        <a
                            href="<?= site_url('events') ?>"
                            class="browse-button"
                        >
                            Explore Events
                        </a>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</div>

</body>
</html>
