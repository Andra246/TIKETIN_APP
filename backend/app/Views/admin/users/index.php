
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - TicketIn</title>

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
            margin: 40px auto;
            padding: 0 20px;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading p {
            color: #888;
            margin-top: 8px;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .success {
            background: #e5f8ed;
            color: #21864b;
        }

        .error {
            background: #ffe8e8;
            color: #c33;
        }

        .filter {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter input {
            flex: 1;
            min-width: 200px;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 7px;
        }

        .btn {
            display: inline-block;
            padding: 10px 14px;
            border: none;
            border-radius: 7px;
            background: #6738d3;
            color: white;
            text-decoration: none;
            font-size: 12px;
            cursor: pointer;
        }

        .btn:hover {
            opacity: .85;
        }

        .btn-edit {
            background: #6738d3;
        }

        .btn-status {
            background: #25233a;
        }

        .btn-delete {
            background: #d33;
        }

        .btn-reset {
            background: #eee9fa;
            color: #6738d3;
        }

        .table-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            overflow-x: auto;
        }

        .table-card h3 {
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #faf9fd;
            color: #777;
        }

        .badge {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .badge.active {
            background: #e5f8ed;
            color: #21864b;
        }

        .badge.inactive {
            background: #ffe8e8;
            color: #d33;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .actions form {
            display: inline;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #888;
        }

        @media(max-width: 600px) {
            nav {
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
        }
    </style>
</head>

<body>

<nav>
    <a href="<?= site_url('admin/dashboard') ?>" class="logo">
        TicketIn.
    </a>

    <a href="<?= site_url('admin/dashboard') ?>" class="back-button">
        ← Back to Dashboard
    </a>
</nav>

<main class="container">

    <div class="heading">
        <h1>User Management</h1>
        <p>Kelola akun Customer yang terdaftar di TicketIn.</p>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert success">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert error">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <form
        action="<?= site_url('admin/users') ?>"
        method="get"
        class="filter"
    >

        <input
            type="text"
            name="keyword"
            placeholder="Cari nama atau email Customer..."
            value="<?= esc($keyword ?? '') ?>"
        >

        <button type="submit" class="btn">
            Search
        </button>

        <a href="<?= site_url('admin/users') ?>" class="btn btn-reset">
            Reset
        </a>

    </form>

    <div class="table-card">

        <h3>Customer List (<?= count($users) ?>)</h3>

        <?php if (!empty($users)): ?>

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Nomor Telepon</th>
                        <th>Status</th>
                        <th>Terdaftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($users as $index => $user): ?>

                        <tr>

                            <td><?= $index + 1 ?></td>

                            <td><?= esc($user['name']) ?></td>

                            <td><?= esc($user['email']) ?></td>

                            <td><?= esc($user['phone'] ?? '-') ?></td>

                            <td>
                                <span class="badge <?= esc($user['status']) ?>">
                                    <?= esc(ucfirst($user['status'])) ?>
                                </span>
                            </td>

                            <td>
                                <?= !empty($user['created_at'])
                                    ? date('d M Y', strtotime($user['created_at']))
                                    : '-' ?>
                            </td>

                            <td>
                                <div class="actions">

                                    <a
                                        href="<?= site_url('admin/users/edit/' . $user['id']) ?>"
                                        class="btn btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="<?= site_url('admin/users/toggle-status/' . $user['id']) ?>"
                                        method="post"
                                        onsubmit="return confirm('Yakin ingin mengubah status akun ini?')"
                                    >
                                        <?= csrf_field() ?>

                                        <button type="submit" class="btn btn-status">
                                            <?= $user['status'] === 'active'
                                                ? 'Deactivate'
                                                : 'Activate' ?>
                                        </button>
                                    </form>

                                    <form
                                        action="<?= site_url('admin/users/delete/' . $user['id']) ?>"
                                        method="post"
                                        onsubmit="return confirm('Yakin ingin menghapus akun Customer ini?')"
                                    >
                                        <?= csrf_field() ?>

                                        <button type="submit" class="btn btn-delete">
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
                <h3>Customer Tidak Ditemukan</h3>
                <p style="margin-top:8px;">
                    Belum ada akun Customer yang sesuai dengan pencarian.
                </p>
            </div>

        <?php endif; ?>

    </div>

</main>

</body>
</html>
