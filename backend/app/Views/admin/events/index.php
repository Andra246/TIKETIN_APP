
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - TicketIn</title>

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

        .btn {
            display: inline-block;
            padding: 11px 17px;
            border: none;
            border-radius: 8px;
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

        .btn-edit {
            background: #eee8ff;
            color: #6738d3;
        }

        .btn-delete {
            background: #ffe8e8;
            color: #d33;
        }

        .card {
            background: white;
            border-radius: 13px;
            padding: 23px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
            overflow-x: auto;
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
            color: #888;
            background: #fafafa;
        }

        .poster {
            width: 65px;
            height: 75px;
            object-fit: cover;
            border-radius: 7px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .draft {
            background: #fff3d9;
            color: #b77900;
        }

        .published {
            background: #e5f8ed;
            color: #21864b;
        }

        .cancelled {
            background: #ffe8e8;
            color: #d33;
        }

        .completed {
            background: #eee8ff;
            color: #6738d3;
        }

        .actions {
            display: flex;
            gap: 7px;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #999;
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

            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            .container {
                margin: 25px auto;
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
            <h1>Manage Events</h1>
            <p>Kelola seluruh konser dan acara TicketIn.</p>
        </div>

        <a href="<?= site_url('admin/events/create') ?>" class="btn">
            + Add New Event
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

        <?php if (!empty($events)): ?>

            <table>

                <thead>
                    <tr>
                        <th>Poster</th>
                        <th>Event Name</th>
                        <th>Artist</th>
                        <th>Category</th>
                        <th>Event Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($events as $event): ?>

                        <tr>

                            <td>
                                <?php if (!empty($event['poster'])): ?>

                                    <img
                                        src="<?= base_url('assets/image/' . esc($event['poster'])) ?>"
                                        class="poster"
                                        alt="Poster"
                                    >

                                <?php else: ?>

                                    No Poster

                                <?php endif; ?>
                            </td>

                            <td>
                                <strong>
                                    <?= esc($event['event_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= esc($event['artist_name']) ?>
                            </td>

                            <td>
                                <?= esc($event['category_name']) ?>
                            </td>

                            <td>
                                <?= !empty($event['event_date'])
                                    ? date('d M Y', strtotime($event['event_date']))
                                    : '-' ?>
                            </td>

                            <td>
                                <span class="status <?= esc($event['status']) ?>">
                                    <?= ucfirst(esc($event['status'])) ?>
                                </span>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        href="<?= site_url('admin/events/edit/' . $event['id']) ?>"
                                        class="btn btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="<?= site_url('admin/events/delete/' . $event['id']) ?>"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus event ini?')"
                                    >

                                        <?= csrf_field() ?>

                                        <button
                                            type="submit"
                                            class="btn btn-delete"
                                        >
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
                Belum ada event yang terdaftar.
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
