<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
initLanguage();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) redirect('index.php');

$stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ? AND concert_date >= CURDATE()");
$stmt->execute([$id]);
$concert = $stmt->fetch();
if (!$concert) redirect('index.php');

if ($concert['is_cancelled'] == 1) {
    die("<div class='container' style='margin-top:50px;'><div class='alert alert-danger'>" . __('event_cancelled') . "</div><a href='index.php'>" . __('back_to_home') . "</a></div>");
}

$stmtTiers = $pdo->prepare("SELECT * FROM ticket_tiers WHERE concert_id = ? ORDER BY price ASC");
$stmtTiers->execute([$id]);
$allTiers = $stmtTiers->fetchAll();

$tiers = [];
foreach ($allTiers as $tier) {
    $fromOk = (is_null($tier['available_from']) || $tier['available_from'] <= date('Y-m-d'));
    $untilOk = (is_null($tier['available_until']) || $tier['available_until'] >= date('Y-m-d'));
    if ($fromOk && $untilOk) $tiers[] = $tier;
}

$waitlistMsg = '';
if (isset($_GET['waitlist'])) {
    if ($_GET['waitlist'] == 'success') $waitlistMsg = '<div class="alert alert-success">✅ ' . __('waitlist_success') . '</div>';
    if ($_GET['waitlist'] == 'already') $waitlistMsg = '<div class="alert alert-info">ℹ️ ' . __('waitlist_already') . '</div>';
}
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($concert['title']) ?> - ConcertHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="glass-header">
        <div class="container">
            <div class="logo"><i class="fas fa-music"></i> ConcertHub</div>
            <nav>
                <a href="index.php"><?= __('home') ?></a>
                <?php if (isLoggedIn()): ?>
                    <a href="my-bookings.php"><?= __('my_tickets') ?></a>
                    <a href="logout.php"><?= __('logout') ?> (<?= sanitize($_SESSION['user_name']) ?>)</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin/dashboard.php" class="admin-link"><i class="fas fa-crown"></i> <?= __('admin') ?></a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php"><?= __('login') ?></a>
                    <a href="register.php"><?= __('register') ?></a>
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
        <div class="container concert-detail">
            <?= $waitlistMsg ?>
            <div class="detail-grid">
                <div class="detail-image">
                    <img src="<?= !empty($concert['banner_url']) ? $concert['banner_url'] : 'https://via.placeholder.com/800x400?text=Concert' ?>" alt="<?= htmlspecialchars($concert['title']) ?>">
                </div>
                <div class="detail-info glass-card">
                    <h1><?= htmlspecialchars($concert['title']) ?></h1>
                    <div class="info-meta">
                        <p><i class="fas fa-calendar-alt"></i> <?= __('date') ?>: <?= date('l, d F Y', strtotime($concert['concert_date'])) ?></p>
                        <p><i class="fas fa-clock"></i> <?= __('time') ?>: <?= date('h:i A', strtotime($concert['start_time'])) ?> – <?= date('h:i A', strtotime($concert['end_time'])) ?></p>
                        <p><i class="fas fa-map-marker-alt"></i> <?= __('venue') ?>: <?= htmlspecialchars($concert['venue']) ?>, <?= htmlspecialchars($concert['venue_address']) ?></p>
                        <p><i class="fas fa-info-circle"></i> <?= __('description') ?>: <?= htmlspecialchars($concert['description']) ?></p>
                        <?php if ($concert['age_restriction'] !== 'ALL'): ?>
                            <p><i class="fas fa-id-card"></i> <?= __('age_restriction') ?>: <?= htmlspecialchars($concert['age_restriction']) ?></p>
                        <?php endif; ?>
                        <p><i class="fas fa-car"></i> <?= __('parking') ?>: <?= $concert['parking_available'] ? __('available') : __('not_available') ?></p>
                        <p><i class="fas fa-chair"></i> <?= __('seats_left') ?>: <?= $concert['available_seats'] ?> / <?= $concert['total_seats'] ?></p>
                    </div>
                </div>
            </div>

            <div class="ticket-selection glass-card">
                <h2><?= __('select_tickets') ?></h2>
                <?php if (count($tiers) > 0): ?>
                    <form action="booking.php" method="GET">
                        <input type="hidden" name="concert_id" value="<?= $concert['id'] ?>">
                        <div class="tiers-grid">
                            <?php foreach ($tiers as $tier): 
                                $remaining = $tier['total_quantity'] - $tier['sold_quantity'];
                                $sold_out = ($remaining <= 0);
                            ?>
                                <div class="tier-card">
                                    <h3><?= htmlspecialchars($tier['tier_name']) ?></h3>
                                    <p class="price">GHS <?= number_format($tier['price'], 2) ?></p>
                                    <p class="availability"><?= $remaining > 0 ? "$remaining " . __('tickets_left') : __('sold_out') ?></p>
                                    <?php if (!$sold_out): ?>
                                        <button type="submit" name="tier_id" value="<?= $tier['id'] ?>" class="btn btn-secondary"><?= __('select') ?></button>
                                    <?php else: ?>
                                        <?php if (isLoggedIn()): ?>
                                            <form method="POST" action="join-waitlist.php" style="margin-top:10px;">
                                                <input type="hidden" name="concert_id" value="<?= $concert['id'] ?>">
                                                <input type="hidden" name="tier_id" value="<?= $tier['id'] ?>">
                                                <button type="submit" class="btn btn-outline"><?= __('join_waitlist') ?></button>
                                            </form>
                                        <?php else: ?>
                                            <a href="login.php" class="btn btn-outline"><?= __('login_to_join_waitlist') ?></a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </form>
                <?php else: ?>
                    <p style="color: #ff4757;"><?= __('no_ticket_tiers') ?></p>
                <?php endif; ?>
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