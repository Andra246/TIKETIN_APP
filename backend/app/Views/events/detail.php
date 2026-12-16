
<?php
$today = date('Y-m-d');
$eventDate = $event['event_date'] ?? '';

$eventPassed = !empty($eventDate) && $eventDate < $today;

function rupiah($amount)
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= esc($event['event_name']) ?> - TicketIn</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f6fb;
            color: #25233a;
        }

        /* NAVBAR */
        .navbar {
            background: #17152b;
            color: white;
            padding: 18px 8%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #ff4d8d;
            text-decoration: none;
        }

        .navbar a.home-link {
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        .navbar a.home-link:hover {
            color: #ff8caf;
        }

        /* MAIN CONTAINER */
        .container {
            max-width: 1150px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .breadcrumb {
            margin-bottom: 20px;
            font-size: 13px;
            color: #888;
        }

        .breadcrumb a {
            color: #6738d3;
            text-decoration: none;
        }

        /* EVENT DETAIL */
        .event-detail {
            display: grid;
            grid-template-columns: 370px 1fr;
            gap: 35px;
            background: white;
            padding: 28px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,.05);
        }

        .poster {
            width: 100%;
            height: 460px;
            object-fit: cover;
            border-radius: 12px;
            background: #eee9fa;
        }

        .poster-placeholder {
            height: 460px;
            border-radius: 12px;
            background: #eee9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6738d3;
            font-size: 55px;
        }

        .event-info {
            padding: 5px 0;
        }

        .event-category {
            display: inline-block;
            padding: 7px 13px;
            background: #eee9fa;
            color: #6738d3;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .artist {
            color: #ff4d8d;
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .event-info h1 {
            font-size: 30px;
            line-height: 1.3;
            margin-bottom: 20px;
        }

        .event-meta {
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-bottom: 22px;
        }

        .meta-item {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            font-size: 14px;
            color: #555;
            line-height: 1.6;
        }

        .meta-icon {
            width: 22px;
            flex-shrink: 0;
        }

        .event-description {
            border-top: 1px solid #eee;
            padding-top: 20px;
            margin-top: 20px;
        }

        .event-description h3 {
            margin-bottom: 12px;
            font-size: 18px;
        }

        .event-description p {
            color: #666;
            font-size: 14px;
            line-height: 1.8;
        }

        /* EVENT NOTICE */
        .event-notice {
            margin-top: 20px;
            padding: 14px 17px;
            border-radius: 9px;
            background: #fff3d9;
            color: #996900;
            font-size: 13px;
            line-height: 1.6;
        }

        /* TICKET SECTION */
        .section-title {
            margin: 40px 0 8px;
            font-size: 25px;
        }

        .section-subtitle {
            color: #888;
            font-size: 14px;
            margin-bottom: 22px;
        }

        .ticket-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .ticket-card {
            position: relative;
            background: white;
            padding: 23px;
            border-radius: 12px;
            border: 1px solid #eee;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
            transition: .2s;
        }

        .ticket-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 7px 18px rgba(0,0,0,.07);
        }

        .ticket-card.selected {
            border: 2px solid #6738d3;
            background: #faf8ff;
        }

        .ticket-card.unavailable {
            opacity: .75;
        }

        .ticket-card h3 {
            font-size: 19px;
            margin-bottom: 10px;
        }

        .ticket-price {
            color: #6738d3;
            font-size: 23px;
            font-weight: bold;
            margin: 12px 0 16px;
        }

        .ticket-card p {
            color: #666;
            margin: 9px 0;
            font-size: 13px;
        }

        .ticket-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            background: #e8f8ee;
            color: #21864b;
            font-size: 11px;
            font-weight: bold;
            margin-top: 10px;
        }

        .ticket-status.sold-out,
        .ticket-status.closed {
            background: #ffe8e8;
            color: #d33;
        }

        .ticket-status.upcoming {
            background: #fff3d9;
            color: #a56b00;
        }

        .ticket-select {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 17px;
            cursor: pointer;
            color: #6035c5;
            font-weight: bold;
            font-size: 13px;
        }

        .ticket-select input {
            accent-color: #6738d3;
            width: 17px;
            height: 17px;
        }

        /* BOOKING PANEL */
        .booking-panel {
            margin-top: 28px;
            background: white;
            padding: 26px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
        }

        .booking-panel h3 {
            margin-bottom: 18px;
            font-size: 20px;
        }

        .selection-message {
            color: #777;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 15px 0 22px;
        }

        .quantity-control button {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 8px;
            background: #eee8ff;
            color: #6035c5;
            font-size: 20px;
            cursor: pointer;
        }

        .quantity-control button:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .quantity-control input {
            width: 65px;
            padding: 9px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 7px;
        }

        .total-label {
            color: #777;
            font-size: 13px;
        }

        .total-price {
            color: #6738d3;
            font-size: 27px;
            font-weight: bold;
            margin: 8px 0 22px;
        }

        .booking-button {
            width: 100%;
            padding: 15px;
            background: #6738d3;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: .2s;
        }

        .booking-button:hover:not(:disabled) {
            background: #5428b8;
        }

        .booking-button:disabled {
            background: #aaa;
            cursor: not-allowed;
        }

        /* EMPTY */
        .empty {
            background: white;
            padding: 30px;
            border-radius: 12px;
            color: #777;
            text-align: center;
        }

        /* FOOTER */
        footer {
            margin-top: 60px;
            padding: 25px;
            background: #17152b;
            color: #bbb5d0;
            text-align: center;
            font-size: 12px;
        }

        /* RESPONSIVE */
        @media (max-width: 800px) {
            .event-detail {
                grid-template-columns: 1fr;
            }

            .poster {
                height: auto;
                max-height: 500px;
            }

            .poster-placeholder {
                height: 300px;
            }

            .ticket-list {
                grid-template-columns: 1fr;
            }

            .event-info h1 {
                font-size: 25px;
            }
        }

        @media (max-width: 480px) {
            .navbar {
                padding: 17px 5%;
            }

            .container {
                padding: 0 14px;
                margin: 25px auto;
            }

            .event-detail {
                padding: 17px;
            }

            .event-info h1 {
                font-size: 23px;
            }

            .section-title {
                font-size: 22px;
            }

            .booking-panel {
                padding: 19px;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">

        <a href="<?= site_url('/') ?>" class="logo">
            TicketIn.
        </a>

        <a href="<?= site_url('/') ?>" class="home-link">
            ← Back to Home
        </a>

    </nav>


    <main class="container">

        <div class="breadcrumb">
            <a href="<?= site_url('/') ?>">Home</a>
            / Event Details
        </div>


        <!-- INFORMASI EVENT -->
        <section class="event-detail">

            <div>

                <?php if (!empty($event['poster'])): ?>

                    <img
                        class="poster"
                        src="<?= base_url('assets/image/' . rawurlencode($event['poster'])) ?>"
                        alt="<?= esc($event['event_name']) ?>"
                    >

                <?php else: ?>

                    <div class="poster-placeholder">
                        🎤
                    </div>

                <?php endif; ?>

            </div>


            <div class="event-info">

                <?php if (!empty($event['category_name'])): ?>

                    <span class="event-category">
                        <?= esc($event['category_name']) ?>
                    </span>

                <?php endif; ?>

                <div class="artist">
                    <?= esc($event['artist_name']) ?>
                </div>

                <h1>
                    <?= esc($event['event_name']) ?>
                </h1>


                <div class="event-meta">

                    <div class="meta-item">
                        <span class="meta-icon">📅</span>

                        <span>
                            <?= date('d F Y', strtotime($event['event_date'])) ?>
                        </span>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon">🕒</span>

                        <span>
                            <?= date('H:i', strtotime($event['start_time'])) ?>

                            <?php if (!empty($event['end_time'])): ?>
                                - <?= date('H:i', strtotime($event['end_time'])) ?>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="meta-item">
                        <span class="meta-icon">📍</span>

                        <span>
                            <?= esc($event['venue']) ?>
                        </span>
                    </div>

                    <?php if (!empty($event['address'])): ?>

                        <div class="meta-item">
                            <span class="meta-icon">🗺️</span>

                            <span>
                                <?= esc($event['address']) ?>
                            </span>
                        </div>

                    <?php endif; ?>

                </div>


                <div class="event-description">

                    <h3>About This Event</h3>

                    <p>
                        <?= nl2br(esc(
                            $event['description'] ??
                            'Belum ada deskripsi event.'
                        )) ?>
                    </p>

                </div>


                <?php if ($eventPassed): ?>

                    <div class="event-notice">
                        Event ini sudah melewati tanggal pelaksanaan.
                        Pemesanan tiket tidak tersedia.
                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- KATEGORI TIKET -->
        <h2 class="section-title">
            Pilih Kategori Tiket
        </h2>

        <p class="section-subtitle">
            Pilih kategori dan jumlah tiket yang ingin kamu pesan.
        </p>


        <?php if (!empty($ticketCategories)): ?>

            <form
                id="ticketForm"
                action="<?= site_url('checkout') ?>"
                method="POST"
            >

                <?= csrf_field() ?>


                <div class="ticket-list">

                    <?php foreach ($ticketCategories as $ticket): ?>

                        <?php
                        $remainingQuota = max(
                            0,
                            (int) $ticket['quota']
                            - (int) $ticket['reserved_qty']
                            - (int) $ticket['sold_qty']
                        );

                        $maxQuantity = min(
                            $remainingQuota,
                            (int) $ticket['max_per_order']
                        );

                        $now = time();

                        $saleStart = !empty($ticket['sale_start'])
                            ? strtotime($ticket['sale_start'])
                            : null;

                        $saleEnd = !empty($ticket['sale_end'])
                            ? strtotime($ticket['sale_end'])
                            : null;

                        $isSaleUpcoming = $saleStart !== null
                            && $now < $saleStart;

                        $isSaleEnded = $saleEnd !== null
                            && $now > $saleEnd;

                        $isAvailable = (
                            $maxQuantity > 0
                            && !$isSaleUpcoming
                            && !$isSaleEnded
                            && !$eventPassed
                        );
                        ?>


                        <div class="ticket-card <?= !$isAvailable ? 'unavailable' : '' ?>">

                            <h3>
                                <?= esc($ticket['ticket_name']) ?>
                            </h3>

                            <div class="ticket-price">
                                <?= rupiah($ticket['price']) ?>
                            </div>

                            <p>
                                Sisa tiket:
                                <strong>
                                    <?= number_format($remainingQuota) ?>
                                </strong>
                            </p>

                            <p>
                                Maksimal pembelian:
                                <?= esc($ticket['max_per_order']) ?> tiket
                            </p>


                            <?php if (!empty($ticket['sale_start'])): ?>

                                <p>
                                    Mulai penjualan:
                                    <?= date(
                                        'd M Y H:i',
                                        strtotime($ticket['sale_start'])
                                    ) ?>
                                </p>

                            <?php endif; ?>


                            <?php if (!empty($ticket['sale_end'])): ?>

                                <p>
                                    Akhir penjualan:
                                    <?= date(
                                        'd M Y H:i',
                                        strtotime($ticket['sale_end'])
                                    ) ?>
                                </p>

                            <?php endif; ?>


                            <?php if ($eventPassed): ?>

                                <span class="ticket-status closed">
                                    Event Berakhir
                                </span>

                            <?php elseif ($isSaleUpcoming): ?>

                                <span class="ticket-status upcoming">
                                    Penjualan Belum Dibuka
                                </span>

                            <?php elseif ($isSaleEnded): ?>

                                <span class="ticket-status closed">
                                    Penjualan Ditutup
                                </span>

                            <?php elseif ($maxQuantity <= 0): ?>

                                <span class="ticket-status sold-out">
                                    Sold Out
                                </span>

                            <?php else: ?>

                                <span class="ticket-status">
                                    Tersedia
                                </span>

                                <label class="ticket-select">

                                    <input
                                        type="radio"
                                        name="ticket_category_id"
                                        value="<?= esc($ticket['id']) ?>"
                                        data-name="<?= esc($ticket['ticket_name']) ?>"
                                        data-price="<?= esc($ticket['price']) ?>"
                                        data-max="<?= $maxQuantity ?>"
                                    >

                                    Pilih tiket ini

                                </label>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>


                <!-- RINGKASAN PEMESANAN -->
                <div class="booking-panel">

                    <h3>Ringkasan Pemesanan</h3>

                    <p
                        id="selectedTicket"
                        class="selection-message"
                        aria-live="polite"
                    >
                        Silakan pilih kategori tiket terlebih dahulu.
                    </p>


                    <div class="quantity-control">

                        <span>Jumlah tiket:</span>

                        <button
                            type="button"
                            id="decreaseBtn"
                            disabled
                            aria-label="Kurangi jumlah"
                        >
                            −
                        </button>


                        <input
                            type="number"
                            id="quantity"
                            name="quantity"
                            value="1"
                            min="1"
                            max="1"
                            disabled
                            inputmode="numeric"
                        >


                        <button
                            type="button"
                            id="increaseBtn"
                            disabled
                            aria-label="Tambah jumlah"
                        >
                            +
                        </button>

                    </div>


                    <p class="total-label">
                        Total Harga
                    </p>

                    <div
                        class="total-price"
                        id="totalPrice"
                        aria-live="polite"
                    >
                        Rp0
                    </div>


                    <button
                        type="submit"
                        id="bookingButton"
                        class="booking-button"
                        disabled
                    >
                        Pilih Kategori Tiket
                    </button>

                </div>

            </form>

        <?php else: ?>

            <div class="empty">
                Belum ada kategori tiket yang tersedia untuk event ini.
            </div>

        <?php endif; ?>

    </main>


    <!-- JAVASCRIPT -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const ticketRadios = document.querySelectorAll(
                'input[name="ticket_category_id"]'
            );

            const ticketForm = document.getElementById('ticketForm');
            const quantityInput = document.getElementById('quantity');
            const decreaseBtn = document.getElementById('decreaseBtn');
            const increaseBtn = document.getElementById('increaseBtn');
            const totalPrice = document.getElementById('totalPrice');
            const selectedTicket = document.getElementById('selectedTicket');
            const bookingButton = document.getElementById('bookingButton');

            if (
                !ticketForm ||
                !quantityInput ||
                !decreaseBtn ||
                !increaseBtn ||
                !totalPrice ||
                !selectedTicket ||
                !bookingButton
            ) {
                return;
            }

            let selectedPrice = 0;
            let selectedMax = 1;
            let selectedName = '';

            function formatRupiah(value) {
                return 'Rp' + new Intl.NumberFormat('id-ID', {
                    maximumFractionDigits: 0
                }).format(value);
            }

            function updateTotal() {

                const quantity = Number(quantityInput.value) || 1;

                totalPrice.textContent = formatRupiah(
                    selectedPrice * quantity
                );

                decreaseBtn.disabled = quantity <= 1;
                increaseBtn.disabled = quantity >= selectedMax;
            }


            // Memilih kategori tiket
            ticketRadios.forEach(function (radio) {

                radio.addEventListener('change', function () {

                    selectedPrice = Number(this.dataset.price);
                    selectedMax = Number(this.dataset.max);
                    selectedName = this.dataset.name;

                    quantityInput.disabled = false;
                    quantityInput.min = 1;
                    quantityInput.max = selectedMax;
                    quantityInput.value = 1;

                    selectedTicket.textContent =
                        'Kategori dipilih: ' + selectedName;

                    bookingButton.disabled = false;
                    bookingButton.textContent =
                        'Lanjutkan Pemesanan';

                    document.querySelectorAll('.ticket-card').forEach(
                        function (card) {
                            card.classList.remove('selected');
                        }
                    );

                    this.closest('.ticket-card').classList.add('selected');

                    updateTotal();

                });

            });


            // Mengurangi jumlah tiket
            decreaseBtn.addEventListener('click', function () {

                const quantity = Number(quantityInput.value);

                if (quantity > 1) {
                    quantityInput.value = quantity - 1;
                    updateTotal();
                }

            });


            // Menambah jumlah tiket
            increaseBtn.addEventListener('click', function () {

                const quantity = Number(quantityInput.value);

                if (quantity < selectedMax) {
                    quantityInput.value = quantity + 1;
                    updateTotal();
                }

            });


            // Validasi perubahan jumlah manual
            quantityInput.addEventListener('change', function () {

                let quantity = Number(this.value);

                if (!Number.isFinite(quantity)) {
                    quantity = 1;
                }

                quantity = Math.max(
                    1,
                    Math.min(selectedMax, Math.floor(quantity))
                );

                this.value = quantity;

                updateTotal();

            });


            // Validasi sebelum checkout
            ticketForm.addEventListener('submit', function (event) {

                const selectedRadio = document.querySelector(
                    'input[name="ticket_category_id"]:checked'
                );

                if (!selectedRadio) {
                    event.preventDefault();

                    selectedTicket.textContent =
                        'Silakan pilih kategori tiket terlebih dahulu.';

                    return;
                }

                const quantity = Number(quantityInput.value);

                if (
                    !Number.isInteger(quantity) ||
                    quantity < 1 ||
                    quantity > selectedMax
                ) {
                    event.preventDefault();
                    alert('Jumlah tiket tidak valid.');
                }

            });

        });
    </script>


    <footer>
        &copy; 2026 TicketIn. All Rights Reserved.
    </footer>

</body>
</html>
