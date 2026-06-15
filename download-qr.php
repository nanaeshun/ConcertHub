<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
if (!isLoggedIn()) redirect('login.php');

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) redirect('my-bookings.php');

$stmt = $pdo->prepare("SELECT * FROM tickets WHERE booking_id = ?");
$stmt->execute([$booking_id]);
$tickets = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Your Tickets - ConcertHub</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #0a0a2a; padding: 20px; }
        .ticket-container { max-width: 800px; margin: auto; }
        .ticket { background: white; margin-bottom: 20px; padding: 20px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .qr { text-align: center; margin: 10px 0; }
        .btn { display: inline-block; background: #6c63ff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="ticket-container">
        <h1 style="color:white;">Your Tickets</h1>
        <?php foreach ($tickets as $ticket): ?>
            <div class="ticket">
                <h2><?= sanitize($booking['concert_title']) ?></h2>
                <p>Attendee: <?= sanitize($ticket['attendee_name']) ?></p>
                <p>Ticket Code: <?= $ticket['ticket_code'] ?></p>
                <div class="qr">
                    <img src="<?= $ticket['qr_code_path'] ?>" alt="QR Code">
                </div>
                <p>Show this QR code at entrance.</p>
            </div>
        <?php endforeach; ?>
        <a href="my-bookings.php" class="btn">Back to My Bookings</a>
    </div>
</body>
</html>