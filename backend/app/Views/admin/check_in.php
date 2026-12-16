
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Check-in - TicketIn</title>

    <script src="https://unpkg.com/html5-qrcode"></script>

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
            max-width: 750px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0,0,0,.05);
        }

        h1 {
            margin-bottom: 10px;
        }

        .subtitle {
            color: #888;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        #reader {
            width: 100%;
            max-width: 450px;
            margin: auto;
        }

        .result {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .success {
            background: #e5f8ed;
            color: #21864b;
        }

        .error {
            background: #ffe8e8;
            color: #c33;
        }

        .manual {
            margin-top: 25px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin: 12px 0;
            font-family: Arial, sans-serif;
        }

        button {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            background: #6738d3;
            color: white;
            cursor: pointer;
            font-weight: bold;
            transition: .2s;
        }

        button:hover {
            background: #5327b8;
        }

        .hint {
            font-size: 13px;
            color: #888;
            margin-top: 10px;
            text-align: center;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .stat-card p {
            color: #888;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .stat-card h2 {
            font-size: 26px;
        }

        .stat-success {
            color: #21864b;
        }

        .stat-rejected {
            color: #d33;
        }

        .history-card {
            background: white;
            padding: 25px;
            margin-top: 25px;
            border-radius: 14px;
            overflow-x: auto;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .history-card h2 {
            margin-bottom: 20px;
            font-size: 19px;
        }

        .history-card table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .history-card th,
        .history-card td {
            padding: 13px 10px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 13px;
        }

        .history-card th {
            background: #fafafa;
            color: #888;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .badge-success {
            background: #e5f8ed;
            color: #21864b;
        }

        .badge-rejected {
            background: #ffe8e8;
            color: #d33;
        }

        @media (max-width: 550px) {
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

            .card {
                padding: 20px;
            }

            .stats {
                grid-template-columns: 1fr;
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

    <div class="card">

        <h1>QR Check-in</h1>

        <p class="subtitle">
            Scan QR Code E-Ticket untuk memvalidasi kehadiran customer.
        </p>

        <?php if (session()->getFlashdata('checkin_success')): ?>

            <?php $result = session()->getFlashdata('checkin_success'); ?>

            <div class="result success">
                <strong><?= esc($result['message']) ?></strong><br>
                Nama: <?= esc($result['attendee_name']) ?><br>
                Kode Tiket: <?= esc($result['ticket_code']) ?>
            </div>

        <?php endif; ?>

        <?php if (session()->getFlashdata('checkin_error')): ?>

            <div class="result error">
                <strong>
                    <?= esc(session()->getFlashdata('checkin_error')) ?>
                </strong>
            </div>

        <?php endif; ?>

        <div id="reader"></div>

        <p class="hint">
            Arahkan kamera ke QR Code yang terdapat pada E-Ticket.
        </p>

        <div class="manual">

            <h3>Input Token Manual</h3>

            <form
                action="<?= site_url('admin/check-in/validate') ?>"
                method="POST"
                id="checkinForm"
            >

                <?= csrf_field() ?>

                <input
                    type="text"
                    name="qr_token"
                    id="qr_token"
                    placeholder="Masukkan QR token"
                    required
                >

                <button type="submit">
                    Validasi Tiket
                </button>

            </form>

        </div>

    </div>

    <!-- CHECK-IN STATISTICS -->
    <section class="stats" style="margin-top:25px;">

        <div class="stat-card">

            <p>Successful Check-ins</p>

            <h2 class="stat-success">
                <?= number_format($totalSuccess) ?>
            </h2>

        </div>

        <div class="stat-card">

            <p>Rejected Check-ins</p>

            <h2 class="stat-rejected">
                <?= number_format($totalRejected) ?>
            </h2>

        </div>

    </section>

    <!-- CHECK-IN HISTORY -->
    <section class="history-card">

        <h2>Check-in History</h2>

        <?php if (!empty($history)): ?>

            <table>

                <thead>
                    <tr>
                        <th>Ticket Code</th>
                        <th>Customer</th>
                        <th>Event</th>
                        <th>Admin</th>
                        <th>Check-in Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($history as $item): ?>

                        <tr>

                            <td>
                                <?= esc($item['ticket_code']) ?>
                            </td>

                            <td>
                                <?= esc($item['attendee_name']) ?>
                            </td>

                            <td>
                                <?= esc($item['event_name']) ?>
                            </td>

                            <td>
                                <?= esc($item['admin_name']) ?>
                            </td>

                            <td>
                                <?= !empty($item['checkin_time'])
                                    ? date(
                                        'd M Y H:i',
                                        strtotime($item['checkin_time'])
                                    )
                                    : '-' ?>
                            </td>

                            <td>

                                <?php if ($item['status'] === 'success'): ?>

                                    <span class="badge badge-success">
                                        Success
                                    </span>

                                <?php else: ?>

                                    <span class="badge badge-rejected">
                                        Rejected
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <p style="color:#999; text-align:center; padding:25px;">
                Belum ada riwayat check-in.
            </p>

        <?php endif; ?>

    </section>

</main>

<script>
    let isSubmitting = false;

    function onScanSuccess(decodedText) {
        if (isSubmitting) return;

        isSubmitting = true;

        const input = document.getElementById('qr_token');
        const form = document.getElementById('checkinForm');

        input.value = decodedText;

        scanner.clear().then(() => {
            form.submit();
        }).catch(() => {
            form.submit();
        });
    }

    const scanner = new Html5QrcodeScanner(
        "reader",
        {
            fps: 10,
            qrbox: {
                width: 250,
                height: 250
            }
        },
        false
    );

    scanner.render(onScanSuccess);
</script>

</body>
</html>
