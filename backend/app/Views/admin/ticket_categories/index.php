
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Categories - TicketIn</title>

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
            max-width: 1150px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .header p {
            color: #888;
            margin-top: 8px;
        }

        .card {
            background: white;
            padding: 23px;
            border-radius: 13px;
            overflow-x: auto;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .btn {
            display: inline-block;
            padding: 10px 15px;
            border: 0;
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

        .edit {
            background: #eee8ff;
            color: #6738d3;
        }

        .delete {
            background: #ffe8e8;
            color: #d33;
        }

        .message {
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
        }

        .success {
            background: #e5f8ed;
            color: #21864b;
        }

        .error {
            background: #ffe8e8;
            color: #c33;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 14px 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 13px;
        }

        th {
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

        .active {
            background: #e5f8ed;
            color: #21864b;
        }

        .inactive {
            background: #ffe8e8;
            color: #d33;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .actions form {
            display: inline;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #888;
        }

        @media(max-width: 600px) {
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

            .header {
                align-items: flex-start;
                flex-direction: column;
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

    <div class="header">

        <div>
            <h1>Ticket Categories</h1>
            <p>Kelola harga, kuota, dan kategori tiket setiap event.</p>
        </div>

        <a href="<?= site_url('admin/ticket-categories/create') ?>" class="btn">
            + Add Category
        </a>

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

    <div class="card">

        <?php if (!empty($categories)): ?>

            <table>

                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Quota</th>
                        <th>Reserved</th>
                        <th>Sold</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($categories as $item): ?>

                        <tr>

                            <td>
                                <?= esc($item['event_name']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= esc($item['ticket_name']) ?>
                                </strong>
                            </td>

                            <td>
                                Rp<?= number_format($item['price'], 0, ',', '.') ?>
                            </td>

                            <td>
                                <?= number_format($item['quota']) ?>
                            </td>

                            <td>
                                <?= number_format($item['reserved_qty']) ?>
                            </td>

                            <td>
                                <?= number_format($item['sold_qty']) ?>
                            </td>

                            <td>
                                <?= number_format(
                                    max(
                                        0,
                                        (int) $item['quota']
                                        - (int) $item['reserved_qty']
                                        - (int) $item['sold_qty']
                                    )
                                ) ?>
                            </td>

                            <td>
                                <span class="badge <?= esc($item['status']) ?>">
                                    <?= ucfirst(esc($item['status'])) ?>
                                </span>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        class="btn edit"
                                        href="<?= site_url('admin/ticket-categories/edit/' . $item['id']) ?>"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="<?= site_url('admin/ticket-categories/delete/' . $item['id']) ?>"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus kategori ini?')"
                                    >

                                        <?= csrf_field() ?>

                                        <button type="submit" class="btn delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">
                Belum ada kategori tiket.
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
