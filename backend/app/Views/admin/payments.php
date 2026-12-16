
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pembayaran - TicketIn</title>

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
            width: 250px;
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

        .sidebar-label {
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
            min-height: 75px;
            background: white;
            padding: 12px 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        .topbar h2 {
            font-size: 20px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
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

        .admin-profile {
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

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            font-size: 25px;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #888;
            font-size: 14px;
        }

        .message {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .message.success {
            background: #e5f8ed;
            color: #21864b;
        }

        .message.error {
            background: #ffe8e8;
            color: #c33;
        }

        .table-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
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

        .success-status {
            background: #e5f8ed;
            color: #21864b;
        }

        .failed,
        .expired {
            background: #ffe8e8;
            color: #d33;
        }

        .verify-button {
            background: #6738d3;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 9px 12px;
            cursor: pointer;
            font-size: 12px;
        }

        .verify-button:hover {
            background: #5428b8;
        }

        .empty {
            text-align: center;
            color: #999;
            padding: 30px;
        }

        @media (max-width: 850px) {
            .sidebar {
                width: 210px;
            }

            .content {
                padding: 25px 20px;
            }

            .topbar {
                padding: 12px 20px;
            }
        }

        @media (max-width: 650px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 15px;
            }

            .logo {
                font-size: 22px;
                margin-bottom: 15px;
            }

            .sidebar-label {
                display: none;
            }

            .menu {
                flex-direction: row;
                flex-wrap: wrap;
            }

            .menu a {
                padding: 9px;
                font-size: 12px;
            }

            .sidebar-bottom {
                margin-top: 12px;
                padding-top: 10px;
                display: flex;
                gap: 8px;
            }

            .sidebar-bottom a {
                padding: 9px;
                font-size: 12px;
            }

            .topbar {
                flex-wrap: wrap;
            }

            .topbar h2 {
                font-size: 18px;
            }

            .topbar-right {
                gap: 10px;
            }

            .back-button {
                padding: 9px 11px;
                font-size: 11px;
            }

            .admin-profile {
                font-size: 12px;
            }

            .content {
                padding: 20px 15px;
            }

            .page-heading h1 {
                font-size: 22px;
            }

            .table-card {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <a href="<?= site_url('admin/dashboard') ?>" class="logo">
            TicketIn.
        </a>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="menu">

            <a href="<?= site_url('admin/dashboard') ?>">
                🏠 Dashboard
            </a>

            <a href="<?= site_url('admin/events') ?>">
                🎤 Events
            </a>

            <a href="<?= site_url('admin/ticket-categories') ?>">
                🎟️ Ticket Categories
            </a>

            <a href="<?= site_url('admin/users') ?>">
                👥 Customers
            </a>

            <a href="<?= site_url('admin/bookings') ?>">
                📋 Bookings
            </a>

            <a href="<?= site_url('admin/payments') ?>" class="active">
                💳 Payments
            </a>

            <a href="<?= site_url('admin/e-tickets') ?>">
                🎫 E-Tickets
            </a>

            <a href="<?= site_url('admin/check-in') ?>">
                📷 Check-in
            </a>

            <a href="<?= site_url('admin/reports') ?>">
                📊 Reports
            </a>

        </nav>

        <div class="sidebar-bottom">
            <a href="<?= site_url('/') ?>">
                🌐 View Website
            </a>

            <a href="<?= site_url('logout') ?>">
                ↪ Logout
            </a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <header class="topbar">

            <h2>Payments</h2>

            <div class="topbar-right">

                <a href="<?= site_url('admin/dashboard') ?>" class="back-button">
                    ← Back to Dashboard
                </a>

                <div class="admin-profile">
                    <div class="avatar">A</div>

                    <span>
                        <?= esc(session()->get('user_name')) ?>
                    </span>
                </div>

            </div>

        </header>

        <main class="content">

            <div class="page-heading">
                <h1>Manajemen Pembayaran</h1>
                <p>Kelola dan verifikasi pembayaran customer TicketIn.</p>
            </div>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="message success">
                    <?= esc(session()->getFlashdata('success')) ?>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="message error">
                    <?= esc(session()->getFlashdata('error')) ?>
                </div>
            <?php endif; ?>

            <section class="table-card">

                <?php if (!empty($payments)): ?>

                    <table>

                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Customer</th>
                                <th>Metode</th>
                                <th>Jumlah</th>
                                <th>Status Payment</th>
                                <th>Status Booking</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($payments as $payment): ?>

                                <tr>

                                    <td>
                                        <?= esc($payment['booking_code']) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= esc($payment['customer_name']) ?>
                                        </strong>
                                        <br>
                                        <small>
                                            <?= esc($payment['customer_email']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= esc($payment['payment_method']) ?>
                                    </td>

                                    <td>
                                        Rp<?= number_format(
                                            (float) $payment['amount'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="status <?= esc(
                                            $payment['status'] === 'success'
                                                ? 'success-status'
                                                : $payment['status']
                                        ) ?>">
                                            <?= ucfirst(esc($payment['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= ucfirst(esc($payment['booking_status'])) ?>
                                    </td>

                                    <td>

                                        <?php if (
                                            $payment['status'] === 'pending' &&
                                            $payment['booking_status'] === 'pending'
                                        ): ?>

                                            <form
                                                action="<?= site_url('admin/payments/verify/' . $payment['id']) ?>"
                                                method="POST"
                                                onsubmit="return confirm('Verifikasi pembayaran ini?')"
                                            >

                                                <?= csrf_field() ?>

                                                <button
                                                    type="submit"
                                                    class="verify-button"
                                                >
                                                    Verifikasi
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span style="color:#999;">-</span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                <?php else: ?>

                    <div class="empty">
                        Belum ada data pembayaran.
                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</div>

</body>
</html>
