<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) redirect('login.php');
if (!isset($_SESSION['temp_booking'])) redirect('index.php');

$temp = $_SESSION['temp_booking'];
$concert_id = $temp['concert_id'];
$tier_id = $temp['tier_id'];
$quantity = $temp['quantity'];
$unit_price = $temp['unit_price'];
$promo_code = $temp['promo_code'];
$attendees = $temp['attendees'];

// Re-check availability
$stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ? FOR UPDATE");
$stmt->execute([$concert_id]);
$concert = $stmt->fetch();
$stmt = $pdo->prepare("SELECT * FROM ticket_tiers WHERE id = ? FOR UPDATE");
$stmt->execute([$tier_id]);
$tier = $stmt->fetch();

$remaining_tier = $tier['total_quantity'] - $tier['sold_quantity'];
if ($quantity > $remaining_tier || $quantity > $concert['available_seats']) {
    unset($_SESSION['temp_booking']);
    redirect("concert-detail.php?id=$concert_id&error=soldout");
}

$discounted_price = calculateDiscountedPrice($unit_price, $promo_code, $pdo);
$subtotal = $unit_price * $quantity;
$discount_total = ($unit_price - $discounted_price) * $quantity;
$total = $discounted_price * $quantity;
$booking_ref = generateBookingRef();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
    $pdo->beginTransaction();
    try {
        // Insert booking
        $stmt = $pdo->prepare("INSERT INTO bookings (booking_ref, user_id, concert_id, tier_id, quantity, unit_price, promo_code, discount_amount, total_amount, payment_method, booking_status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pay_at_venue', 'confirmed')");
        $stmt->execute([$booking_ref, $_SESSION['user_id'], $concert_id, $tier_id, $quantity, $unit_price, $promo_code, $discount_total, $total]);
        $booking_id = $pdo->lastInsertId();

        // Update sold quantity
        $stmt = $pdo->prepare("UPDATE ticket_tiers SET sold_quantity = sold_quantity + ? WHERE id = ?");
        $stmt->execute([$quantity, $tier_id]);

        // Update available seats
        $stmt = $pdo->prepare("UPDATE concerts SET available_seats = available_seats - ? WHERE id = ? AND available_seats >= ?");
        $stmt->execute([$quantity, $concert_id, $quantity]);

        // Insert tickets
        $tickets = [];
        foreach ($attendees as $attendee) {
            $ticket_code = generateTicketCode();
            $qr_url = generateQRCodeUrl($ticket_code, $concert['title'], $attendee['name']);
            $stmt = $pdo->prepare("INSERT INTO tickets (booking_id, ticket_code, qr_code_path, attendee_name, attendee_email) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$booking_id, $ticket_code, $qr_url, $attendee['name'], $attendee['email']]);
            $tickets[] = [
                'ticket_code' => $ticket_code,
                'attendee_name' => $attendee['name'],
                'qr_path' => $qr_url
            ];
        }

        if ($promo_code) updatePromoUsage($promo_code, $pdo);

        $pdo->commit();
        unset($_SESSION['temp_booking']);

        // Send email (simulate for now)
        sendConfirmationEmail($_SESSION['user_email'] ?? $attendees[0]['email'], $_SESSION['user_name'], $booking_ref, $tickets, $concert['title'], $total);

        $_SESSION['success_booking'] = "Booking confirmed! Your reference is $booking_ref";
        redirect("my-bookings.php");
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Booking failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Confirm Booking - <?= htmlspecialchars($concert['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .payment-container { max-width: 800px; margin: 40px auto; }
        .order-summary { background: rgba(0,0,0,0.3); border-radius: 20px; padding: 25px; margin-bottom: 30px; }
        .attendee-list { margin: 20px 0; }
        .attendee-item { padding: 10px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .total-box { font-size: 1.5rem; font-weight: bold; color: #6c63ff; margin-top: 20px; padding-top: 15px; border-top: 2px solid rgba(255,255,255,0.2); }
    </style>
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
        <div class="container payment-container">
            <div class="glass-card" style="padding: 30px;">
                <h2>Confirm Your Booking</h2>
                <?php if (isset($error)): ?>
                    <div class="alert error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <div class="order-summary">
                    <h3><i class="fas fa-ticket-alt"></i> Order Summary</h3>
                    <p><strong>Concert:</strong> <?= htmlspecialchars($concert['title']) ?></p>
                    <p><strong>Venue:</strong> <?= htmlspecialchars($concert['venue']) ?></p>
                    <p><strong>Date & Time:</strong> <?= date('d M Y', strtotime($concert['concert_date'])) ?> at <?= date('h:i A', strtotime($concert['start_time'])) ?></p>
                    <p><strong>Ticket Type:</strong> <?= htmlspecialchars($tier['tier_name']) ?></p>
                    <p><strong>Quantity:</strong> <?= $quantity ?></p>
                    <p><strong>Unit Price:</strong> GHS <?= number_format($unit_price, 2) ?></p>
                    <?php if ($promo_code): ?>
                        <p><strong>Promo Code:</strong> <?= htmlspecialchars($promo_code) ?> (<?= $discount_total > 0 ? '- GHS '.number_format($discount_total, 2) : '0' ?>)</p>
                    <?php endif; ?>
                    <div class="total-box">Total Amount: GHS <?= number_format($total, 2) ?></div>
                </div>

                <div class="attendee-list">
                    <h3><i class="fas fa-users"></i> Attendee Details</h3>
                    <?php foreach ($attendees as $idx => $att): ?>
                        <div class="attendee-item">
                            <strong><?= $idx+1 ?>.</strong> <?= htmlspecialchars($att['name']) ?> &nbsp; (<?= htmlspecialchars($att['email']) ?>)
                        </div>
                    <?php endforeach; ?>
                </div>

                <form method="POST">
                    <div style="display: flex; gap: 15px; margin-top: 20px;">
                        <button type="submit" name="confirm_booking" class="btn btn-primary">✅ Confirm & Pay at Venue</button>
                        <a href="booking-attendees.php" class="btn btn-secondary">← Edit Attendees</a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <footer class="glass-footer">
        <div class="container"><p>&copy; 2025 ConcertHub. All rights reserved.</p></div>
    </footer>
</body>
</html>