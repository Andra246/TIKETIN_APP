
<?php
$events = $events ?? [];
$categories = $categories ?? [];
$search = $search ?? '';
$selectedCategory = $selectedCategory ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Explore Events - TicketIn</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #F8F7FC;
            color: #25204B;
        }

        /* =========================
           NAVBAR
        ========================= */

        .navbar {
            width: 100%;
            min-height: 72px;
            background: #17152B;
            padding: 20px 8%;
            display: flex;
            align-items: center;
        }

        .logo {
            color: #FF4D8D;
            font-size: 25px;
            font-weight: bold;
            text-decoration: none;
        }

        /* =========================
           MAIN CONTAINER
        ========================= */

        .container {
            max-width: 1050px;
            margin: auto;
            padding: 0 35px;
        }

        /* =========================
           TITLE SECTION
        ========================= */

        .title-section {
            padding-top: 35px;
            padding-bottom: 28px;
        }

        .back-link {
            display: inline-block;
            color: #6738D3;
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 22px;
            transition: .2s;
        }

        .back-link:hover {
            color: #5428B8;
        }

        .title-section h1 {
            font-size: 32px;
            color: #25204B;
            margin-bottom: 13px;
        }

        .title-section p {
            color: #888;
            font-size: 15px;
            line-height: 1.7;
        }

        /* =========================
           SEARCH
        ========================= */

        .search-container {
            display: flex;
            align-items: center;
            background: white;
            border: 1px solid #EAE7F2;
            border-radius: 13px;
            height: 65px;
            padding: 0 22px;
            gap: 15px;
            margin-bottom: 40px;
        }

        .search-icon {
            color: #888;
            font-size: 27px;
        }

        .search-input {
            flex: 1;
            border: none;
            outline: none;
            background: transparent;
            color: #25204B;
            font-size: 15px;
            min-width: 0;
        }

        .search-input::placeholder {
            color: #999;
        }

        .clear-search {
            color: #888;
            text-decoration: none;
            font-size: 18px;
        }

        /* =========================
           CATEGORY FILTER
        ========================= */

        .category-filter {
            margin-top: -20px;
            margin-bottom: 30px;
        }

        .category-filter select {
            width: 100%;
            height: 43px;
            padding: 0 13px;
            border: 1px solid #EAE7F2;
            border-radius: 9px;
            background: white;
            color: #25204B;
            font-size: 13px;
            outline: none;
        }

        .category-filter select:focus {
            border-color: #6535D9;
        }

        /* =========================
           EVENT HEADING
        ========================= */

        .event-section {
            padding-bottom: 55px;
        }

        .event-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .event-heading h2 {
            font-size: 24px;
            color: #25204B;
        }

        .event-count {
            color: #888;
            font-size: 15px;
        }

        /* =========================
           EVENT LIST
        ========================= */

        .event-list {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .event-card {
            background: white;
            border-radius: 19px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,.09);
            transition: .2s;
        }

        .event-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 7px 18px rgba(0,0,0,.12);
        }

        /* =========================
           POSTER
        ========================= */

        .poster-wrapper {
            width: 100%;
            height: 320px;
            background: #EAE5F8;
            overflow: hidden;
        }

        .poster {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .poster-placeholder {
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            color: #6738D3;
            gap: 10px;
        }

        .poster-placeholder span {
            font-size: 55px;
        }

        .poster-placeholder p {
            font-size: 13px;
        }

        /* =========================
           EVENT INFORMATION
        ========================= */

        .event-content {
            padding: 25px 28px 28px;
        }

        .artist-name {
            color: #6535D9;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .event-name {
            font-size: 25px;
            color: #25204B;
            line-height: 1.4;
            margin-bottom: 23px;
        }

        .event-info {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            margin-bottom: 15px;
            color: #888;
            font-size: 16px;
            line-height: 1.6;
        }

        .info-icon {
            width: 27px;
            flex-shrink: 0;
            text-align: center;
        }

        /* =========================
           PRICE AND BOOKING
        ========================= */

        .price-section {
            border-top: 1px solid #EAE7F2;
            margin-top: 27px;
            padding-top: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .price-label {
            color: #888;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .price-value {
            color: #6535D9;
            font-size: 24px;
            font-weight: bold;
        }

        .book-button {
            display: inline-block;
            background: #6535D9;
            color: white;
            text-decoration: none;
            padding: 17px 22px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: bold;
            white-space: nowrap;
            transition: .2s;
        }

        .book-button:hover {
            background: #5428B8;
        }

        /* =========================
           EMPTY STATE
        ========================= */

        .empty-container {
            background: white;
            border-radius: 15px;
            padding: 55px 20px;
            text-align: center;
        }

        .empty-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .empty-container h3 {
            font-size: 19px;
            margin-bottom: 10px;
        }

        .empty-container p {
            color: #888;
            font-size: 13px;
            line-height: 1.7;
        }

        .reset-button {
            display: inline-block;
            margin-top: 18px;
            background: #6535D9;
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: bold;
        }

        .reset-button:hover {
            background: #5428B8;
        }

        /* =========================
           FOOTER
        ========================= */

        .footer {
            background: #17152B;
            margin-top: 30px;
            padding: 35px 20px;
            text-align: center;
        }

        .footer-logo {
            color: #FF4D8D;
            font-size: 26px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .footer-text {
            color: #D0CBE0;
            font-size: 12px;
        }

        .copyright {
            color: #BBB5D0;
            font-size: 11px;
            margin-top: 20px;
        }

        /* =========================
           TABLET
        ========================= */

        @media (max-width: 768px) {

            .navbar {
                padding: 20px 5%;
            }

            .container {
                padding: 0 25px;
            }

            .title-section h1 {
                font-size: 29px;
            }

            .poster-wrapper {
                height: 270px;
            }

            .event-content {
                padding: 22px;
            }

            .event-name {
                font-size: 22px;
            }

            .event-info {
                font-size: 14px;
            }

            .price-value {
                font-size: 21px;
            }

            .book-button {
                padding: 14px 17px;
                font-size: 13px;
            }
        }

        /* =========================
           MOBILE
        ========================= */

        @media (max-width: 480px) {

            .navbar {
                min-height: 65px;
                padding: 18px 20px;
            }

            .logo {
                font-size: 23px;
            }

            .container {
                padding: 0 18px;
            }

            .title-section {
                padding-top: 25px;
                padding-bottom: 23px;
            }

            .back-link {
                font-size: 13px;
                margin-bottom: 20px;
            }

            .title-section h1 {
                font-size: 26px;
                margin-bottom: 13px;
            }

            .title-section p {
                font-size: 13px;
            }

            .search-container {
                height: 57px;
                border-radius: 13px;
                padding: 0 16px;
                gap: 11px;
                margin-bottom: 35px;
            }

            .search-icon {
                font-size: 23px;
            }

            .search-input {
                font-size: 13px;
            }

            .event-heading {
                margin-bottom: 22px;
            }

            .event-heading h2 {
                font-size: 20px;
            }

            .event-count {
                font-size: 13px;
            }

            .event-card {
                border-radius: 18px;
            }

            .poster-wrapper {
                height: 210px;
            }

            .event-content {
                padding: 19px;
            }

            .artist-name {
                font-size: 13px;
                margin-bottom: 10px;
            }

            .event-name {
                font-size: 20px;
                margin-bottom: 19px;
            }

            .event-info {
                font-size: 14px;
                gap: 10px;
                margin-bottom: 13px;
            }

            .info-icon {
                width: 23px;
            }

            .price-section {
                margin-top: 22px;
                padding-top: 18px;
                gap: 8px;
            }

            .price-label {
                font-size: 12px;
            }

            .price-value {
                font-size: 19px;
            }

            .book-button {
                padding: 13px 12px;
                font-size: 11px;
                border-radius: 10px;
            }

            .footer {
                margin-top: 25px;
                padding: 30px 15px;
            }
        }

        @media (max-width: 360px) {

            .container {
                padding: 0 13px;
            }

            .event-content {
                padding: 15px;
            }

            .price-value {
                font-size: 17px;
            }

            .book-button {
                padding: 12px 9px;
                font-size: 10px;
            }
        }

    </style>
</head>

<body>

<!-- =========================
     NAVBAR
========================= -->

<header class="navbar">

    <a href="<?= site_url('/') ?>" class="logo">
        TicketIn.
    </a>

</header>


<main class="container">

    <!-- =========================
         TITLE
    ========================= -->

    <section class="title-section">

        <a
            href="<?= site_url('customer/dashboard') ?>"
            class="back-link"
        >
            ← Back to Dashboard
        </a>

        <h1>Explore Events</h1>

        <p>
            Temukan konser favoritmu dan pilih event yang ingin kamu kunjungi.
        </p>

    </section>


    <!-- =========================
         SEARCH
    ========================= -->

    <form
        action="<?= site_url('events') ?>"
        method="GET"
        class="search-container"
    >

        <span class="search-icon">⌕</span>

        <input
            type="text"
            name="search"
            class="search-input"
            placeholder="Cari event, artis, atau venue..."
            value="<?= esc($search) ?>"
        >

        <?php if (!empty($search)): ?>

            <a href="<?= site_url('events') ?>" class="clear-search">
                ✕
            </a>

        <?php endif; ?>

        <?php if (!empty($selectedCategory)): ?>

            <input
                type="hidden"
                name="category"
                value="<?= esc($selectedCategory) ?>"
            >

        <?php endif; ?>

    </form>


    <!-- =========================
         CATEGORY FILTER
    ========================= -->

    <?php if (!empty($categories)): ?>

        <form
            action="<?= site_url('events') ?>"
            method="GET"
            class="category-filter"
        >

            <?php if (!empty($search)): ?>

                <input
                    type="hidden"
                    name="search"
                    value="<?= esc($search) ?>"
                >

            <?php endif; ?>

            <select
                name="category"
                onchange="this.form.submit()"
            >

                <option value="">
                    Semua Kategori
                </option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= esc($category['id']) ?>"
                        <?= (string) $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>
                    >
                        <?= esc($category['category_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </form>

    <?php endif; ?>


    <!-- =========================
         EVENT LIST
    ========================= -->

    <section class="event-section">

        <div class="event-heading">

            <h2>
                <?= !empty($search) ? 'Hasil Pencarian' : 'All Events' ?>
            </h2>

            <span class="event-count">
                <?= count($events) ?> Event
            </span>

        </div>


        <?php if (!empty($events)): ?>

            <div class="event-list">

                <?php foreach ($events as $event): ?>

                    <article class="event-card">

                        <!-- POSTER -->

                        <div class="poster-wrapper">

                            <?php if (!empty($event['poster'])): ?>

                                <img
                                    src="<?= base_url('assets/image/' . rawurlencode($event['poster'])) ?>"
                                    class="poster"
                                    alt="<?= esc($event['event_name']) ?>"
                                >

                            <?php else: ?>

                                <div class="poster-placeholder">

                                    <span>🎤</span>

                                    <p>Poster tidak tersedia</p>

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- EVENT INFORMATION -->

                        <div class="event-content">

                            <p class="artist-name">
                                <?= esc($event['artist_name'] ?? 'Artist') ?>
                            </p>

                            <h3 class="event-name">
                                <?= esc($event['event_name']) ?>
                            </h3>


                            <!-- DATE -->

                            <div class="event-info">

                                <span class="info-icon">📅</span>

                                <span>
                                    <?= !empty($event['event_date'])
                                        ? date('l, d F Y', strtotime($event['event_date']))
                                        : '-' ?>
                                </span>

                            </div>


                            <!-- TIME -->

                            <?php if (!empty($event['start_time'])): ?>

                                <div class="event-info">

                                    <span class="info-icon">🕒</span>

                                    <span>

                                        <?= date('H:i', strtotime($event['start_time'])) ?>

                                        <?php if (!empty($event['end_time'])): ?>

                                            - <?= date('H:i', strtotime($event['end_time'])) ?>

                                        <?php endif; ?>

                                    </span>

                                </div>

                            <?php endif; ?>


                            <!-- VENUE -->

                            <div class="event-info">

                                <span class="info-icon">📍</span>

                                <span>
                                    <?= esc($event['venue'] ?? '-') ?>
                                </span>

                            </div>


                            <!-- PRICE AND BOOKING -->

                            <div class="price-section">

                                <div>

                                    <p class="price-label">
                                        Mulai dari
                                    </p>

                                    <p class="price-value">

                                        <?php if (
                                            isset($event['starting_price']) &&
                                            $event['starting_price'] !== null
                                        ): ?>

                                            Rp<?= number_format(
                                                (float) $event['starting_price'],
                                                0,
                                                ',',
                                                '.'
                                            ) ?>

                                        <?php else: ?>

                                            Harga belum tersedia

                                        <?php endif; ?>

                                    </p>

                                </div>

                                <a
                                    href="<?= site_url('events/' . $event['slug']) ?>"
                                    class="book-button"
                                >
                                    Book Ticket →
                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>


        <?php else: ?>

            <!-- EMPTY STATE -->

            <div class="empty-container">

                <div class="empty-icon">
                    🎫
                </div>

                <h3>Event Tidak Ditemukan</h3>

                <p>

                    <?php if (!empty($search) || !empty($selectedCategory)): ?>

                        Tidak ada event yang sesuai dengan pencarianmu.

                    <?php else: ?>

                        Saat ini belum ada event yang tersedia.

                    <?php endif; ?>

                </p>

                <?php if (!empty($search) || !empty($selectedCategory)): ?>

                    <a
                        href="<?= site_url('events') ?>"
                        class="reset-button"
                    >
                        Hapus Pencarian
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

</main>


<!-- =========================
     FOOTER
========================= -->

<footer class="footer">

    <div class="footer-logo">
        TicketIn.
    </div>

    <p class="footer-text">
        Your concert journey starts here.
    </p>

    <p class="copyright">
        © 2026 TicketIn. All Rights Reserved.
    </p>

</footer>

</body>
</html>
