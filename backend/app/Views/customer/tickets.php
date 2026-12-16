
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My E-Tickets - TicketIn</title>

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
        }

        .logo {
            color: #ff4d8d;
            font-size: 25px;
            font-weight: bold;
            text-decoration: none;
        }

        .container {
            max-width: 950px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .back {
            color: #6738d3;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading p {
            color: #888;
            margin-top: 8px;
        }

        .ticket {
            background: white;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
            border-left: 5px solid #6738d3;
        }

        .ticket-top {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 20px;
        }

        .ticket h2 {
            font-size: 19px;
            margin-bottom: 7px;
        }

        .ticket-code {
            color: #6738d3;
            font-size: 13px;
            font-weight: bold;
        }

        .status {
            padding: 7px 12px;
            border-radius: 20px;
            height: fit-content;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .active {
            background: #e5f8ed;
            color: #21864b;
        }

        .used {
            background: #eee8ff;
            color: #6738d3;
        }

        .cancelled {
            background: #ffe8e8;
            color: #d33;
        }

        .ticket-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .info-label {
            color: #999;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 14px;
            font-weight: bold;
            word-break: break-word;
        }

        .ticket-qr {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px dashed #ddd;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .ticket-qr img {
            width: 150px;
            height: 150px;
            object-fit: contain;
        }

        .qr-description {
            color: #777;
            font-size: 13px;
            line-height: 1.6;
        }

        .qr-description strong {
            color: #25233a;
        }

        .empty {
            background: white;
            border-radius: 12px;
            padding: 50px 20px;
            text-align: center;
            color: #888;
        }

        .empty a {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 20px;
            background: #6738d3;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .empty a:hover {
            background: #542bb5;
        }

        @media (max-width: 550px) {
            .ticket-top {
                flex-direction: column;
            }

            .ticket-info {
                grid-template-columns: 1fr;
            }

            .ticket-qr {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <a href="<?= site_url('customer/dashboard') ?>" class="logo">
        TicketIn.
    </a>
</nav>

<main class="container">

    <a href="<?= site_url('customer/dashboard') ?>" class="back">
        ← Back to Dashboard
    </a>

    <div class="heading">
        <h1>My E-Tickets</h1>
        <p>Daftar tiket konser yang berhasil kamu beli.</p>
    </div>

    <?php if (!empty($tickets)): ?>

        <?php foreach ($tickets as $ticket): ?>

            <?php
                $status = strtolower($ticket['status'] ?? '');

                $statusClass = in_array(
                    $status,
                    ['active', 'used', 'cancelled'],
                    true
                ) ? $status : '';
            ?>

            <div class="ticket">

                <div class="ticket-top">

                    <div>
                        <h2>
                            <?= esc($ticket['event_name']) ?>
                        </h2>

                        <p class="ticket-code">
                            Ticket Code:
                            <?= esc($ticket['ticket_code']) ?>
                        </p>
                    </div>

                    <span class="status <?= esc($statusClass) ?>">
                        <?= esc(ucfirst($status)) ?>
                    </span>

                </div>

                <div class="ticket-info">

                    <div>
                        <p class="info-label">Pemilik Tiket</p>
                        <p class="info-value">
                            <?= esc($ticket['attendee_name']) ?>
                        </p>
                    </div>

                    <div>
                        <p class="info-label">Email</p>
                        <p class="info-value">
                            <?= esc($ticket['attendee_email']) ?>
                        </p>
                    </div>

                    <div>
                        <p class="info-label">Kategori Tiket</p>
                        <p class="info-value">
                            <?= esc($ticket['ticket_name']) ?>
                        </p>
                    </div>

                    <div>
                        <p class="info-label">Tanggal Event</p>
                        <p class="info-value">
                            <?= !empty($ticket['event_date'])
                                ? date('d M Y', strtotime($ticket['event_date']))
                                : '-' ?>
                        </p>
                    </div>

                    <div>
                        <p class="info-label">Venue</p>
                        <p class="info-value">
                            <?= esc($ticket['venue']) ?>
                        </p>
                    </div>

                    <div>
                        <p class="info-label">Kode Booking</p>
                        <p class="info-value">
                            <?= esc($ticket['booking_code']) ?>
                        </p>
                    </div>

                    <div>
                        <p class="info-label">Tanggal Penerbitan</p>
                        <p class="info-value">
                            <?= !empty($ticket['issued_at'])
                                ? date('d M Y H:i', strtotime($ticket['issued_at']))
                                : '-' ?>
                        </p>
                    </div>

                </div>

                <div class="ticket-qr">

                    <?php if (!empty($ticket['qr_image'])): ?>

                        <img
                            src="<?= esc($ticket['qr_image']) ?>"
                            alt="QR Code E-Ticket"
                        >

                        <div class="qr-description">

                            <strong>QR Code E-Ticket</strong>

                            <p>
                                Tunjukkan QR Code ini kepada petugas
                                saat memasuki area konser.
                            </p>

                            <p>
                                Setiap tiket memiliki QR Code yang berbeda.
                            </p>

                            <?php if ($status === 'used'): ?>
                                <p>
                                    <strong>Tiket sudah digunakan.</strong>
                                </p>
                            <?php elseif ($status === 'active'): ?>
                                <p>
                                    <strong>Tiket siap digunakan.</strong>
                                </p>
                            <?php endif; ?>

                        </div>

                    <?php else: ?>

                        <p>QR Code belum tersedia.</p>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty">

            <h3>Belum Ada E-Ticket</h3>

            <p style="margin-top:10px;">
                E-ticket akan muncul setelah pembayaran berhasil.
            </p>

            <a href="<?= site_url('/') ?>">
                Explore Events
            </a>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
