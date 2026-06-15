<?php
session_start();
require_once '../includes/db.php';

// ========== LOAD PAYSTACK KEYS FROM ENVIRONMENT ==========
define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY'));
define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY'));
// ==============================================

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'organizer') {
    header('Location: ../login.php');
    exit;
}

$organizer_id = $_SESSION['user_id'];

// Get organizer details and wallet
$stmt = $pdo->prepare("SELECT o.*, ow.available_balance, ow.pending_balance, ow.total_earned 
                       FROM organizers o 
                       LEFT JOIN organizer_wallet ow ON o.user_id = ow.organizer_id 
                       WHERE o.user_id = ?");
$stmt->execute([$organizer_id]);
$organizer = $stmt->fetch();

if (!$organizer) {
    die("Organizer profile not found. Please contact support.");
}

$message = '';
$error = '';

// Helper function to upload banner
function uploadBanner($file) {
    $target_dir = "../uploads/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        return false;
    }
    $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $target_file = $target_dir . $filename;
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return 'uploads/' . $filename;
    }
    return false;
}

// Create event with banner and tiers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_event'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $concert_date = $_POST['concert_date'];
    $start_time = $_POST['start_time'];
    $end_time = !empty($_POST['end_time']) ? $_POST['end_time'] : null;
    $venue = trim($_POST['venue']);
    $total_seats = intval($_POST['total_seats']);
    
    $banner_url = '';
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $uploaded = uploadBanner($_FILES['banner']);
        if ($uploaded) {
            $banner_url = $uploaded;
        } else {
            $error = "Banner upload failed. Use jpg, png, gif, webp only.";
        }
    }
    
    $tier_names = $_POST['tier_name'] ?? [];
    $tier_prices = $_POST['tier_price'] ?? [];
    $tier_quantities = $_POST['tier_quantity'] ?? [];
    
    if (empty($title) || empty($concert_date) || empty($start_time) || empty($venue) || $total_seats <= 0 || empty($tier_names)) {
        $error = "Please fill all required fields and at least one ticket tier.";
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("INSERT INTO concerts (title, description, concert_date, start_time, end_time, venue, total_seats, available_seats, banner_url, organizer_id, approval_status) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$title, $description, $concert_date, $start_time, $end_time, $venue, $total_seats, $total_seats, $banner_url, $organizer_id]);
            $concert_id = $pdo->lastInsertId();
            
            $total_tier_tickets = 0;
            for ($i = 0; $i < count($tier_names); $i++) {
                $tier_name = trim($tier_names[$i]);
                $price = floatval($tier_prices[$i]);
                $qty = intval($tier_quantities[$i]);
                if ($tier_name && $price > 0 && $qty > 0) {
                    $stmt = $pdo->prepare("INSERT INTO ticket_tiers (concert_id, tier_name, price, total_quantity, sold_quantity) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$concert_id, $tier_name, $price, $qty, 0]);
                    $total_tier_tickets += $qty;
                }
            }
            
            if ($total_tier_tickets != $total_seats) {
                $stmt = $pdo->prepare("UPDATE concerts SET total_seats = ?, available_seats = ? WHERE id = ?");
                $stmt->execute([$total_tier_tickets, $total_tier_tickets, $concert_id]);
            }
            
            $pdo->commit();
            $message = "Event created successfully with " . count($tier_names) . " ticket tiers. Pending admin approval.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Failed to create event: " . $e->getMessage();
        }
    }
}

// Get organizer's events
$stmt = $pdo->prepare("SELECT * FROM concerts WHERE organizer_id = ? ORDER BY id DESC");
$stmt->execute([$organizer_id]);
$events = $stmt->fetchAll();

// Request withdrawal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_withdrawal'])) {
    $amount = floatval($_POST['amount']);
    if ($amount <= 0) {
        $error = "Invalid amount.";
    } elseif ($amount > $organizer['available_balance']) {
        $error = "Insufficient balance.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO withdrawal_requests (organizer_id, amount) VALUES (?, ?)");
        $stmt->execute([$organizer_id, $amount]);
        $stmt = $pdo->prepare("UPDATE organizer_wallet SET available_balance = available_balance - ? WHERE organizer_id = ?");
        $stmt->execute([$amount, $organizer_id]);
        $stmt = $pdo->prepare("UPDATE organizer_wallet SET pending_balance = pending_balance + ? WHERE organizer_id = ?");
        $stmt->execute([$amount, $organizer_id]);
        $message = "Withdrawal request submitted for review.";
        $stmt = $pdo->prepare("SELECT available_balance, pending_balance, total_earned FROM organizer_wallet WHERE organizer_id = ?");
        $stmt->execute([$organizer_id]);
        $organizer = array_merge($organizer, $stmt->fetch());
    }
}

// ========== PAYMENT SETTINGS (Subaccount) ==========
// Save manually entered subaccount code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_subaccount'])) {
    $new_code = trim($_POST['subaccount_code']);
    if (!empty($new_code)) {
        $stmt = $pdo->prepare("UPDATE organizers SET paystack_subaccount_code = ? WHERE user_id = ?");
        $stmt->execute([$new_code, $organizer_id]);
        $message = "Subaccount code saved successfully.";
        header("Location: organizer_dashboard.php");
        exit;
    } else {
        $error = "Please enter a valid subaccount code.";
    }
}

// Auto-create subaccount using bank details
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_subaccount'])) {
    $business_name = trim($_POST['business_name']);
    $bank_code = trim($_POST['bank_code']);
    $account_number = trim($_POST['account_number']);
    
    if (empty($business_name) || empty($bank_code) || empty($account_number)) {
        $error = "All fields are required.";
    } elseif (!preg_match('/^\d{10,16}$/', $account_number)) {
        $error = "Account number must be between 10 and 16 digits.";
    } else {
        // Verify account with Paystack
        $verify_url = "https://api.paystack.co/bank/resolve?account_number=" . urlencode($account_number) . "&bank_code=" . urlencode($bank_code);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $verify_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json'
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            $error = "Could not verify account. Please try again.";
        } else {
            $result = json_decode($response, true);
            if (!$result['status']) {
                $error = "Verification failed: " . $result['message'];
            } else {
                // Create subaccount
                $subaccount_data = [
                    'business_name' => $business_name,
                    'settlement_bank' => $bank_code,
                    'account_number' => $account_number,
                    'percentage_charge' => 90,
                    'primary_contact_email' => $_SESSION['user_email'] ?? ''
                ];
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://api.paystack.co/subaccount");
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($subaccount_data));
                $sub_response = curl_exec($ch);
                $sub_http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($sub_http !== 200) {
                    $error = "Subaccount creation failed. Please try again.";
                } else {
                    $sub_result = json_decode($sub_response, true);
                    if (!$sub_result['status']) {
                        $error = "Subaccount error: " . $sub_result['message'];
                    } else {
                        $subaccount_code = $sub_result['data']['subaccount_code'];
                        // Get bank name from our hardcoded list (since we don't have banks table)
                        $bank_names = [
                            '000001' => 'GCB Bank Ltd',
                            '000002' => 'Fidelity Bank Ghana',
                            '000003' => 'Standard Chartered Bank',
                            '000004' => 'Ecobank Ghana',
                            '000005' => 'Absa Bank Ghana (formerly Barclays)',
                            '000006' => 'Access Bank Ghana',
                            '000007' => 'United Bank for Africa (UBA) Ghana',
                            '000008' => 'Zenith Bank Ghana',
                            '000009' => 'Stanbic Bank Ghana',
                            '000010' => 'Prudential Bank',
                            '000011' => 'First Atlantic Bank',
                            '000012' => 'CAL Bank',
                            '000013' => 'Republic Bank (formerly HFC)',
                            '000014' => 'Omnibank',
                            '000015' => 'Bank of Africa Ghana',
                            '000016' => 'First National Bank Ghana',
                            '000017' => 'Sovereign Bank',
                            '000018' => 'Universal Merchant Bank (UMB)',
                            '000019' => 'National Investment Bank (NIB)',
                            '000020' => 'Agriculture Development Bank (ADB)'
                        ];
                        $bank_name = $bank_names[$bank_code] ?? 'Unknown';
                        $stmt = $pdo->prepare("UPDATE organizers SET paystack_subaccount_code = ?, business_name = ?, bank_name = ?, bank_account_number = ? WHERE user_id = ?");
                        $stmt->execute([$subaccount_code, $business_name, $bank_name, $account_number, $organizer_id]);
                        $message = "Subaccount created successfully! Your code: " . $subaccount_code;
                        header("Location: organizer_dashboard.php");
                        exit;
                    }
                }
            }
        }
    }
}

// Update bank details and re-create subaccount
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_bank_and_subaccount'])) {
    $business_name = trim($_POST['business_name']);
    $bank_code = trim($_POST['bank_code']);
    $account_number = trim($_POST['account_number']);
    
    if (empty($business_name) || empty($bank_code) || empty($account_number)) {
        $error = "All fields are required.";
    } elseif (!preg_match('/^\d{10,16}$/', $account_number)) {
        $error = "Account number must be between 10 and 16 digits.";
    } else {
        $verify_url = "https://api.paystack.co/bank/resolve?account_number=" . urlencode($account_number) . "&bank_code=" . urlencode($bank_code);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $verify_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json'
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            $error = "Could not verify account. Please try again.";
        } else {
            $result = json_decode($response, true);
            if (!$result['status']) {
                $error = "Verification failed: " . $result['message'];
            } else {
                $subaccount_data = [
                    'business_name' => $business_name,
                    'settlement_bank' => $bank_code,
                    'account_number' => $account_number,
                    'percentage_charge' => 90,
                    'primary_contact_email' => $_SESSION['user_email'] ?? ''
                ];
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, "https://api.paystack.co/subaccount");
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($subaccount_data));
                $sub_response = curl_exec($ch);
                $sub_http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($sub_http !== 200) {
                    $error = "Subaccount creation failed. Please try again.";
                } else {
                    $sub_result = json_decode($sub_response, true);
                    if (!$sub_result['status']) {
                        $error = "Subaccount error: " . $sub_result['message'];
                    } else {
                        $subaccount_code = $sub_result['data']['subaccount_code'];
                        $bank_names = [
                            '000001' => 'GCB Bank Ltd',
                            '000002' => 'Fidelity Bank Ghana',
                            '000003' => 'Standard Chartered Bank',
                            '000004' => 'Ecobank Ghana',
                            '000005' => 'Absa Bank Ghana (formerly Barclays)',
                            '000006' => 'Access Bank Ghana',
                            '000007' => 'United Bank for Africa (UBA) Ghana',
                            '000008' => 'Zenith Bank Ghana',
                            '000009' => 'Stanbic Bank Ghana',
                            '000010' => 'Prudential Bank',
                            '000011' => 'First Atlantic Bank',
                            '000012' => 'CAL Bank',
                            '000013' => 'Republic Bank (formerly HFC)',
                            '000014' => 'Omnibank',
                            '000015' => 'Bank of Africa Ghana',
                            '000016' => 'First National Bank Ghana',
                            '000017' => 'Sovereign Bank',
                            '000018' => 'Universal Merchant Bank (UMB)',
                            '000019' => 'National Investment Bank (NIB)',
                            '000020' => 'Agriculture Development Bank (ADB)'
                        ];
                        $bank_name = $bank_names[$bank_code] ?? 'Unknown';
                        $stmt = $pdo->prepare("UPDATE organizers SET paystack_subaccount_code = ?, business_name = ?, bank_name = ?, bank_account_number = ? WHERE user_id = ?");
                        $stmt->execute([$subaccount_code, $business_name, $bank_name, $account_number, $organizer_id]);
                        $message = "Subaccount updated successfully! New code: " . $subaccount_code;
                        header("Location: organizer_dashboard.php");
                        exit;
                    }
                }
            }
        }
    }
}

// Fetch current subaccount code and stored bank details
$stmt = $pdo->prepare("SELECT paystack_subaccount_code, business_name, bank_name, bank_account_number FROM organizers WHERE user_id = ?");
$stmt->execute([$organizer_id]);
$org_payment = $stmt->fetch();
$subaccount_code = $org_payment['paystack_subaccount_code'];
$existing_business = $org_payment['business_name'];
$existing_bank_name = $org_payment['bank_name'];
$existing_account = $org_payment['bank_account_number'];

// Hardcoded Ghana banks list (used directly in the dropdowns)
$ghana_banks = [
    'GCB Bank Ltd' => '000001',
    'Fidelity Bank Ghana' => '000002',
    'Standard Chartered Bank' => '000003',
    'Ecobank Ghana' => '000004',
    'Absa Bank Ghana (formerly Barclays)' => '000005',
    'Access Bank Ghana' => '000006',
    'United Bank for Africa (UBA) Ghana' => '000007',
    'Zenith Bank Ghana' => '000008',
    'Stanbic Bank Ghana' => '000009',
    'Prudential Bank' => '000010',
    'First Atlantic Bank' => '000011',
    'CAL Bank' => '000012',
    'Republic Bank (formerly HFC)' => '000013',
    'Omnibank' => '000014',
    'Bank of Africa Ghana' => '000015',
    'First National Bank Ghana' => '000016',
    'Sovereign Bank' => '000017',
    'Universal Merchant Bank (UMB)' => '000018',
    'National Investment Bank (NIB)' => '000019',
    'Agriculture Development Bank (ADB)' => '000020'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Dashboard | ConcertHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%); min-height: 100vh; padding: 30px 20px; }
        .glass-card { background: rgba(255,255,255,0.08); backdrop-filter: blur(12px); border-radius: 32px; border: 1px solid rgba(255,255,255,0.15); box-shadow: 0 25px 45px rgba(0,0,0,0.3); }
        .dashboard-container { max-width: 1400px; margin: auto; padding: 30px 35px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; }
        .welcome h2 { color: #fff; font-size: 28px; }
        .welcome p { color: rgba(255,255,255,0.6); }
        .logout-btn { background: rgba(231,76,60,0.2); border: 1px solid rgba(231,76,60,0.5); padding: 10px 20px; border-radius: 40px; color: #ff9e8c; text-decoration: none; }
        .dashboard-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; margin-bottom: 40px; }
        .wallet-card { background: linear-gradient(135deg, rgba(108,99,255,0.2), rgba(139,130,255,0.1)); }
        .card-title { font-size: 20px; font-weight: 600; color: #fff; margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 12px; display: flex; align-items: center; gap: 10px; }
        .balance-item { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .balance-value { color: #fff; font-weight: 600; font-size: 18px; }
        .withdraw-form input, .event-form input, .event-form textarea, .event-form select { width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 16px; color: #fff; margin-bottom: 15px; }
        .form-label { display: block; color: rgba(255,255,255,0.8); margin-bottom: 5px; font-size: 14px; }
        .tier-row { display: flex; gap: 10px; margin-bottom: 10px; }
        .tier-row input { flex: 1; margin-bottom: 0; }
        .btn-add-tier, .btn-remove-tier { background: rgba(108,99,255,0.5); border: none; border-radius: 40px; padding: 8px 15px; color: white; cursor: pointer; }
        .btn-remove-tier { background: rgba(231,76,60,0.5); }
        .btn-create, .btn-withdraw { width: 100%; padding: 12px; border: none; border-radius: 40px; font-weight: 600; cursor: pointer; }
        .btn-create { background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; }
        .btn-withdraw { background: linear-gradient(135deg, #f39c12, #e67e22); color: white; }
        .btn-primary { background: #6c63ff; color: white; border: none; padding: 10px 20px; border-radius: 40px; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .btn-primary:hover { transform: translateY(-2px); background: #5a54e6; }
        .btn-secondary { background: rgba(108,99,255,0.3); color: white; border: 1px solid #6c63ff; padding: 10px 20px; border-radius: 40px; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .btn-secondary:hover { background: #6c63ff; }
        .events-table { width: 100%; border-collapse: collapse; }
        .events-table th, .events-table td { padding: 14px 12px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .events-table th { background: rgba(108,99,255,0.2); color: #fff; }
        .status-badge { padding: 4px 12px; border-radius: 40px; font-size: 12px; }
        .status-pending { background: rgba(243,156,18,0.2); color: #f9e79f; }
        .status-approved { background: rgba(46,204,113,0.2); color: #a9dfbf; }
        .alert { padding: 14px 20px; border-radius: 16px; margin-bottom: 20px; }
        .alert-success { background: rgba(46,204,113,0.2); border-left: 4px solid #2ecc71; }
        .alert-error { background: rgba(231,76,60,0.2); border-left: 4px solid #e74c3c; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; color: rgba(255,255,255,0.8); margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 12px 16px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 16px; color: #fff; }
        .form-group small { display: block; margin-top: 5px; color: rgba(255,255,255,0.5); font-size: 12px; }
        @media (max-width: 900px) { .dashboard-grid { grid-template-columns: 1fr; } .events-table { display: block; overflow-x: auto; } }
    </style>
</head>
<body>
<div class="glass-card dashboard-container">
    <div class="header">
        <div class="welcome">
            <h2><i class="fas fa-calendar-alt"></i> Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h2>
            <p>Manage events, upload banners, create ticket tiers, track earnings.</p>
        </div>
        <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="dashboard-grid">
        <!-- Wallet -->
        <div class="glass-card wallet-card" style="padding: 25px;">
            <div class="card-title"><i class="fas fa-wallet"></i> Wallet Balance</div>
            <div class="balance-item"><span>Available</span><span class="balance-value">GHS <?= number_format($organizer['available_balance'] ?? 0, 2) ?></span></div>
            <div class="balance-item"><span>Pending</span><span class="balance-value">GHS <?= number_format($organizer['pending_balance'] ?? 0, 2) ?></span></div>
            <div class="balance-item"><span>Total Earned</span><span class="balance-value">GHS <?= number_format($organizer['total_earned'] ?? 0, 2) ?></span></div>
            <div class="withdraw-form">
                <form method="POST">
                    <input type="number" step="0.01" name="amount" placeholder="Amount (GHS)" required>
                    <button type="submit" name="request_withdrawal" class="btn-withdraw">Request Withdrawal</button>
                </form>
            </div>
        </div>

        <!-- Create Event -->
        <div class="glass-card" style="padding: 25px;">
            <div class="card-title"><i class="fas fa-plus-circle"></i> Create Event</div>
            <form method="POST" enctype="multipart/form-data" class="event-form">
                <input type="text" name="title" placeholder="Event Title *" required>
                <textarea name="description" rows="3" placeholder="Description"></textarea>
                <label class="form-label">Event Date *</label>
                <input type="date" name="concert_date" required>
                <label class="form-label">Start Time *</label>
                <input type="time" name="start_time" required>
                <label class="form-label">End Time (optional)</label>
                <input type="time" name="end_time">
                <input type="text" name="venue" placeholder="Venue *" required>
                <input type="number" name="total_seats" placeholder="Total seats (overall) *" required>
                <label class="form-label">Event Banner (optional)</label>
                <input type="file" name="banner" accept="image/*">
                <label class="form-label" style="margin-top:10px;">Ticket Tiers *</label>
                <div id="tiers-container">
                    <div class="tier-row">
                        <input type="text" name="tier_name[]" placeholder="Tier name (e.g., Regular)" required>
                        <input type="number" step="0.01" name="tier_price[]" placeholder="Price (GHS)" required>
                        <input type="number" name="tier_quantity[]" placeholder="Quantity" required>
                    </div>
                </div>
                <button type="button" class="btn-add-tier" id="add-tier">+ Add Another Tier</button>
                <button type="submit" name="create_event" class="btn-create" style="margin-top:20px;">Create Event</button>
            </form>
        </div>
    </div>

    <!-- My Events -->
    <div class="events-section">
        <div class="card-title"><i class="fas fa-calendar-week"></i> My Events</div>
        <?php if (empty($events)): ?>
            <div class="glass-card" style="padding: 40px; text-align: center;">No events yet.</div>
        <?php else: ?>
            <div class="glass-card" style="padding: 0; overflow-x: auto;">
                <table class="events-table">
                    <thead>
                        <tr><th>Title</th><th>Date & Time</th><th>Venue</th><th>Tickets Sold</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $e): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($e['title']) ?></strong></td>
                            <td><?= date('d M Y', strtotime($e['concert_date'])) ?> <?= $e['start_time'] ? date('h:i A', strtotime($e['start_time'])) : '' ?></td>
                            <td><?= htmlspecialchars($e['venue']) ?></td>
                            <td><?= ($e['total_seats'] - $e['available_seats']) ?> / <?= $e['total_seats'] ?></td>
                            <td><span class="status-badge status-<?= $e['approval_status'] ?>"><?= ucfirst($e['approval_status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========== PAYMENT SETTINGS (HARDCODED GHANA BANKS - DROPDOWN FIXED) ========== -->
    <div class="glass-card" style="padding: 25px; margin-top: 30px;">
        <div class="card-title"><i class="fas fa-credit-card"></i> Payment Settings (Paystack Subaccount)</div>

        <?php if ($subaccount_code): ?>
            <div style="background: rgba(46,204,113,0.1); border-left: 3px solid #2ecc71; padding: 12px; border-radius: 12px; margin-bottom: 15px;">
                <i class="fas fa-check-circle" style="color: #2ecc71;"></i> 
                Your subaccount is connected: <code><?= htmlspecialchars($subaccount_code) ?></code><br>
                Split payments are active. 90% of each sale will be sent to your bank account on file.
                <?php if ($existing_bank_name && $existing_account): ?>
                    <br><small>Bank: <?= htmlspecialchars($existing_bank_name) ?> | Account: <?= htmlspecialchars($existing_account) ?></small>
                <?php endif; ?>
            </div>
            <button type="button" class="btn-secondary" onclick="toggleUpdateForm()">Update Bank Details</button>
            <div id="updateForm" style="display: none; margin-top: 20px;">
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Business Name (as registered with your bank)</label>
                        <input type="text" name="business_name" value="<?= htmlspecialchars($existing_business) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Select Your Bank</label>
                        <select name="bank_code" required>
                            <option value="">-- Select Bank --</option>
                            <?php foreach ($ghana_banks as $name => $code): ?>
                                <option value="<?= $code ?>" <?= ($existing_bank_name == $name) ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Account Number (10‑16 digits)</label>
                        <input type="text" name="account_number" value="<?= htmlspecialchars($existing_account) ?>" maxlength="16" pattern="\d{10,16}" required>
                    </div>
                    <button type="submit" name="update_bank_and_subaccount" class="btn-primary">Update & Re-create Subaccount</button>
                </form>
            </div>
        <?php else: ?>
            <div style="background: rgba(243,156,18,0.1); border-left: 3px solid #f39c12; padding: 12px; border-radius: 12px; margin-bottom: 15px;">
                <i class="fas fa-exclamation-triangle" style="color: #f39c12;"></i> 
                No subaccount connected. Split payments will not work until you set it up.
            </div>
            <p>To receive your 90% share of ticket sales, please provide your valid bank account details below.</p>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Business Name (as registered with your bank)</label>
                    <input type="text" name="business_name" required>
                </div>
                <div class="form-group">
                    <label>Select Your Bank</label>
                    <select name="bank_code" required>
                        <option value="">-- Select Bank --</option>
                        <?php foreach ($ghana_banks as $name => $code): ?>
                            <option value="<?= $code ?>"><?= htmlspecialchars($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Account Number (10‑16 digits)</label>
                    <input type="text" name="account_number" maxlength="16" pattern="\d{10,16}" placeholder="e.g., 05408094031234" required>
                </div>
                <button type="submit" name="create_subaccount" class="btn-primary">Create Subaccount & Connect Bank</button>
            </form>
        <?php endif; ?>

        <hr style="margin: 20px 0; border-color: rgba(255,255,255,0.1);">
        <form method="POST" action="">
            <div class="form-group">
                <label>Or enter existing Paystack Subaccount Code manually</label>
                <input type="text" name="subaccount_code" placeholder="e.g., ACCT_xxxxxx" value="<?= htmlspecialchars($subaccount_code) ?>">
            </div>
            <button type="submit" name="save_subaccount" class="btn-secondary">Save Subaccount Code</button>
        </form>
    </div>
</div>

<script>
    document.getElementById('add-tier').addEventListener('click', function() {
        const container = document.getElementById('tiers-container');
        const newRow = document.createElement('div');
        newRow.className = 'tier-row';
        newRow.innerHTML = `
            <input type="text" name="tier_name[]" placeholder="Tier name" required>
            <input type="number" step="0.01" name="tier_price[]" placeholder="Price (GHS)" required>
            <input type="number" name="tier_quantity[]" placeholder="Quantity" required>
            <button type="button" class="btn-remove-tier" onclick="this.parentElement.remove()">✖</button>
        `;
        container.appendChild(newRow);
    });

    function toggleUpdateForm() {
        var x = document.getElementById("updateForm");
        x.style.display = x.style.display === "none" ? "block" : "none";
    }
</script>
</body>
</html>