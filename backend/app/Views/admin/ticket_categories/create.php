
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Ticket Category - TicketIn</title>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Arial, sans-serif;
            background: #f7f7fb;
            color: #25233a;
        }

        .navbar {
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
            max-width: 850px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        h1 { margin-bottom: 8px; }

        .subtitle {
            color: #888;
            margin-bottom: 25px;
        }

        .form-group { margin-bottom: 18px; }

        label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            background: white;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #6738d3;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .help {
            color: #888;
            font-size: 12px;
            margin-top: 6px;
        }

        .btn {
            display: inline-block;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            background: #6738d3;
            color: white;
            cursor: pointer;
            text-decoration: none;
            font-weight: bold;
        }

        .btn-back {
            background: #eee8ff;
            color: #6738d3;
            margin-left: 7px;
        }

        .error-box {
            background: #ffe8e8;
            color: #c33;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error-box ul { padding-left: 20px; }

        @media(max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .card { padding: 20px; }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <a href="<?= base_url('admin/dashboard') ?>" class="logo">
        TicketIn.
    </a>
</nav>

<main class="container">

    <div class="card">

        <h1>Add Ticket Category</h1>
        <p class="subtitle">
            Tambahkan kategori tiket untuk event yang tersedia.
        </p>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="error-box">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('errors')): ?>
            <div class="error-box">
                <ul>
                    <?php foreach (session()->getFlashdata('errors') as $error): ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form
            action="<?= base_url('admin/ticket-categories/store') ?>"
            method="POST"
        >

            <?= csrf_field() ?>

            <div class="form-group">
                <label>Event *</label>

                <select name="event_id" required>
                    <option value="">Pilih Event</option>

                    <?php foreach ($events as $event): ?>
                        <option
                            value="<?= $event['id'] ?>"
                            <?= old('event_id') == $event['id'] ? 'selected' : '' ?>
                        >
                            <?= esc($event['event_name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Ticket Category *</label>

                <input
                    type="text"
                    name="ticket_name"
                    value="<?= esc(old('ticket_name')) ?>"
                    placeholder="Contoh: VIP, CAT 1, CAT 2, CAT 3"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-grid">

                <div class="form-group">
                    <label>Ticket Price (Rp) *</label>

                    <input
                        type="number"
                        name="price"
                        value="<?= esc(old('price')) ?>"
                        min="0"
                        step="0.01"
                        placeholder="2500000"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Total Quota *</label>

                    <input
                        type="number"
                        name="quota"
                        value="<?= esc(old('quota')) ?>"
                        min="1"
                        placeholder="500"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Maximum per Order *</label>

                    <input
                        type="number"
                        name="max_per_order"
                        value="<?= esc(old('max_per_order', 4)) ?>"
                        min="1"
                        placeholder="4"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Category Status *</label>

                    <select name="status" required>
                        <option value="active" <?= old('status', 'active') === 'active' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="inactive" <?= old('status') === 'inactive' ? 'selected' : '' ?>>
                            Inactive
                        </option>
                    </select>
                </div>

            </div>

            <div class="form-group">
                <label>Sale Start</label>

                <input
                    type="datetime-local"
                    name="sale_start"
                    value="<?= esc(old('sale_start')) ?>"
                >

                <p class="help">Waktu mulai penjualan tiket.</p>
            </div>

            <div class="form-group">
                <label>Sale End</label>

                <input
                    type="datetime-local"
                    name="sale_end"
                    value="<?= esc(old('sale_end')) ?>"
                >

                <p class="help">Waktu berakhirnya penjualan tiket.</p>
            </div>

            <button type="submit" class="btn">
                Save Category
            </button>

            <a href="<?= base_url('admin/ticket-categories') ?>" class="btn btn-back">
                Cancel
            </a>

        </form>

    </div>

</main>

</body>
</html>
