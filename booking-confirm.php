<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/paystack-config.php';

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
$stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
$stmt->execute([$concert_id]);
$concert = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM ticket_tiers WHERE id = ?");
$stmt->execute([$tier_id]);
$tier = $stmt->fetch();

$remaining_tier = $tier['total_quantity'] - $tier['sold_quantity'];
if ($quantity > $remaining_tier || $quantity > $concert['available_seats']) {
    unset($_SESSION['temp_booking']);
    redirect("concert-detail.php?id=$concert_id&error=soldout");
}

$discounted_price = calculateDiscountedPrice($unit_price, $promo_code, $pdo);
$discount_total = ($unit_price - $discounted_price) * $quantity;
$total = $discounted_price * $quantity;
$amount_in_pesewas = $total * 100;

// ---- GET ORGANIZER SUBACCOUNT CODE FOR SPLIT PAYMENT ----
$subaccount_code = null;
if ($concert && isset($concert['organizer_id'])) {
    $stmt = $pdo->prepare("SELECT paystack_subaccount_code FROM organizers WHERE user_id = ?");
    $stmt->execute([$concert['organizer_id']]);
    $subaccount_code = $stmt->fetchColumn();
}
// If no subaccount code (old organizer), fallback to normal payment (no split)
// but ideally you'd want to warn the organizer to update their bank info.

// If user clicks "Pay Now" button
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now'])) {
    // Build the payload for Paystack initialization
    $post_data = [
        'amount' => $amount_in_pesewas,
        'email' => $_SESSION['user_email'],
        'metadata' => json_encode([
            'concert_id' => $concert_id,
            'tier_id' => $tier_id,
            'quantity' => $quantity,
            'unit_price' => $unit_price,
            'promo_code' => $promo_code,
            'attendees' => $attendees,
            'user_id' => $_SESSION['user_id']
        ]),
        'callback_url' => PAYSTACK_CALLBACK_URL,
    ];

    // Add split payment parameters only if subaccount exists
    if ($subaccount_code) {
        $post_data['subaccount'] = $subaccount_code;
        $post_data['transaction_charge'] = PLATFORM_COMMISSION_PERCENT; // 10%
    }

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => "https://api.paystack.co/transaction/initialize",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => json_encode($post_data),
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
            "Content-Type: application/json",
        ],
    ]);
    $response = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);
    
    if ($err) {
        $error = "Payment initialization failed: " . $err;
    } else {
        $transaction = json_decode($response);
        if ($transaction->status) {
            $_SESSION['paystack_ref'] = $transaction->data->reference;
            header('Location: ' . $transaction->data->authorization_url);
            exit;
        } else {
            $error = "Paystack error: " . $transaction->message;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment - <?= htmlspecialchars($concert['title']) ?></title>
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
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main>
        <div class="container" style="max-width: 800px; margin: 40px auto;">
            <div class="glass-card" style="padding: 30px;">
                <h2>Complete Payment</h2>
                <?php if (isset($error)): ?>
                    <div class="alert error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <div style="background: rgba(0,0,0,0.3); border-radius: 20px; padding: 25px; margin-bottom: 30px;">
                    <h3>Order Summary</h3>
                    <p><strong>Concert:</strong> <?= htmlspecialchars($concert['title']) ?></p>
                    <p><strong>Ticket Type:</strong> <?= htmlspecialchars($tier['tier_name']) ?></p>
                    <p><strong>Quantity:</strong> <?= $quantity ?></p>
                    <p><strong>Total to Pay:</strong> <span style="font-size: 1.8rem; color: #6c63ff;">GHS <?= number_format($total, 2) ?></span></p>
                </div>
                <form method="POST">
                    <button type="submit" name="pay_now" class="btn btn-primary" style="width: 100%;">✅ Pay Now with Card or Mobile Money</button>
                </form>
                <div style="margin-top: 20px; text-align: center;">
                    <a href="booking-attendees.php">← Back to Edit Attendees</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>