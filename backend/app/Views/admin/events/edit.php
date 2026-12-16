
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - TicketIn</title>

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

        .card h1 {
            margin-bottom: 8px;
        }

        .subtitle {
            color: #888;
            margin-bottom: 25px;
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

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: Arial, sans-serif;
            font-size: 14px;
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #6738d3;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            margin: 12px 0 8px;
        }

        .section-description {
            color: #888;
            font-size: 12px;
            margin-bottom: 15px;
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
        }

        .poster {
            width: 150px;
            height: 180px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 12px;
            display: block;
        }

        .poster-preview {
            display: none;
            width: 150px;
            height: 180px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 12px;
            border: 1px solid #eee;
        }

        .error-box {
            background: #ffe8e8;
            color: #c33;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success-box {
            background: #e8f8ee;
            color: #21864b;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error-box ul {
            padding-left: 20px;
        }

        .file-info {
            display: block;
            color: #888;
            font-size: 12px;
            margin-top: 8px;
        }

        @media(max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <a href="<?= site_url('admin/dashboard') ?>" class="logo">
        TicketIn.
    </a>
</nav>

<main class="container">

    <div class="card">

        <h1>Edit Event</h1>

        <p class="subtitle">
            Perbarui informasi event TicketIn.
        </p>

        <?php if (session()->getFlashdata('error')): ?>

            <div class="error-box">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>

        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>

            <div class="success-box">
                <?= esc(session()->getFlashdata('success')) ?>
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
            action="<?= site_url('admin/events/update/' . $event['id']) ?>"
            method="POST"
            enctype="multipart/form-data"
        >

            <?= csrf_field() ?>

            <!-- EVENT NAME -->
            <div class="form-group">

                <label>Event Name *</label>

                <input
                    type="text"
                    name="event_name"
                    value="<?= esc(old('event_name', $event['event_name'])) ?>"
                    required
                >

            </div>

            <!-- EVENT INFORMATION -->
            <div class="form-grid">

                <div class="form-group">

                    <label>Event Category *</label>

                    <select name="category_id" required>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= esc($category['id']) ?>"
                                <?= old('category_id', $event['category_id']) == $category['id'] ? 'selected' : '' ?>
                            >
                                <?= esc($category['category_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="form-group">

                    <label>Artist Name *</label>

                    <input
                        type="text"
                        name="artist_name"
                        value="<?= esc(old('artist_name', $event['artist_name'])) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Event Date *</label>

                    <input
                        type="date"
                        name="event_date"
                        value="<?= esc(old('event_date', $event['event_date'])) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Start Time *</label>

                    <input
                        type="time"
                        name="start_time"
                        value="<?= esc(old('start_time', $event['start_time'])) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>End Time</label>

                    <input
                        type="time"
                        name="end_time"
                        value="<?= esc(old('end_time', $event['end_time'])) ?>"
                    >

                </div>

            </div>

            <!-- TICKET SALES PERIOD -->
            <div class="form-group">

                <h3 class="section-title">
                    Ticket Sales Period
                </h3>

                <p class="section-description">
                    Atur tanggal dan waktu mulai serta berakhirnya penjualan tiket.
                </p>

                <div class="form-grid">

                    <div class="form-group">

                        <label>Ticket Sale Start *</label>

                        <input
                            type="datetime-local"
                            name="ticket_sale_start"
                            value="<?= esc(old(
                                'ticket_sale_start',
                                !empty($event['ticket_sale_start'])
                                    ? date('Y-m-d\TH:i', strtotime($event['ticket_sale_start']))
                                    : ''
                            )) ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Ticket Sale End *</label>

                        <input
                            type="datetime-local"
                            name="ticket_sale_end"
                            value="<?= esc(old(
                                'ticket_sale_end',
                                !empty($event['ticket_sale_end'])
                                    ? date('Y-m-d\TH:i', strtotime($event['ticket_sale_end']))
                                    : ''
                            )) ?>"
                            required
                        >

                    </div>

                </div>

            </div>

            <!-- VENUE -->
            <div class="form-group">

                <label>Venue *</label>

                <input
                    type="text"
                    name="venue"
                    value="<?= esc(old('venue', $event['venue'])) ?>"
                    required
                >

            </div>

            <!-- ADDRESS -->
            <div class="form-group">

                <label>Address</label>

                <textarea name="address"><?= esc(old('address', $event['address'])) ?></textarea>

            </div>

            <!-- DESCRIPTION -->
            <div class="form-group">

                <label>Description</label>

                <textarea name="description"><?= esc(old('description', $event['description'])) ?></textarea>

            </div>

            <!-- POSTER EVENT -->
            <div class="form-group">

                <label>Current Poster</label>

                <?php if (!empty($event['poster'])): ?>

                    <img
                        src="<?= base_url('assets/image/' . rawurlencode($event['poster'])) ?>"
                        class="poster"
                        alt="Current Poster"
                    >

                <?php else: ?>

                    <p style="color:#888;margin-bottom:10px;">
                        Belum ada poster.
                    </p>

                <?php endif; ?>

                <label>Upload New Poster (Optional)</label>

                <input
                    type="file"
                    name="poster"
                    id="poster"
                    accept=".jpg,.jpeg,.jfif,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <small class="file-info">
                    Format JPG, JPEG, JFIF, PNG, dan WEBP.
                    Kosongkan jika tidak ingin mengganti poster.
                    Maksimal 3 MB.
                </small>

                <img
                    id="posterPreview"
                    class="poster-preview"
                    alt="New Poster Preview"
                >

            </div>

            <!-- EVENT STATUS -->
            <div class="form-group">

                <label>Event Status *</label>

                <select name="status" required>

                    <option
                        value="draft"
                        <?= old('status', $event['status']) === 'draft' ? 'selected' : '' ?>
                    >
                        Draft
                    </option>

                    <option
                        value="published"
                        <?= old('status', $event['status']) === 'published' ? 'selected' : '' ?>
                    >
                        Published
                    </option>

                    <option
                        value="cancelled"
                        <?= old('status', $event['status']) === 'cancelled' ? 'selected' : '' ?>
                    >
                        Cancelled
                    </option>

                    <option
                        value="completed"
                        <?= old('status', $event['status']) === 'completed' ? 'selected' : '' ?>
                    >
                        Completed
                    </option>

                </select>

            </div>

            <!-- BUTTONS -->
            <button type="submit" class="btn">
                Update Event
            </button>

            <a
                href="<?= site_url('admin/events') ?>"
                class="btn btn-back"
            >
                Cancel
            </a>

        </form>

    </div>

</main>

<script>
    const posterInput = document.getElementById('poster');
    const posterPreview = document.getElementById('posterPreview');

    posterInput.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) {
            posterPreview.style.display = 'none';
            posterPreview.removeAttribute('src');
            return;
        }

        const allowedExtensions = [
            'jpg',
            'jpeg',
            'jfif',
            'png',
            'webp'
        ];

        const extension = file.name
            .split('.')
            .pop()
            .toLowerCase();

        if (!allowedExtensions.includes(extension)) {
            alert('Format poster harus JPG, JPEG, JFIF, PNG, atau WEBP.');

            this.value = '';
            posterPreview.style.display = 'none';

            return;
        }

        if (file.size > 3 * 1024 * 1024) {
            alert('Ukuran poster maksimal 3 MB.');

            this.value = '';
            posterPreview.style.display = 'none';

            return;
        }

        const imageUrl = URL.createObjectURL(file);

        posterPreview.src = imageUrl;
        posterPreview.style.display = 'block';

        posterPreview.onload = function () {
            URL.revokeObjectURL(imageUrl);
        };

    });
</script>

</body>
</html>
