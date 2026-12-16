
<?php
$payment = $payment ?? null;
$items = $items ?? [];

$expiredAt = $booking['expired_at'] ?? null;
$expiredTimestamp = $expiredAt ? strtotime($expiredAt) : 0;
$expiredTimestampMs = $expiredTimestamp * 1000;

$isExpired = $expiredTimestamp > 0 && $expiredTimestamp <= time();

$paymentStatus = $payment['status'] ?? null;
$isSuccess = $paymentStatus === 'success';
$isPending = $paymentStatus === 'pending';

$successMessage = session()->getFlashdata('success');
$errorMessage = session()->getFlashdata('error');

$formatDate = function ($value) {
    if (!$value) return '-';

    return date('d M Y H:i:s', strtotime($value));
};

$formatPrice = function ($value) {
    return 'Rp' . number_format((float) $value, 0, ',', '.');
};

$paymentMethodLabel = function ($method) {
    return match ($method) {
        'bank_transfer' => 'Bank Transfer',
        'e_wallet' => 'E-Wallet',
        default => $method
    };
};
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pembayaran - TicketIn</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #F7F7FB;
            color: #25233A;
        }

        .navbar {
            background: #17152B;
            padding: 20px 8%;
        }

        .logo {
            color: #FF4D8D;
            font-size: 25px;
            font-weight: bold;
            text-decoration: none;
        }

        .container {
            max-width: 760px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,.05);
        }

        /* HEADER */

        .success-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .success-icon {
            width: 58px;
            height: 58px;
            background: #E5F8ED;
            color: #21864B;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 32px;
            font-weight: bold;
            margin: 0 auto 13px;
        }

        .success-title {
            color: #21864B;
            font-size: 25px;
            margin-bottom: 9px;
        }

        .success-description {
            color: #888;
            font-size: 13px;
            line-height: 1.7;
        }

        /* COUNTDOWN */

        .countdown-card {
            background: #FFF3D9;
            border: 1px solid #F0D69E;
            border-radius: 12px;
            padding: 22px;
            text-align: center;
            margin-bottom: 20px;
        }

        .countdown-title {
            font-size: 15px;
            font-weight: bold;
            color: #25233A;
        }

        .countdown-value {
            font-size: 42px;
            font-weight: bold;
            color: #B77900;
            margin: 9px 0;
            font-variant-numeric: tabular-nums;
        }

        .countdown-description {
            color: #888;
            font-size: 12px;
            line-height: 1.6;
        }

        .countdown-card.warning {
            background: #FFE8E8;
            border-color: #F3B8B8;
        }

        .countdown-card.warning .countdown-value,
        .countdown-card.warning .countdown-title {
            color: #D33;
        }

        /* BOOKING SUMMARY */

        .summary-card {
            background: #F1F1F5;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin: 13px 0;
            font-size: 13px;
        }

        .summary-label {
            color: #777;
            flex: 1;
        }

        .summary-value {
            color: #25233A;
            font-weight: bold;
            text-align: right;
            flex: 1.5;
            overflow-wrap: anywhere;
        }

        .summary-amount {
            color: #6738D3;
            font-size: 18px;
            font-weight: bold;
            text-align: right;
        }

        .summary-divider {
            border: 0;
            border-top: 1px solid #D8D5DF;
            margin: 15px 0;
        }

        .status-pending {
            color: #B77900;
            font-weight: bold;
        }

        .status-expired {
            color: #D33;
            font-weight: bold;
        }

        .status-success {
            color: #21864B;
            font-weight: bold;
        }

        /* NOTICE */

        .notice {
            background: #FFF6E5;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 25px;
            text-align: center;
        }

        .notice-title {
            color: #966000;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .notice-text {
            color: #966000;
            font-size: 12px;
            line-height: 1.7;
        }

        /* PAYMENT METHOD */

        .section-title {
            font-size: 18px;
            margin-bottom: 15px;
        }

        .method {
            display: flex;
            align-items: center;
            gap: 12px;
            background: white;
            border: 1px solid #D9D9D9;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: .2s;
        }

        .method:hover {
            border-color: #6738D3;
            background: #FBF9FF;
        }

        .method input {
            accent-color: #6738D3;
            width: 17px;
            height: 17px;
        }

        .method:has(input:checked) {
            border: 2px solid #6738D3;
            background: #FBF9FF;
        }

        .method-icon {
            width: 35px;
            height: 35px;
            background: #F3EEFF;
            color: #6738D3;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 18px;
            font-weight: bold;
        }

        .method-name {
            font-size: 14px;
            font-weight: bold;
        }

        /* CONFIRMATION */

        .instruction-banner {
            background: #E5F8ED;
            color: #21864B;
            padding: 15px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .confirmation-card {
            background: #F3EEFF;
            color: #6738D3;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .confirmation-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .confirmation-card p {
            font-size: 13px;
            line-height: 1.9;
            overflow-wrap: anywhere;
        }

        /* BUTTON */

        .button {
            display: block;
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 9px;
            background: #6738D3;
            color: white;
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            margin-top: 15px;
            transition: .2s;
        }

        .button:hover {
            background: #542BB5;
        }

        .button:disabled {
            background: #AAA;
            cursor: not-allowed;
        }

        .button-secondary {
            background: #F3EEFF;
            color: #6738D3;
        }

        .button-secondary:hover {
            background: #E7DDFF;
        }

        /* MESSAGES */

        .message {
            padding: 14px;
            border-radius: 9px;
            margin-bottom: 15px;
            font-size: 13px;
            line-height: 1.7;
            background: #F3EEFF;
            color: #6035C5;
        }

        .success-message {
            background: #E5F8ED;
            color: #21864B;
            padding: 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            line-height: 1.7;
        }

        .expired-message {
            background: #FFE8E8;
            color: #C33;
            padding: 17px;
            border-radius: 10px;
            margin-bottom: 18px;
            line-height: 1.7;
            font-size: 13px;
        }

        .simulation-notice {
            background: #FFF6E5;
            color: #966000;
            padding: 14px;
            border-radius: 9px;
            font-size: 12px;
            line-height: 1.7;
            margin-top: 18px;
        }

        .back-link {
            display: block;
            text-align: center;
            color: #6738D3;
            text-decoration: none;
            font-size: 13px;
            margin-top: 20px;
        }

        @media (max-width: 550px) {
            .navbar {
                padding: 18px 5%;
            }

            .container {
                margin: 22px auto;
                padding: 0 13px;
            }

            .card {
                padding: 20px;
            }

            .success-title {
                font-size: 22px;
            }

            .countdown-value {
                font-size: 37px;
            }

            .summary-card {
                padding: 15px;
            }

            .summary-row {
                font-size: 12px;
                gap: 10px;
            }

            .summary-amount {
                font-size: 16px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <a href="<?= base_url('/') ?>" class="logo">TicketIn.</a>
</nav>

<main class="container">

    <div class="card">

        <?php if ($successMessage): ?>
            <div class="success-message">
                <?= esc($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="message">
                <?= esc($errorMessage) ?>
            </div>
        <?php endif; ?>


        <?php if ($isSuccess): ?>

            <!-- =================================
                 PAYMENT SUCCESS
            ================================== -->

            <div class="success-header">

                <div class="success-icon">✓</div>

                <h1 class="success-title">
                    Pembayaran Berhasil!
                </h1>

                <p class="success-description">
                    Pembayaran kamu berhasil dikonfirmasi.
                    E-ticket sudah diterbitkan dan dapat dilihat melalui halaman My E-Tickets.
                </p>

            </div>

            <div class="summary-card">

                <div class="summary-row">
                    <span class="summary-label">Kode Booking</span>
                    <strong class="summary-value">
                        <?= esc($booking['booking_code']) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Event</span>
                    <strong class="summary-value">
                        <?= esc($event['event_name']) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Total Pembayaran</span>
                    <strong class="summary-amount">
                        <?= $formatPrice($booking['total_amount']) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Status</span>
                    <strong class="status-success">Berhasil</strong>
                </div>

            </div>

            <a href="<?= base_url('customer/tickets') ?>" class="button">
                Lihat My E-Tickets
            </a>


        <?php elseif ($isExpired): ?>

            <!-- =================================
                 PAYMENT EXPIRED
            ================================== -->

            <div class="success-header">

                <div class="success-icon"
                     style="background:#FFE8E8;color:#D33;">
                    !
                </div>

                <h1 class="success-title" style="color:#D33;">
                    Waktu Pembayaran Habis
                </h1>

                <p class="success-description">
                    Booking kamu sudah melewati batas waktu pembayaran.
                </p>

            </div>

            <div class="expired-message">
                Kuota tiket yang ditahan selama proses booking akan mengikuti
                mekanisme kedaluwarsa pada sistem.
                Silakan kembali ke My Bookings untuk melihat status pesanan.
            </div>

            <a href="<?= base_url('customer/bookings') ?>" class="button">
                Kembali ke My Bookings
            </a>


        <?php elseif (!$payment): ?>

            <!-- =================================
                 BOOKING SUCCESS / BEFORE PAYMENT
            ================================== -->

            <div class="success-header">

                <div class="success-icon">✓</div>

                <h1 class="success-title">
                    Booking Berhasil!
                </h1>

                <p class="success-description">
                    Pesanan tiket kamu berhasil dibuat.
                    Silakan selesaikan pembayaran sebelum batas waktu berakhir.
                </p>

            </div>


            <!-- COUNTDOWN -->

            <div class="countdown-card" id="countdownCard">

                <p class="countdown-title" id="countdownTitle">
                    Selesaikan Pembayaran Dalam
                </p>

                <div class="countdown-value" id="countdown">
                    --:--
                </div>

                <p class="countdown-description" id="countdownDescription">
                    Batas waktu pembayaran adalah 15 menit sejak booking dibuat.
                </p>

            </div>


            <!-- BOOKING SUMMARY -->

            <div class="summary-card">

                <div class="summary-row">
                    <span class="summary-label">Kode Booking</span>
                    <strong class="summary-value">
                        <?= esc($booking['booking_code']) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Event</span>
                    <strong class="summary-value">
                        <?= esc($event['event_name']) ?>
                    </strong>
                </div>

                <?php foreach ($items as $item): ?>

                    <div class="summary-row">
                        <span class="summary-label">
                            <?= esc($item['ticket_name']) ?>
                        </span>

                        <strong class="summary-value">
                            <?= esc($item['quantity']) ?> tiket
                        </strong>
                    </div>

                <?php endforeach; ?>

                <hr class="summary-divider">

                <div class="summary-row">
                    <span class="summary-label">Total Pembayaran</span>
                    <strong class="summary-amount">
                        <?= $formatPrice($booking['total_amount']) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Status</span>
                    <strong class="status-pending" id="bookingStatus">
                        Pending
                    </strong>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Batas Pembayaran</span>
                    <strong class="summary-value">
                        <?= esc($formatDate($expiredAt)) ?>
                    </strong>
                </div>

            </div>


            <!-- NOTICE -->

            <div class="notice">

                <p class="notice-title">Perhatian!</p>

                <p class="notice-text">
                    Kuota tiket ditahan selama 15 menit.
                    Jika pembayaran tidak diselesaikan sampai batas waktu,
                    booking akan dinyatakan expired dan kuota dikembalikan
                    sesuai mekanisme sistem.
                </p>

            </div>


            <!-- PAYMENT METHOD -->

            <h3 class="section-title">
                Pilih Metode Pembayaran
            </h3>

            <form
                action="<?= base_url('payment/create') ?>"
                method="POST"
                id="paymentForm"
            >

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="booking_code"
                    value="<?= esc($booking['booking_code']) ?>"
                >

                <label class="method">

                    <input
                        type="radio"
                        name="payment_method"
                        value="bank_transfer"
                        required
                        checked
                    >

                    <span class="method-icon">▤</span>

                    <span class="method-name">
                        Bank Transfer
                    </span>

                </label>

                <label class="method">

                    <input
                        type="radio"
                        name="payment_method"
                        value="e_wallet"
                        required
                    >

                    <span class="method-icon">▣</span>

                    <span class="method-name">
                        E-Wallet
                    </span>

                </label>

                <button type="submit" class="button" id="createButton">
                    Buat Pembayaran
                </button>

            </form>


        <?php elseif ($isPending): ?>

            <!-- =================================
                 PAYMENT CREATED
            ================================== -->

            <div class="instruction-banner">
                Pembayaran berhasil dibuat. Silakan lanjutkan proses pembayaran.
            </div>


            <!-- COUNTDOWN -->

            <div class="countdown-card" id="countdownCard">

                <p class="countdown-title" id="countdownTitle">
                    Selesaikan Pembayaran Dalam
                </p>

                <div class="countdown-value" id="countdown">
                    --:--
                </div>

                <p class="countdown-description" id="countdownDescription">
                    Segera selesaikan pembayaran sebelum waktu habis.
                </p>

            </div>


            <!-- PAYMENT SUMMARY -->

            <div class="summary-card">

                <div class="summary-row">
                    <span class="summary-label">Kode Booking</span>
                    <strong class="summary-value">
                        <?= esc($booking['booking_code']) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Event</span>
                    <strong class="summary-value">
                        <?= esc($event['event_name']) ?>
                    </strong>
                </div>

                <?php foreach ($items as $item): ?>

                    <div class="summary-row">
                        <span class="summary-label">
                            <?= esc($item['ticket_name']) ?>
                            (<?= esc($item['quantity']) ?>x)
                        </span>

                        <strong class="summary-value">
                            <?= $formatPrice($item['subtotal']) ?>
                        </strong>
                    </div>

                <?php endforeach; ?>

                <hr class="summary-divider">

                <div class="summary-row">
                    <span class="summary-label">Total Pembayaran</span>
                    <strong class="summary-amount">
                        <?= $formatPrice($payment['amount']) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span class="summary-label">Batas Pembayaran</span>
                    <strong class="summary-value">
                        <?= esc($formatDate($expiredAt)) ?>
                    </strong>
                </div>

            </div>


            <!-- CONFIRMATION -->

            <h3 class="section-title">
                Konfirmasi Pembayaran
            </h3>

            <div class="confirmation-card">

                <p class="confirmation-title">
                    Pembayaran berhasil dibuat.
                </p>

                <p>
                    Referensi:
                    <strong>
                        <?= esc($payment['payment_reference']) ?>
                    </strong>
                </p>

                <p>
                    Metode:
                    <strong>
                        <?= esc($paymentMethodLabel($payment['payment_method'])) ?>
                    </strong>
                </p>

                <p>
                    Status:
                    <strong>Menunggu Pembayaran</strong>
                </p>

                <p>
                    Nominal:
                    <strong>
                        <?= $formatPrice($payment['amount']) ?>
                    </strong>
                </p>

            </div>


            <!-- SIMULATE PAYMENT -->

            <form
                action="<?= base_url('payment/confirm') ?>"
                method="POST"
                id="confirmForm"
            >

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="booking_code"
                    value="<?= esc($booking['booking_code']) ?>"
                >

                <button
                    type="submit"
                    class="button"
                    id="confirmButton"
                >
                    Simulasikan Pembayaran Berhasil
                </button>

            </form>

            <div class="simulation-notice">
                <strong>Informasi:</strong>
                TicketIn menggunakan sistem simulasi pembayaran.
                Tombol simulasi hanya untuk pengujian proyek dan tidak memproses uang sungguhan.
            </div>

        <?php else: ?>

            <div class="message">
                Status pembayaran:
                <strong><?= esc($paymentStatus) ?></strong>
            </div>

            <a href="<?= base_url('customer/bookings') ?>" class="button">
                Kembali ke My Bookings
            </a>

        <?php endif; ?>

        <a href="<?= base_url('customer/bookings') ?>" class="back-link">
            Kembali ke My Bookings
        </a>

    </div>

</main>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const countdownCard = document.getElementById('countdownCard');

    if (!countdownCard) return;

    const expiredAt = <?= json_encode($expiredTimestampMs) ?>;

    const countdown = document.getElementById('countdown');
    const countdownTitle = document.getElementById('countdownTitle');
    const countdownDescription = document.getElementById('countdownDescription');

    const createButton = document.getElementById('createButton');
    const confirmButton = document.getElementById('confirmButton');

    const paymentForm = document.getElementById('paymentForm');
    const confirmForm = document.getElementById('confirmForm');

    const bookingStatus = document.getElementById('bookingStatus');

    let interval = null;

    function expirePayment() {

        countdown.textContent = '00:00';

        countdownTitle.textContent = 'Waktu Pembayaran Habis';

        countdownDescription.textContent =
            'Masa pembayaran booking ini telah berakhir. Silakan kembali ke My Bookings.';

        countdownCard.classList.add('warning');

        if (bookingStatus) {
            bookingStatus.textContent = 'Expired';
            bookingStatus.classList.remove('status-pending');
            bookingStatus.classList.add('status-expired');
        }

        if (createButton) {
            createButton.disabled = true;
            createButton.textContent = 'Waktu Pembayaran Habis';
        }

        if (confirmButton) {
            confirmButton.disabled = true;
            confirmButton.textContent = 'Waktu Pembayaran Habis';
        }

        if (paymentForm) {
            paymentForm.querySelectorAll('input').forEach(function(input) {
                input.disabled = true;
            });
        }

        if (interval) {
            clearInterval(interval);
        }

        if (!document.getElementById('expiredNotice')) {

            const notice = document.createElement('div');

            notice.id = 'expiredNotice';
            notice.className = 'expired-message';

            notice.innerHTML =
                '<strong>Waktu Pembayaran Telah Habis!</strong><br>' +
                'Silakan kembali ke My Bookings untuk melihat status pesanan.';

            countdownCard.insertAdjacentElement('afterend', notice);
        }
    }

    function updateCountdown() {

        const remaining = Math.max(0, Math.floor((expiredAt - Date.now()) / 1000));

        if (!expiredAt || remaining <= 0) {
            expirePayment();
            return;
        }

        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;

        countdown.textContent =
            String(minutes).padStart(2, '0') + ':' +
            String(seconds).padStart(2, '0');

        if (remaining <= 60) {
            countdownCard.classList.add('warning');

            countdownTitle.textContent = 'Segera Selesaikan Pembayaran!';

            countdownDescription.textContent =
                'Waktu pembayaran tersisa kurang dari satu menit.';
        }
    }

    updateCountdown();

    interval = setInterval(updateCountdown, 1000);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            updateCountdown();
        }
    });

    // Cegah pengiriman form jika waktu sudah habis.
    [paymentForm, confirmForm].forEach(function(form) {
        if (!form) return;

        form.addEventListener('submit', function(event) {
            if (Date.now() >= expiredAt) {
                event.preventDefault();
                expirePayment();
            }
        });
    });

});
</script>

</body>
</html>
