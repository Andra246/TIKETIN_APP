
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - TicketIn</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f8f8fb;
            color: #222;
        }

        .navbar {
            background: #17152b;
            color: white;
            padding: 20px 8%;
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

        .navbar a.home {
            color: white;
            text-decoration: none;
        }

        .container {
            max-width: 850px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .page-title {
            margin-bottom: 25px;
        }

        .page-title h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .page-title p {
            color: #777;
        }

        .checkout-card {
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
        }

        .event-info {
            display: flex;
            gap: 20px;
            align-items: center;
            padding-bottom: 25px;
            border-bottom: 1px solid #eee;
        }

        .event-info img {
            width: 120px;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
        }

        .event-info h2 {
            font-size: 21px;
            margin-bottom: 8px;
        }

        .event-info p {
            color: #666;
            margin: 7px 0;
            font-size: 14px;
        }

        .section-title {
            font-size: 18px;
            margin: 25px 0 15px;
        }

        .ticket-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            color: #555;
        }

        .ticket-row strong {
            color: #222;
        }

        .price-summary {
            border-top: 1px solid #eee;
            margin-top: 15px;
            padding-top: 15px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
        }

        .total-row span {
            font-weight: bold;
            font-size: 17px;
        }

        .total-price {
            color: #6738d3;
            font-size: 25px;
            font-weight: bold;
        }

        .notice {
            background: #f5f0ff;
            color: #6035c5;
            padding: 15px;
            border-radius: 8px;
            margin-top: 25px;
            font-size: 14px;
            line-height: 1.6;
        }

        .checkout-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .back-button,
        .confirm-button {
            flex: 1;
            padding: 14px;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
        }

        .back-button {
            background: #eee;
            color: #555;
        }

        .confirm-button {
            background: #6738d3;
            color: white;
            border: none;
        }

        @media (max-width: 600px) {
            .event-info {
                align-items: flex-start;
            }

            .event-info img {
                width: 95px;
                height: 125px;
            }

            .checkout-card {
                padding: 20px;
            }

            .checkout-actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">
        <a href="<?= base_url('/') ?>" class="logo">TicketIn.</a>
        <a href="<?= base_url('/') ?>" class="home">Home</a>
    </nav>

    <main class="container">

        <div class="page-title">
            <h1>Checkout</h1>
            <p>Periksa kembali pesanan tiket kamu sebelum melanjutkan.</p>
        </div>

        <section class="checkout-card">

            <!-- INFORMASI EVENT -->
            <div class="event-info">

                <?php if (!empty($event['poster'])): ?>
                    <img
                        src="<?= base_url('assets/image/' . esc($event['poster'])) ?>"
                        alt="<?= esc($event['event_name']) ?>"
                    >
                <?php endif; ?>

                <div>
                    <h2><?= esc($event['event_name']) ?></h2>

                    <p>
                        Artis: <?= esc($event['artist_name']) ?>
                    </p>

                    <p>
                        📅 <?= date('d F Y', strtotime($event['event_date'])) ?>
                    </p>

                    <p>
                        📍 <?= esc($event['venue']) ?>
                    </p>
                </div>

            </div>

            <!-- DETAIL TIKET -->
            <h3 class="section-title">Detail Pesanan</h3>

            <div class="ticket-row">
                <span>Kategori Tiket</span>
                <strong><?= esc($ticket['ticket_name']) ?></strong>
            </div>

            <div class="ticket-row">
                <span>Harga per Tiket</span>
                <strong>
                    Rp<?= number_format($unitPrice, 0, ',', '.') ?>
                </strong>
            </div>

            <div class="ticket-row">
                <span>Jumlah Tiket</span>
                <strong><?= number_format($quantity) ?> tiket</strong>
            </div>

            <div class="price-summary">

                <div class="ticket-row">
                    <span>Subtotal</span>
                    <strong>
                        Rp<?= number_format($subtotal, 0, ',', '.') ?>
                    </strong>
                </div>

                <div class="ticket-row">
                    <span>Biaya Admin</span>
                    <strong>Rp0</strong>
                </div>

                <div class="total-row">
                    <span>Total Pembayaran</span>

                    <div class="total-price">
                        Rp<?= number_format($subtotal, 0, ',', '.') ?>
                    </div>
                </div>

            </div>

            <!-- INFORMASI -->
            <div class="notice">
                <strong>Informasi Pemesanan</strong><br>
                Setelah pesanan dikonfirmasi, sistem akan membuat kode booking
                dan menahan kuota tiket selama 15 menit.
                Selesaikan pembayaran sebelum batas waktu berakhir.
            </div>

            <!-- TOMBOL -->
            <div class="checkout-actions">

                <a
                    href="<?= base_url('events/' . $event['slug']) ?>"
                    class="back-button"
                >
                    Kembali
                </a>

                <form
                    action="<?= base_url('booking/create') ?>"
                    method="POST"
                    style="flex: 1;"
                >
                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="ticket_category_id"
                        value="<?= esc($ticket['id']) ?>"
                    >

                    <input
                        type="hidden"
                        name="quantity"
                        value="<?= esc($quantity) ?>"
                    >

                    <button
                        type="submit"
                        class="confirm-button"
                        style="width: 100%;"
                    >
                        Konfirmasi Pesanan
                    </button>
                </form>

            </div>

        </section>

    </main>

</body>
</html>
