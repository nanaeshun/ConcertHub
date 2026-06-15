<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) redirect('login.php');

$concert_id = isset($_GET['concert_id']) ? (int)$_GET['concert_id'] : 0;
$tier_id = isset($_GET['tier_id']) ? (int)$_GET['tier_id'] : 0;
if (!$concert_id || !$tier_id) redirect('index.php');

$stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ? AND concert_date >= CURDATE()");
$stmt->execute([$concert_id]);
$concert = $stmt->fetch();
if (!$concert) redirect('index.php');

$stmt = $pdo->prepare("SELECT * FROM ticket_tiers WHERE id = ? AND concert_id = ?");
$stmt->execute([$tier_id, $concert_id]);
$tier = $stmt->fetch();
if (!$tier) redirect('index.php');

$maxPerOrder = 10;
$remaining = $tier['total_quantity'] - $tier['sold_quantity'];
$maxQuantity = min($maxPerOrder, $remaining, $concert['available_seats']);

if ($maxQuantity <= 0) redirect('concert-detail.php?id=' . $concert_id . '&error=soldout');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantity = (int)$_POST['quantity'];
    $promo = trim($_POST['promo_code']);
    if ($quantity < 1 || $quantity > $maxQuantity) {
        $error = "Invalid quantity. Please select 1-$maxQuantity tickets.";
    } else {
        $_SESSION['temp_booking'] = [
            'concert_id' => $concert_id,
            'tier_id' => $tier_id,
            'quantity' => $quantity,
            'unit_price' => $tier['price'],
            'promo_code' => $promo,
            'attendees' => []
        ];
        redirect('booking-attendees.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booking - <?= htmlspecialchars($concert['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="glass-header">
        <div class="container">
            <div class="logo"><i class="fas fa-music"></i> ConcertHub</div>
            <nav>
                <a href="index.php">Home</a>
                <?php if (isLoggedIn()): ?>
                    <a href="my-bookings.php">My Tickets</a>
                    <a href="logout.php">Logout (<?= sanitize($_SESSION['user_name']) ?>)</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin/dashboard.php" class="admin-link"><i class="fas fa-crown"></i> Admin</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                    <a href="admin/login.php" class="admin-link"><i class="fas fa-user-shield"></i> Admin</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main>
        <div class="container booking-container">
            <div class="booking-summary glass-card" style="max-width: 600px; margin: 40px auto; padding: 30px;">
                <h2><i class="fas fa-ticket-alt"></i> Select Quantity</h2>
                <p><strong>Concert:</strong> <?= htmlspecialchars($concert['title']) ?></p>
                <p><strong>Ticket Type:</strong> <?= htmlspecialchars($tier['tier_name']) ?></p>
                <p><strong>Unit Price:</strong> GHS <?= number_format($tier['price'], 2) ?></p>
                <hr style="margin: 15px 0; opacity: 0.2;">
                <?php if ($error): ?>
                    <div class="alert error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label><i class="fas fa-sort-numeric-up"></i> Number of Tickets (max <?= $maxQuantity ?>)</label>
                        <input type="number" name="quantity" min="1" max="<?= $maxQuantity ?>" value="1" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Promo Code (optional)</label>
                        <input type="text" name="promo_code" placeholder="e.g., WELCOME10">
                    </div>
                    <div style="display: flex; gap: 15px; margin-top: 25px;">
                        <button type="submit" class="btn btn-primary">Proceed to Attendee Details →</button>
                        <a href="concert-detail.php?id=<?= $concert_id ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <footer class="glass-footer">
        <div class="container">
            <p>&copy; 2025 ConcertHub. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>