
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Berhasil - TicketIn</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f8f8fb;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .success-card {
            background: white;
            width: 100%;
            max-width: 550px;
            padding: 35px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.07);
        }

        .success-icon {
            width: 75px;
            height: 75px;
            background: #e8f8ee;
            color: #21864b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            margin: 0 auto 20px;
        }

        h1 {
            color: #21864b;
            font-size: 25px;
            margin-bottom: 10px;
        }

        .description {
            color: #777;
            line-height: 1.6;
            margin-bottom: 25px;
        }

        .booking-info {
            background: #f8f8fb;
            border-radius: 10px;
            padding: 20px;
            text-align: left;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin: 13px 0;
            font-size: 14px;
        }

        .info-row span {
            color: #777;
        }

        .info-row strong {
            text-align: right;
            color: #222;
        }

        .booking-code {
            color: #6738d3 !important;
        }

        .total {
            color: #6738d3 !important;
            font-size: 18px;
        }

        .warning {
            background: #fff5e5;
            color: #986000;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .home-button {
            display: block;
            margin-top: 25px;
            padding: 14px;
            background: #6738d3;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <div class="success-card">

        <div class="success-icon">✓</div>

        <h1>Booking Berhasil!</h1>

        <p class="description">
            Pesanan tiket kamu berhasil dibuat.
            Silakan selesaikan pembayaran sebelum batas waktu berakhir.
        </p>

        <div class="booking-info">

            <div class="info-row">
                <span>Kode Booking</span>
                <strong class="booking-code">
                    <?= esc($bookingCode) ?>
                </strong>
            </div>

            <div class="info-row">
                <span>Event</span>
                <strong>
                    <?= esc($event['event_name']) ?>
                </strong>
            </div>

            <div class="info-row">
                <span>Kategori Tiket</span>
                <strong>
                    <?= esc($ticket['ticket_name']) ?>
                </strong>
            </div>

            <div class="info-row">
                <span>Jumlah Tiket</span>
                <strong>
                    <?= esc($quantity) ?> tiket
                </strong>
            </div>

            <div class="info-row">
                <span>Total Pembayaran</span>
                <strong class="total">
                    Rp<?= number_format($totalAmount, 0, ',', '.') ?>
                </strong>
            </div>

            <div class="info-row">
                <span>Status</span>
                <strong>Pending</strong>
            </div>

            <div class="info-row">
                <span>Batas Pembayaran</span>
                <strong>
                    <?= date('d M Y H:i:s', strtotime($expiredAt)) ?>
                </strong>
            </div>

        </div>

        <div class="warning">
            <strong>Perhatian!</strong><br>
            Kuota tiket ditahan selama 15 menit.
            Jika pembayaran tidak diselesaikan sampai batas waktu,
            booking perlu dinyatakan expired dan kuota dikembalikan.
        </div>

        <a
            href="<?= base_url('payment/' . $bookingCode) ?>"
            class="home-button"
        >
            Bayar Sekarang
        </a>

        <a
            href="<?= base_url('/') ?>"
            style="display:block;margin-top:15px;color:#6738d3;text-decoration:none;"
        >
            Kembali ke Home
        </a>

    </div>

</body>
</html>
