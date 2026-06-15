<?php
require_once 'includes/security.php';
checkRateLimit($_SERVER['REMOTE_ADDR'], 20, 60);
require_once 'includes/db.php';
require_once 'includes/paystack-config.php';
require_once 'includes/phpqrcode.php';

function generateTicketCode($booking_id, $ticket_number) {
    return 'TKT-' . strtoupper(substr(md5($booking_id . $ticket_number . time()), 0, 10));
}

function saveQRCode($ticket_code) {
    $qr_dir = 'uploads/qrcodes/';
    if (!file_exists($qr_dir)) mkdir($qr_dir, 0777, true);
    $file_name = $ticket_code . '.png';
    $file_path = $qr_dir . $file_name;
    
    $base_url = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    $verify_url = $base_url . dirname($_SERVER['SCRIPT_NAME']) . '/verify-ticket.php?code=' . urlencode($ticket_code);
    
    QRcode::png($verify_url, $file_path, QR_ECLEVEL_L, 10);
    return 'uploads/qrcodes/' . $file_name;
}

$reference = isset($_GET['reference']) ? $_GET['reference'] : '';
if (empty($reference)) die("No transaction reference.");

// Verify Paystack
$curl = curl_init();
curl_setopt_array($curl, array(
    CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . rawurlencode($reference),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => array("Authorization: Bearer " . PAYSTACK_SECRET_KEY),
));
$response = curl_exec($curl);
curl_close($curl);
$result = json_decode($response, true);

if (!$result['status'] || $result['data']['status'] != 'success') die("Payment failed.");

$amount = $result['data']['amount'] / 100;
$email = $result['data']['customer']['email'];
$metadata = $result['data']['metadata'];
$concert_id = $metadata['concert_id'] ?? 0;
$tier_id = $metadata['tier_id'] ?? 0;
$quantity = $metadata['quantity'] ?? 1;
$fullname = $metadata['fullname'] ?? '';
$phone = $metadata['phone'] ?? '';
$unit_price = $metadata['unit_price'] ?? 0;
$user_id = $metadata['user_id'] ?? 0;

// Fake payment detection: check amount matches metadata
if (isset($metadata['total_amount']) && $amount != $metadata['total_amount']) {
    logEvent('payment', 'Fake payment attempt - amount mismatch', ['reference' => $reference]);
    die("Invalid payment amount.");
}

$stmt = $pdo->prepare("SELECT * FROM ticket_tiers WHERE id = ?");
$stmt->execute([$tier_id]);
$tier = $stmt->fetch();
if (!$tier) die("Invalid tier.");

$stmt = $pdo->prepare("SELECT organizer_id FROM concerts WHERE id = ?");
$stmt->execute([$concert_id]);
$concert = $stmt->fetch();
$organizer_id = $concert ? $concert['organizer_id'] : null;

$platform_fee = $amount * 0.10;
$organizer_earnings = $amount - $platform_fee;

$booking_ref = 'BK' . strtoupper(substr(md5(uniqid() . random_int(1000, 9999)), 0, 16));

$split_data = null;
if (isset($result['data']['split']) && !empty($result['data']['split'])) {
    $split_data = json_encode($result['data']['split']);
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("INSERT INTO bookings (booking_ref, concert_id, tier_id, user_id, user_email, fullname, phone, quantity, unit_price, total_amount, platform_fee_amount, organizer_earnings, booking_status, payment_reference, booking_date, split_data) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, NOW(), ?)");
    $stmt->execute([$booking_ref, $concert_id, $tier_id, $user_id, $email, $fullname, $phone, $quantity, $unit_price, $amount, $platform_fee, $organizer_earnings, $reference, $split_data]);
    $booking_id = $pdo->lastInsertId();

    for ($i = 1; $i <= $quantity; $i++) {
        $ticket_code = generateTicketCode($booking_id, $i);
        $qr_path = saveQRCode($ticket_code);
        $stmt = $pdo->prepare("INSERT INTO tickets (booking_id, ticket_code, qr_code_path, attendee_name, attendee_email, is_used) VALUES (?, ?, ?, ?, ?, 0)");
        $stmt->execute([$booking_id, $ticket_code, $qr_path, $fullname, $email]);
    }

    $stmt = $pdo->prepare("UPDATE ticket_tiers SET sold_quantity = sold_quantity + ? WHERE id = ?");
    $stmt->execute([$quantity, $tier_id]);

    $stmt = $pdo->prepare("UPDATE concerts SET available_seats = available_seats - ? WHERE id = ?");
    $stmt->execute([$quantity, $concert_id]);

    $pdo->commit();
    
    logEvent('payment', 'Payment successful', ['booking_id' => $booking_id, 'reference' => $reference]);
    
    header("Location: booking-success.php?booking_id=" . $booking_id);
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    logEvent('error', 'Payment processing error', ['error' => $e->getMessage(), 'reference' => $reference]);
    die("Error: " . $e->getMessage());
}
?>