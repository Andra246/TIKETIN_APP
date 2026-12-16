
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - TicketIn</title>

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
        }

        .logo {
            color: #ff4d8d;
            font-size: 25px;
            font-weight: bold;
            text-decoration: none;
        }

        .container {
            max-width: 1050px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .back {
            display: inline-block;
            color: #6738d3;
            text-decoration: none;
            margin-bottom: 22px;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading p {
            color: #888;
            margin-top: 8px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 18px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .top {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 18px;
        }

        .code {
            color: #6738d3;
            font-size: 13px;
            margin-top: 7px;
        }

        .status {
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            height: fit-content;
            text-transform: capitalize;
        }

        .pending {
            background: #fff3d9;
            color: #b77900;
        }

        .paid {
            background: #e5f8ed;
            color: #21864b;
        }

        .expired, .cancelled {
            background: #ffe8e8;
            color: #d33;
        }

        .details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .label {
            font-size: 12px;
            color: #999;
            margin-bottom: 5px;
        }

        .value {
            font-weight: bold;
            font-size: 14px;
        }

        .amount {
            color: #6738d3;
            font-weight: bold;
        }

        .btn {
            display: inline-block;
            margin-top: 18px;
            padding: 11px 17px;
            border-radius: 8px;
            background: #6738d3;
            color: white;
            text-decoration: none;
            font-size: 13px;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: #542bb5;
        }

        .btn-secondary {
            background: #eee9fa;
            color: #6738d3;
        }

        .btn-secondary:hover {
            background: #e2d9f7;
        }

        .status-info {
            font-size: 13px;
            color: #888;
            margin-top: 15px;
            line-height: 1.6;
        }

        .empty {
            background: white;
            padding: 45px 20px;
            text-align: center;
            border-radius: 12px;
            color: #888;
        }

        @media(max-width: 550px) {
            .details {
                grid-template-columns: 1fr;
            }

            .top {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<nav>
    <a href="<?= site_url('customer/dashboard') ?>" class="logo">
        TicketIn.
    </a>
</nav>

<main class="container">

    <a href="<?= site_url('customer/dashboard') ?>" class="back">
        ← Back to Dashboard
    </a>

    <div class="heading">
        <h1>My Bookings</h1>
        <p>Riwayat pemesanan tiket konser kamu.</p>
    </div>

    <?php if (!empty($bookings)): ?>

        <?php foreach ($bookings as $booking): ?>

            <?php
                $status = strtolower($booking['status'] ?? '');
            ?>

            <div class="card">

                <div class="top">

                    <div>
                        <h3>
                            <?= esc($booking['event_name']) ?>
                        </h3>

                        <p class="code">
                            Booking Code:
                            <?= esc($booking['booking_code']) ?>
                        </p>
                    </div>

                    <span class="status <?= esc($status) ?>">
                        <?= esc(ucfirst($status)) ?>
                    </span>

                </div>

                <div class="details">

                    <div>
                        <p class="label">Tanggal Booking</p>
                        <p class="value">
                            <?= !empty($booking['booking_date'])
                                ? date('d M Y H:i', strtotime($booking['booking_date']))
                                : '-' ?>
                        </p>
                    </div>

                    <div>
                        <p class="label">Total Pembayaran</p>
                        <p class="value amount">
                            Rp<?= number_format(
                                (float) $booking['total_amount'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </p>
                    </div>

                    <div>
                        <p class="label">Batas Pembayaran</p>
                        <p class="value">
                            <?= !empty($booking['expired_at'])
                                ? date('d M Y H:i', strtotime($booking['expired_at']))
                                : '-' ?>
                        </p>
                    </div>

                </div>

                <?php if ($status === 'pending'): ?>

                    <a
                        href="<?= site_url('payment/' . $booking['booking_code']) ?>"
                        class="btn"
                    >
                        Continue Payment
                    </a>

                    <p class="status-info">
                        Selesaikan pembayaran sebelum batas waktu berakhir.
                    </p>

                <?php elseif ($status === 'paid'): ?>

                    <a
                        href="<?= site_url('customer/tickets') ?>"
                        class="btn"
                    >
                        View E-Ticket
                    </a>

                    <p class="status-info">
                        Pembayaran berhasil. E-ticket kamu sudah diterbitkan.
                    </p>

                <?php elseif ($status === 'expired'): ?>

                    <p class="status-info">
                        Waktu pembayaran telah berakhir.
                        Booking ini tidak dapat dibayar kembali.
                    </p>

                    <a
                        href="<?= site_url('events/' . $booking['slug']) ?>"
                        class="btn btn-secondary"
                    >
                        Pesan Tiket Lagi
                    </a>

                <?php elseif ($status === 'cancelled'): ?>

                    <p class="status-info">
                        Booking ini telah dibatalkan dan tidak dapat dilanjutkan.
                    </p>

                    <a
                        href="<?= site_url('events/' . $booking['slug']) ?>"
                        class="btn btn-secondary"
                    >
                        Explore Event
                    </a>

                <?php else: ?>

                    <p class="status-info">
                        Status booking belum tersedia.
                    </p>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty">

            <h3>Belum Ada Booking</h3>

            <p style="margin-top:10px;">
                Riwayat pemesanan tiket kamu akan muncul di sini.
            </p>

            <a href="<?= site_url('/') ?>" class="btn">
                Explore Events
            </a>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
