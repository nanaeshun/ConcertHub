<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
if (!isLoggedIn()) redirect('login.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ? AND booking_status = 'confirmed'");
$stmt->execute([$id, $_SESSION['user_id']]);
$booking = $stmt->fetch();
if (!$booking) redirect('my-bookings.php');

// Check if cancellation allowed (at least 48h before event)
$stmt = $pdo->prepare("SELECT concert_date FROM concerts WHERE id = ?");
$stmt->execute([$booking['concert_id']]);
$concert = $stmt->fetch();
if (strtotime($concert['concert_date']) < time() + 86400*2) {
    $_SESSION['error'] = "Cancellation not allowed within 48 hours of event.";
    redirect('my-bookings.php');
}

$pdo->beginTransaction();
try {
    // Update booking status
    $stmt = $pdo->prepare("UPDATE bookings SET booking_status = 'cancelled', cancelled_at = NOW() WHERE id = ?");
    $stmt->execute([$id]);
    // Increase available seats in concert
    $stmt = $pdo->prepare("UPDATE concerts SET available_seats = available_seats + ? WHERE id = ?");
    $stmt->execute([$booking['quantity'], $booking['concert_id']]);
    // Decrease sold quantity in tier
    $stmt = $pdo->prepare("UPDATE ticket_tiers SET sold_quantity = sold_quantity - ? WHERE id = ?");
    $stmt->execute([$booking['quantity'], $booking['tier_id']]);
    $pdo->commit();
    $_SESSION['success'] = "Booking cancelled successfully.";
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['error'] = "Cancellation failed.";
}
redirect('my-bookings.php');
?>