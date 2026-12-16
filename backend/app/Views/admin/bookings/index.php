
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings - TicketIn</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f7fb;
            color: #25233a;
        }

        nav {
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
            margin: 40px auto;
            padding: 0 20px;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading p {
            color: #888;
            margin-top: 8px;
        }

        .filter {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        input, select {
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-family: Arial, sans-serif;
        }

        input {
            flex: 1;
            min-width: 200px;
        }

        select {
            min-width: 150px;
        }

        .btn {
            display: inline-block;
            padding: 11px 16px;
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

        .reset {
            background: #eee9fa;
            color: #6738d3;
        }

        .table-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            overflow-x: auto;
        }

        .table-card h3 {
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        th {
            background: #faf9fd;
            color: #777;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .paid {
            background: #e5f8ed;
            color: #21864b;
        }

        .pending {
            background: #fff3d9;
            color: #b77900;
        }

        .expired,
        .cancelled {
            background: #ffe8e8;
            color: #d33;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #888;
        }

        @media(max-width: 600px) {
            nav {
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

            .filter {
                padding: 15px;
            }

            .filter input,
            .filter select,
            .filter button,
            .filter a {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<nav>
    <a href="<?= site_url('admin/dashboard') ?>" class="logo">
        TicketIn.
    </a>

    <a href="<?= site_url('admin/dashboard') ?>" class="back-button">
        ← Back to Dashboard
    </a>
</nav>

<main class="container">

    <div class="heading">
        <h1>Bookings Management</h1>
        <p>Daftar seluruh pemesanan tiket Customer.</p>
    </div>

    <form
        action="<?= site_url('admin/bookings') ?>"
        method="get"
        class="filter"
    >

        <input
            type="text"
            name="keyword"
            placeholder="Cari kode booking, Customer, atau event..."
            value="<?= esc($keyword ?? '') ?>"
        >

        <select name="status">
            <option value="">Semua Status</option>

            <?php foreach (['pending', 'paid', 'expired', 'cancelled'] as $item): ?>
                <option
                    value="<?= esc($item) ?>"
                    <?= ($status ?? '') === $item ? 'selected' : '' ?>
                >
                    <?= ucfirst($item) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <button type="submit" class="btn">
            Filter
        </button>

        <a href="<?= site_url('admin/bookings') ?>" class="btn reset">
            Reset
        </a>

    </form>

    <div class="table-card">

        <h3>
            Booking List (<?= count($bookings) ?>)
        </h3>

        <?php if (!empty($bookings)): ?>

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Booking Code</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Event</th>
                        <th>Tanggal Booking</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($bookings as $i => $booking): ?>

                        <tr>

                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= esc($booking['booking_code']) ?>
                            </td>

                            <td>
                                <?= esc($booking['customer_name']) ?>
                            </td>

                            <td>
                                <?= esc($booking['customer_email']) ?>
                            </td>

                            <td>
                                <?= esc($booking['event_name']) ?>
                            </td>

                            <td>
                                <?= !empty($booking['booking_date'])
                                    ? date('d M Y H:i', strtotime($booking['booking_date']))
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
                <h3>Belum Ada Booking</h3>

                <p style="margin-top:8px;">
                    Tidak ada pemesanan yang ditemukan.
                </p>
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
