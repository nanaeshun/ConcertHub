<?php
require_once 'includes/db.php';
require_once 'includes/paystack-config.php';
require_once 'includes/security.php';

$input = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

if (!verifyPaystackWebhook($input, $signature)) {
    logEvent('security', 'Invalid Paystack webhook signature');
    http_response_code(401);
    exit;
}

$event = json_decode($input, true);
if (!$event) {
    http_response_code(400);
    exit;
}

switch ($event['event']) {
    case 'charge.success':
        $data = $event['data'];
        $reference = $data['reference'];
        
        $stmt = $pdo->prepare("UPDATE bookings SET booking_status = 'confirmed' WHERE payment_reference = ? AND booking_status != 'confirmed'");
        $stmt->execute([$reference]);
        
        if (isset($data['split'])) {
            $split_json = json_encode($data['split']);
            $stmt = $pdo->prepare("UPDATE bookings SET split_data = ? WHERE payment_reference = ?");
            $stmt->execute([$split_json, $reference]);
        }
        break;
        
    case 'transfer.success':
        error_log("Transfer successful for subaccount: " . ($event['data']['subaccount'] ?? 'unknown'));
        break;
}

http_response_code(200);
?>