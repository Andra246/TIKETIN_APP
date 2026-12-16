
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer - TicketIn</title>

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
        }

        .logo {
            color: #ff4d8d;
            font-size: 25px;
            font-weight: bold;
            text-decoration: none;
        }

        .container {
            max-width: 650px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .back {
            display: inline-block;
            color: #6738d3;
            text-decoration: none;
            margin-bottom: 20px;
        }

        .card {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .card h2 {
            margin-bottom: 8px;
        }

        .card > p {
            color: #888;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 14px;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            background: #6738d3;
            color: white;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-secondary {
            background: #eee9fa;
            color: #6738d3;
            margin-left: 8px;
        }

        .alert {
            background: #ffe8e8;
            color: #c33;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
            font-size: 13px;
        }
    </style>
</head>

<body>

<nav>
    <a href="<?= site_url('admin/dashboard') ?>" class="logo">
        TicketIn.
    </a>
</nav>

<main class="container">

    <a href="<?= site_url('admin/users') ?>" class="back">
        ← Back to User Management
    </a>

    <div class="card">

        <h2>Edit Customer</h2>

        <p>Perbarui informasi akun Customer.</p>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <form
            action="<?= site_url('admin/users/update/' . $user['id']) ?>"
            method="post"
        >

            <?= csrf_field() ?>

            <div class="form-group">
                <label>Nama Customer</label>

                <input
                    type="text"
                    name="name"
                    value="<?= esc(old('name', $user['name'])) ?>"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    value="<?= esc(old('email', $user['email'])) ?>"
                    maxlength="150"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nomor Telepon</label>

                <input
                    type="text"
                    name="phone"
                    value="<?= esc(old('phone', $user['phone'] ?? '')) ?>"
                    maxlength="20"
                >
            </div>

            <button type="submit" class="btn">
                Save Changes
            </button>

            <a
                href="<?= site_url('admin/users') ?>"
                class="btn btn-secondary"
            >
                Cancel
            </a>

        </form>

    </div>

</main>

</body>
</html>
