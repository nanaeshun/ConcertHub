<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
initLanguage();

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$sql = "SELECT c.*, 
        (SELECT MIN(price) FROM ticket_tiers WHERE concert_id = c.id) as min_price,
        (SELECT MAX(price) FROM ticket_tiers WHERE concert_id = c.id) as max_price
        FROM concerts c 
        WHERE c.concert_date >= CURDATE() 
        AND (c.is_cancelled = 0 OR c.is_cancelled IS NULL)
        AND c.approval_status = 'approved'";

if (!empty($search)) {
    $sql .= " AND (c.title LIKE :search OR c.genre LIKE :search OR c.venue LIKE :search)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['search' => "%$search%"]);
} else {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
}
$concerts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ConcertHub | <?= __('home') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="glass-header">
        <div class="container">
            <div class="logo"><i class="fas fa-music"></i> ConcertHub</div>
            <nav>
                <a href="index.php" class="active"><?= __('home') ?></a>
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
                <!-- Feedback Link -->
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
        <section class="hero">
            <div class="hero-content">
                <h1><?= __('experience_live_music') ?></h1>
                <p><?= __('book_tickets_ghana') ?></p>
                <div class="search-container">
                    <form method="GET" action="index.php" class="search-form">
                        <div class="search-wrapper">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" name="search" placeholder="<?= __('search_placeholder') ?>" value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn-search"><?= __('search') ?></button>
                            <?php if (!empty($search)): ?>
                                <a href="index.php" class="btn-clear"><i class="fas fa-times"></i> <?= __('clear') ?></a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                <a href="#concerts" class="btn btn-large"><?= __('view_concerts') ?></a>
            </div>
        </section>

        <section id="concerts" class="concerts-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title"><?= empty($search) ? __('upcoming_concerts') : __('search_results') ?></h2>
                    <?php if (!empty($search)): ?>
                        <p class="search-info"><?= __('showing_results_for') ?>: <strong>"<?= htmlspecialchars($search) ?>"</strong> (<?= count($concerts) ?> <?= __('found') ?>)</p>
                    <?php endif; ?>
                </div>
                <div class="concerts-grid">
                    <?php if (count($concerts) > 0): ?>
                        <?php foreach ($concerts as $concert): ?>
                            <div class="concert-card glass-card">
                                <div class="card-image">
                                    <img src="<?= !empty($concert['banner_url']) ? $concert['banner_url'] : 'https://via.placeholder.com/400x250?text=Concert' ?>" alt="<?= sanitize($concert['title']) ?>">
                                    <?php if ($concert['age_restriction'] !== 'ALL'): ?>
                                        <span class="age-badge"><?= sanitize($concert['age_restriction']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <h3><?= sanitize($concert['title']) ?></h3>
                                    <div class="concert-meta">
                                        <span><i class="fas fa-calendar-alt"></i> <?= date('d M Y', strtotime($concert['concert_date'])) ?></span>
                                        <span><i class="fas fa-clock"></i> <?= date('h:i A', strtotime($concert['start_time'])) ?></span>
                                        <span><i class="fas fa-map-marker-alt"></i> <?= sanitize($concert['venue']) ?></span>
                                    </div>
                                    <div class="price-range">GHS <?= number_format($concert['min_price'], 2) ?> - GHS <?= number_format($concert['max_price'], 2) ?></div>
                                    <div class="seats-left">
                                        <?php $availability = ($concert['available_seats'] / $concert['total_seats']) * 100; ?>
                                        <?php if ($availability > 30): ?>
                                            <span class="available high"><i class="fas fa-check-circle"></i> <?= $concert['available_seats'] ?> <?= __('tickets_left') ?></span>
                                        <?php elseif ($availability > 5): ?>
                                            <span class="available medium"><i class="fas fa-exclamation-triangle"></i> <?= __('only') ?> <?= $concert['available_seats'] ?> <?= __('left') ?>!</span>
                                        <?php else: ?>
                                            <span class="available low"><i class="fas fa-hourglass-end"></i> <?= __('almost_sold_out') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <a href="concert-detail.php?id=<?= $concert['id'] ?>" class="btn btn-primary"><?= __('book_now') ?></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-results glass-card">
                            <i class="fas fa-search fa-3x"></i>
                            <h3><?= __('no_concerts_found') ?></h3>
                            <p><?= __('try_different_keyword') ?> <a href="index.php"><?= __('view_all_concerts') ?></a>.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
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