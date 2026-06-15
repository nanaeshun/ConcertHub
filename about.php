<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
initLanguage();
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About ConcertHub | <?= __('home') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .about-container { max-width: 900px; margin: 40px auto; }
        .about-content p { margin-bottom: 20px; line-height: 1.6; }
        .feature-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; margin: 30px 0; }
        .feature-card { background: rgba(255,255,255,0.05); border-radius: 24px; padding: 20px; text-align: center; }
        .feature-card i { font-size: 40px; color: #6c63ff; margin-bottom: 15px; }
        .feature-card h3 { color: #fff; margin-bottom: 10px; }
        .feature-card p { font-size: 14px; opacity: 0.8; }
        .founder-note { background: rgba(108,99,255,0.15); border-radius: 24px; padding: 20px; margin-top: 30px; text-align: center; }
    </style>
</head>
<body>
    <header class="glass-header">
        <div class="container">
            <div class="logo"><i class="fas fa-music"></i> ConcertHub</div>
            <nav>
                <a href="index.php"><?= __('home') ?></a>
                <a href="about.php">About</a>
                <a href="portfolio.php">Portfolio / Hire Me</a>
                <?php if (isLoggedIn()): ?>
                    <a href="my-bookings.php"><?= __('my_tickets') ?></a>
                    <a href="logout.php"><?= __('logout') ?> (<?= sanitize($_SESSION['user_name']) ?>)</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin/dashboard.php" class="admin-link"><i class="fas fa-crown"></i> <?= __('admin') ?></a>
                    <?php endif; ?>
                    <a href="organizer/register.php" class="organizer-link"><i class="fas fa-calendar-plus"></i> <?= __('become_organizer') ?></a>
                <?php else: ?>
                    <a href="login.php"><?= __('login') ?></a>
                    <a href="register.php"><?= __('register') ?></a>
                    <a href="organizer/register.php" class="organizer-link"><i class="fas fa-calendar-plus"></i> <?= __('become_organizer') ?></a>
                    <a href="admin/login.php" class="admin-link"><i class="fas fa-user-shield"></i> <?= __('admin') ?></a>
                <?php endif; ?>
                <a href="feedback.php"><i class="fas fa-comment-dots"></i> Feedback</a>
                <form method="POST" style="display: inline-block; margin-left: 15px;">
                    <select name="lang" onchange="this.form.submit()" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 6px 12px; border-radius: 20px;">
                        <option value="en" <?= ($_SESSION['lang'] ?? 'en') == 'en' ? 'selected' : '' ?>>English</option>
                        <option value="fr" <?= ($_SESSION['lang'] ?? 'en') == 'fr' ? 'selected' : '' ?>>Français</option>
                    </select>
                </form>
            </nav>
        </div>
    </header>

    <main>
        <div class="container about-container">
            <div class="glass-card" style="padding: 35px;">
                <h1><i class="fas fa-info-circle"></i> About ConcertHub</h1>
                <div class="about-content">
                    <p><strong>ConcertHub</strong> is Ghana’s fastest growing online ticketing platform designed to connect music lovers with the best live events. Whether you're looking for an intimate acoustic night, a major stadium concert, or a private house party, ConcertHub makes ticket booking simple, secure, and instant.</p>
                    
                    <p>Our mission is to empower event organisers – from big promoters to local artists – by giving them professional tools to sell tickets, manage attendees, and receive payouts automatically. For fans, we offer a seamless experience: browse events, choose your seat tier, pay with mobile money or card, and receive a digital QR ticket that’s scanned at the entrance.</p>
                    
                    <h2 style="margin-top: 30px;">Why Choose ConcertHub?</h2>
                    <div class="feature-grid">
                        <div class="feature-card">
                            <i class="fas fa-bolt"></i>
                            <h3>Instant Ticket Delivery</h3>
                            <p>Get your QR code immediately after payment – no printing required.</p>
                        </div>
                        <div class="feature-card">
                            <i class="fas fa-hand-holding-usd"></i>
                            <h3>Fair Split Payments</h3>
                            <p>Organisers receive 90% of ticket sales automatically; we keep only 10% to run the platform.</p>
                        </div>
                        <div class="feature-card">
                            <i class="fas fa-chart-line"></i>
                            <h3>Real‑Time Analytics</h3>
                            <p>Track sales, check‑in statistics, and audience demographics.</p>
                        </div>
                        <div class="feature-card">
                            <i class="fas fa-shield-alt"></i>
                            <h3>Secure & Reliable</h3>
                            <p>Paystack integration, fraud detection, and encrypted data.</p>
                        </div>
                    </div>
                    
                    <div class="founder-note">
                        <i class="fas fa-laptop-code" style="font-size: 32px; color: #6c63ff;"></i>
                        <h3>Built by <strong>ASANTE-ESHUN NIMAKO NANA</strong></h3>
                        <p>ConcertHub was created by a passionate Software Engineer, Full‑Stack Developer & System Engineer. Every feature – from the booking engine to the split payments – is crafted with love for music and technology.</p>
                    </div>
                    
                    <hr style="margin: 30px 0; opacity: 0.2;">
                    
                    <div style="text-align: center;">
                        <a href="index.php" class="btn btn-primary">Browse Concerts</a>
                        <a href="organizer/register.php" class="btn btn-secondary" style="margin-left: 15px;">Become an Organiser</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="glass-footer">
        <div class="container">
            <p>&copy; 2025 ConcertHub. <?= __('all_rights_reserved') ?></p>
            <button id="rate-us-btn" class="btn-rate" style="background: #6c63ff; color: white; border: none; padding: 8px 20px; border-radius: 40px; margin-top: 15px; cursor: pointer;">⭐ Rate ConcertHub</button>
        </div>
    </footer>
    <script src="js/cookie-consent.js"></script>
    <script src="js/rating-modal.js"></script>
    <script>
        document.getElementById('rate-us-btn')?.addEventListener('click', function() {
            localStorage.removeItem('concerthub_rated');
            createRatingModal();
        });
    </script>
</body>
</html>