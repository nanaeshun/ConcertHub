<?php
session_start();
require_once '../includes/security.php';
setSecurityHeaders();
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/db.php';
require_once '../includes/paystack-config.php';

$concert_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$concert_id) die("Invalid concert ID.");

$stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
$stmt->execute([$concert_id]);
$concert = $stmt->fetch();
if (!$concert) die("Concert not found.");
if ($concert['is_cancelled'] == 1) die("Event already cancelled.");

$stmt = $pdo->prepare("SELECT * FROM bookings WHERE concert_id = ? AND booking_status = 'confirmed'");
$stmt->execute([$concert_id]);
$bookings = $stmt->fetchAll();

$refund_success = true;
$errors = [];

$pdo->beginTransaction();
try {
    foreach ($bookings as $booking) {
        $ref = $booking['payment_reference'];
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "https://api.paystack.co/transaction/refund",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'transaction' => $ref,
                'amount' => $booking['total_amount'] * 100,
                'currency' => 'GHS'
            ]),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
                "Content-Type: application/json"
            ],
        ]);
        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $result = json_decode($response, true);
        
        if ($http_code != 200 || !($result['status'] ?? false)) {
            $refund_success = false;
            $errors[] = "Refund failed for booking #{$booking['id']} (Ref: $ref) - " . ($result['message'] ?? 'Unknown error');
        } else {
            $pdo->prepare("UPDATE bookings SET booking_status = 'refunded', refunded_at = NOW() WHERE id = ?")->execute([$booking['id']]);
            $pdo->prepare("DELETE FROM tickets WHERE booking_id = ?")->execute([$booking['id']]);
            $pdo->prepare("UPDATE ticket_tiers SET sold_quantity = sold_quantity - ? WHERE id = ?")->execute([$booking['quantity'], $booking['tier_id']]);
            $pdo->prepare("UPDATE concerts SET available_seats = available_seats + ? WHERE id = ?")->execute([$booking['quantity'], $concert_id]);
        }
    }
    
    if ($refund_success) {
        $pdo->prepare("UPDATE concerts SET is_cancelled = 1, cancelled_at = NOW(), approval_status = 'cancelled' WHERE id = ?")->execute([$concert_id]);
        $pdo->commit();
        
        foreach ($bookings as $booking) {
            mail($booking['user_email'], "Event Cancelled – Refund Processed: " . $concert['title'],
                 "Dear {$booking['fullname']},\n\nThe event \"{$concert['title']}\" has been cancelled. Your payment of GHS {$booking['total_amount']} has been refunded.\n\nConcertHub Team",
                 "From: noreply@concerthub.com");
        }
        logEvent('security', 'Admin cancelled event', ['event_id' => $concert_id, 'admin_id' => $_SESSION['admin_id']]);
        $_SESSION['success'] = "Event cancelled and all bookings refunded.";
        header("Location: manage-concerts.php");
        exit;
    } else {
        $pdo->rollBack();
        die("Refund failed. No changes made.<br>" . implode("<br>", $errors));
    }
} catch (Exception $e) {
    $pdo->rollBack();
    die("Exception: " . $e->getMessage());
}
?>