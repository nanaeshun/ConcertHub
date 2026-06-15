<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
if (!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT b.*, c.title as concert_title, c.concert_date, c.start_time, t.tier_name 
    FROM bookings b 
    JOIN concerts c ON b.concert_id = c.id 
    JOIN ticket_tiers t ON b.tier_id = t.id 
    WHERE b.user_id = ? AND b.booking_status != 'cancelled'
    ORDER BY b.booked_at DESC");
$stmt->execute([$user_id]);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Bookings - ConcertHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="glass-header">... same ...</header>
    <main>
        <div class="container my-bookings">
            <h1>My Tickets</h1>
            <?php if (isset($_SESSION['success_booking'])): ?>
                <div class="alert success"><?= $_SESSION['success_booking']; unset($_SESSION['success_booking']); ?></div>
            <?php endif; ?>
            <?php if (count($bookings) > 0): ?>
                <?php foreach ($bookings as $booking): ?>
                    <div class="booking-card glass-card">
                        <div class="booking-header">
                            <h3><?= sanitize($booking['concert_title']) ?></h3>
                            <span class="status confirmed"><?= $booking['booking_status'] ?></span>
                        </div>
                        <div class="booking-details">
                            <p><i class="fas fa-calendar"></i> <?= date('d M Y', strtotime($booking['concert_date'])) ?> at <?= date('h:i A', strtotime($booking['start_time'])) ?></p>
                            <p><i class="fas fa-ticket-alt"></i> <?= sanitize($booking['tier_name']) ?> x <?= $booking['quantity'] ?></p>
                            <p><i class="fas fa-money-bill"></i> GHS <?= number_format($booking['total_amount'], 2) ?></p>
                            <p><i class="fas fa-hashtag"></i> Ref: <?= $booking['booking_ref'] ?></p>
                        </div>
                        <?php if ($booking['booking_status'] === 'confirmed'): ?>
                            <a href="download-qr.php?booking_id=<?= $booking['id'] ?>" class="btn btn-secondary">View / Download Tickets</a>
                            <?php if (strtotime($booking['concert_date']) > time() + 86400*2): ?>
                                <a href="cancel-booking.php?id=<?= $booking['id'] ?>" class="btn btn-danger" onclick="return confirm('Cancel this booking? Tickets will be released.')">Cancel Booking</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No bookings found. <a href="index.php">Book a concert now!</a></p>
            <?php endif; ?>
        </div>
    </main>
    <footer>...</footer>
</body>
</html>