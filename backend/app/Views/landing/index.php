
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TicketIn - Event Ticketing</title>

    <link rel="stylesheet" href="<?= base_url('assets/css/landing.css') ?>">
</head>

<body>

    <!-- ================= NAVBAR ================= -->
    <nav class="navbar">

        <div class="logo">TicketIn.</div>

        <div class="nav-links">
            <a href="#home">Home</a>
            <a href="#about">About</a>
            <a href="#concerts">Concerts</a>
        </div>


        <div class="nav-actions">

            <?php if (session()->get('isLoggedIn')): ?>

                <?php if ((int) session()->get('role_id') === 1): ?>

                    <a href="<?= base_url('admin/dashboard') ?>" class="login">
                        Dashboard
                    </a>

                <?php elseif ((int) session()->get('role_id') === 2): ?>

                    <a href="<?= base_url('customer/dashboard') ?>" class="login">
                        Dashboard
                    </a>

                <?php endif; ?>

                <span>Hi, <?= esc(session()->get('user_name')) ?>!</span>

                <a href="<?= base_url('logout') ?>" class="register">
                    Logout
                </a>

            <?php else: ?>

                <a href="<?= base_url('login') ?>" class="login">
                    Login
                </a>

                <a href="<?= base_url('register') ?>" class="register">
                    Register
                </a>

            <?php endif; ?>

        </div>


    </nav>


    <!-- ================= HERO SECTION ================= -->
    <section class="hero" id="home">

        <div class="hero-content">

            <span class="hero-tag">
                ✨ YOUR EVENT, YOUR EXPERIENCE
            </span>

            <h1>
                Discover Events.
                <span>Get Your Tickets.</span>
            </h1>

            <p>
                Temukan berbagai konser musik, festival, dan event
                menarik lainnya. Jelajahi acara favoritmu dan pesan
                tiket dengan mudah melalui TicketIn.
            </p>

            <div class="hero-buttons">

                <a href="#concerts" class="btn-primary">
                    🎟 Explore Events
                </a>

                <a href="#about" class="btn-secondary">
                    Learn More
                </a>

            </div>

            <div class="hero-stats">

                <div>
                    <strong>100+</strong>
                    <span>Events</span>
                </div>

                <div>
                    <strong>50+</strong>
                    <span>Artists</span>
                </div>

                <div>
                    <strong>Easy</strong>
                    <span>Booking</span>
                </div>

            </div>

        </div>


        <!-- Hero Image -->
        <div class="hero-visual">

            <div class="hero-image-main">

                <img
                    src="<?= base_url('assets/image/konser.jfif') ?>"
                    alt="Featured Concert"
                >

            </div>

            <div class="floating-card card-top">
                🎵 Live Music Experience
            </div>

            <div class="floating-card card-bottom">
                🎟 Your Ticket, Your Experience!
            </div>

        </div>

    </section>


    <!-- ================= SEARCH EVENT ================= -->
    <section class="search-event">

        <div class="search-box">

            <span class="search-icon">🔍</span>

            <input
                type="text"
                placeholder="Cari konser, artis, atau event favoritmu..."
            >

            <button type="button">Search</button>

        </div>

    </section>


    <!-- ================= EVENT CATEGORIES ================= -->
    <section class="categories">

        <h2>Explore Categories</h2>

        <p>Temukan event sesuai minatmu</p>

        <div class="category-list">

            <a href="#concerts" class="category-item">
                🎵 <span>Music</span>
            </a>

            <a href="#concerts" class="category-item">
                🎤 <span>Concert</span>
            </a>

            <a href="#concerts" class="category-item">
                🎉 <span>Festival</span>
            </a>

            <a href="#concerts" class="category-item">
                ⚽ <span>Sports</span>
            </a>

            <a href="#concerts" class="category-item">
                🎭 <span>Arts</span>
            </a>

        </div>

    </section>


    <!-- ================= ABOUT SECTION ================= -->
    <section class="about" id="about">

        <div class="about-content">

            <span class="about-label">ABOUT US</span>

            <h2>Discover Music, Create Memories with TicketIn</h2>

            <p>
                TicketIn merupakan platform pemesanan tiket acara yang
                dirancang untuk memberikan pengalaman yang mudah dan
                praktis bagi para pecinta musik dalam menemukan berbagai
                konser dan acara favorit mereka.
            </p>

            <p>
                Melalui TicketIn, pengguna dapat menjelajahi berbagai
                pilihan konser, melihat informasi acara, mengetahui
                harga tiket, serta melakukan pemesanan tiket melalui
                satu platform.
            </p>

            <p>
                Kami hadir untuk menghubungkan para penggemar dengan
                pengalaman musik yang mereka sukai. Dengan proses
                pemesanan yang sederhana dan informasi acara yang
                mudah diakses, TicketIn membantu pengguna merencanakan
                momen spesial mereka bersama musisi dan acara favorit.
            </p>

            <p>
                Temukan konser favoritmu, pesan tiketmu, dan nikmati
                pengalaman musik yang tidak terlupakan bersama TicketIn!
            </p>

        </div>

    </section>


    <!-- ================= POPULAR CONCERTS ================= -->
    <section class="concerts" id="concerts">

        <div class="concert-header">

            <div>
                <span class="section-tag">DON'T MISS OUT</span>

                <h2>Popular Concerts 🔥</h2>

                <p>
                    Find and enjoy your favorite concerts!
                </p>
            </div>

            <a href="#concerts" class="view-all">
                View All Events →
            </a>

        </div>


        <div class="concert-container">

            <?php if (!empty($events)): ?>

                <?php foreach ($events as $event): ?>

                    <div class="concert-card">

                        <div class="concert-image">

                            <img
                                src="<?= base_url('assets/image/' . esc($event['poster'])) ?>"
                                alt="<?= esc($event['event_name']) ?>"
                            >

                            <span class="event-badge">
                                🔥 Popular
                            </span>

                        </div>

                        <div class="concert-info">

                            <span class="event-category">
                                <?= esc($event['artist_name']) ?>
                            </span>

                            <h3><?= esc($event['event_name']) ?></h3>

                            <p>
                                📅 <?= date('d F Y', strtotime($event['event_date'])) ?>
                            </p>

                            <p>
                                📍 <?= esc($event['venue']) ?>
                            </p>

                            <div class="event-price">

                                <div>
                                    <small>Starting from</small>

                                    <strong>
                                        <?php if ($event['starting_price'] !== null): ?>
                                            Rp<?= number_format($event['starting_price'], 0, ',', '.') ?>
                                        <?php else: ?>
                                            Belum tersedia
                                        <?php endif; ?>
                                    </strong>
                                </div>

                                <a href="<?= base_url('events/' . $event['slug']) ?>" class="btn-book">
                                    Book Ticket
                                </a>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Belum ada konser yang tersedia saat ini.</p>

            <?php endif; ?>

        </div>


    </section>


    <!-- ================= FOOTER ================= -->
    <footer>

        <div class="footer-content">

            <h2>TicketIn.</h2>

            <p>
                Find your favorite events and create unforgettable memories.
            </p>

            <div class="footer-links">
                <a href="#home">Home</a>
                <a href="#about">About</a>
                <a href="#concerts">Concerts</a>
            </div>

            <div class="footer-bottom">
                &copy; 2026 TicketIn. All Rights Reserved.
            </div>

        </div>

    </footer>

</body>
</html>
