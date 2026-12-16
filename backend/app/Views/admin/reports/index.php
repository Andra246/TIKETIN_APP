
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - TicketIn</title>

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

        .navbar {
            background: #17152b;
            padding: 22px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            color: #ff4d8d;
            font-size: 25px;
            font-weight: bold;
            text-decoration: none;
        }

        /* BACK TO DASHBOARD BUTTON */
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

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading p {
            color: #888;
            margin-top: 8px;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .summary-card p {
            color: #888;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .summary-card h2 {
            font-size: 25px;
            color: #6738d3;
        }

        .summary-card.revenue h2,
        .summary-card.paid h2 {
            color: #21864b;
        }

        .summary-card.pending h2 {
            color: #b77900;
        }

        .summary-card.expired h2,
        .summary-card.cancelled h2 {
            color: #d33;
        }

        .filter-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .filter-card h3 {
            margin-bottom: 18px;
        }

        .filter-form {
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .form-group label {
            font-size: 13px;
            color: #777;
        }

        .form-group input,
        .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 7px;
            min-width: 160px;
            font-family: Arial, sans-serif;
        }

        .btn {
            padding: 11px 18px;
            border: none;
            border-radius: 7px;
            background: #6738d3;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
            transition: .2s;
        }

        .btn:hover {
            opacity: .85;
        }

        .btn-reset {
            background: #eee9fa;
            color: #6738d3;
        }

        .btn-print {
            background: #25233a;
        }

        .table-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            overflow-x: auto;
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        th {
            color: #777;
            background: #faf9fd;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .badge.paid {
            background: #e5f8ed;
            color: #21864b;
        }

        .badge.pending {
            background: #fff3d9;
            color: #b77900;
        }

        .badge.expired,
        .badge.cancelled {
            background: #ffe8e8;
            color: #d33;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #888;
        }

        .footer {
            margin-top: 20px;
            color: #999;
            font-size: 12px;
            text-align: right;
        }

        @media(max-width: 750px) {
            .summary {
                grid-template-columns: 1fr 1fr;
            }

            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }

            .form-group input,
            .form-group select {
                width: 100%;
            }

            .table-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .filter-form .btn {
                width: 100%;
                text-align: center;
            }
        }

        @media(max-width: 450px) {
            .summary {
                grid-template-columns: 1fr;
            }

            .navbar {
                padding: 18px 5%;
            }

            .logo {
                font-size: 21px;
            }

            .back-button {
                padding: 9px 11px;
                font-size: 11px;
            }

            .container {
                margin: 25px auto;
            }
        }

        @media print {
            body {
                background: white;
            }

            .navbar,
            .filter-card,
            .btn-print {
                display: none !important;
            }

            .container {
                max-width: 100%;
                margin: 0;
            }

            .summary-card,
            .table-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            table {
                min-width: 0;
            }

            th, td {
                font-size: 10px;
                padding: 8px 5px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">

    <a href="<?= site_url('admin/dashboard') ?>" class="logo">
        TicketIn.
    </a>

    <a href="<?= site_url('admin/dashboard') ?>" class="back-button">
        ← Back to Dashboard
    </a>

</nav>

<main class="container">

    <div class="heading">
        <h1>Reports & Transactions</h1>
        <p>Ringkasan dan laporan transaksi TicketIn.</p>
    </div>

    <!-- SUMMARY -->
    <div class="summary">

        <div class="summary-card">
            <p>Total Booking</p>
            <h2><?= number_format($totalBookings) ?></h2>
        </div>

        <div class="summary-card revenue">
            <p>Total Pendapatan</p>
            <h2>
                Rp<?= number_format($totalRevenue, 0, ',', '.') ?>
            </h2>
        </div>

        <div class="summary-card paid">
            <p>Booking Paid</p>
            <h2><?= number_format($paidBookings) ?></h2>
        </div>

        <div class="summary-card pending">
            <p>Booking Pending</p>
            <h2><?= number_format($pendingBookings) ?></h2>
        </div>

        <div class="summary-card expired">
            <p>Booking Expired</p>
            <h2><?= number_format($expiredBookings) ?></h2>
        </div>

        <div class="summary-card cancelled">
            <p>Booking Cancelled</p>
            <h2><?= number_format($cancelledBookings) ?></h2>
        </div>

    </div>

    <!-- FILTER -->
    <div class="filter-card">

        <h3>Filter Laporan</h3>

        <form
            action="<?= site_url('admin/reports') ?>"
            method="get"
            class="filter-form"
        >

            <div class="form-group">
                <label for="start_date">Dari Tanggal</label>

                <input
                    type="date"
                    id="start_date"
                    name="start_date"
                    value="<?= esc($startDate ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label for="end_date">Sampai Tanggal</label>

                <input
                    type="date"
                    id="end_date"
                    name="end_date"
                    value="<?= esc($endDate ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label for="status">Status Booking</label>

                <select name="status" id="status">

                    <option value="">Semua Status</option>

                    <option value="paid"
                        <?= ($status ?? '') === 'paid' ? 'selected' : '' ?>>
                        Paid
                    </option>

                    <option value="pending"
                        <?= ($status ?? '') === 'pending' ? 'selected' : '' ?>>
                        Pending
                    </option>

                    <option value="expired"
                        <?= ($status ?? '') === 'expired' ? 'selected' : '' ?>>
                        Expired
                    </option>

                    <option value="cancelled"
                        <?= ($status ?? '') === 'cancelled' ? 'selected' : '' ?>>
                        Cancelled
                    </option>

                </select>
            </div>

            <button type="submit" class="btn">
                Apply Filter
            </button>

            <a
                href="<?= site_url('admin/reports') ?>"
                class="btn btn-reset"
            >
                Reset
            </a>

        </form>

    </div>

    <!-- TRANSACTION TABLE -->
    <div class="table-card">

        <div class="table-heading">

            <div>
                <h3>Transaction History</h3>

                <p style="color:#999; font-size:13px; margin-top:7px;">
                    <?= count($bookings) ?> transaksi ditemukan.
                </p>
            </div>

            <button
                type="button"
                class="btn btn-print"
                onclick="window.print()"
            >
                Print Report
            </button>

        </div>

        <?php if (!empty($bookings)): ?>

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Booking Code</th>
                        <th>Customer ID</th>
                        <th>Event</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($bookings as $index => $booking): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td>
                                <?= esc($booking['booking_code']) ?>
                            </td>

                            <td>
                                <?= esc($booking['user_id']) ?>
                            </td>

                            <td>
                                <?= esc($booking['event_name'] ?? '-') ?>
                            </td>

                            <td>
                                <?= !empty($booking['booking_date'])
                                    ? date(
                                        'd M Y H:i',
                                        strtotime($booking['booking_date'])
                                    )
                                    : '-' ?>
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
                                <span class="badge <?= esc($booking['status']) ?>">
                                    <?= esc(ucfirst($booking['status'])) ?>
                                </span>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">
                <h3>Tidak Ada Transaksi</h3>

                <p style="margin-top:8px;">
                    Tidak ditemukan transaksi berdasarkan filter yang dipilih.
                </p>
            </div>

        <?php endif; ?>

        <div class="footer">
            TicketIn - Transaction Report
        </div>

    </div>

</main>

</body>
</html>
