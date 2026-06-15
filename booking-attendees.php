<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) redirect('login.php');
if (!isset($_SESSION['temp_booking'])) redirect('index.php');

$temp = $_SESSION['temp_booking'];
$concert_id = $temp['concert_id'];
$tier_id = $temp['tier_id'];
$quantity = $temp['quantity'];

$stmt = $pdo->prepare("SELECT * FROM concerts WHERE id = ?");
$stmt->execute([$concert_id]);
$concert = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM ticket_tiers WHERE id = ?");
$stmt->execute([$tier_id]);
$tier = $stmt->fetch();

if (!$concert || !$tier) redirect('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendees = [];
    $errors = [];
    for ($i = 0; $i < $quantity; $i++) {
        $name = trim($_POST["name_$i"] ?? '');
        $email = trim($_POST["email_$i"] ?? '');
        if (empty($name)) $errors[] = "Attendee " . ($i+1) . " name is required.";
        if (empty($email)) $errors[] = "Attendee " . ($i+1) . " email is required.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Attendee " . ($i+1) . " has invalid email.";
        $attendees[] = ['name' => $name, 'email' => $email];
    }
    if (empty($errors)) {
        $_SESSION['temp_booking']['attendees'] = $attendees;
        redirect('booking-payment.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendee Details - <?= htmlspecialchars($concert['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .attendee-form-container { max-width: 800px; margin: 40px auto; }
        .attendee-card { background: rgba(255,255,255,0.05); border-radius: 20px; padding: 25px; margin-bottom: 30px; border: 1px solid rgba(255,255,255,0.1); }
        .attendee-card h3 { color: #6c63ff; margin-bottom: 20px; border-left: 4px solid #6c63ff; padding-left: 15px; }
        .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        @media (max-width: 768px) { .form-row-2 { grid-template-columns: 1fr; } }
        .summary-box { background: rgba(0,0,0,0.3); padding: 20px; border-radius: 16px; margin-bottom: 30px; }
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
        <div class="container attendee-form-container">
            <div class="glass-card" style="padding: 30px;">
                <h2 style="margin-bottom: 10px;">Attendee Information</h2>
                <p style="margin-bottom: 20px; opacity: 0.8;">Please provide name and email for each ticket holder (<?= $quantity ?> ticket<?= $quantity > 1 ? 's' : '' ?>)</p>
                
                <div class="summary-box">
                    <strong>Concert:</strong> <?= htmlspecialchars($concert['title']) ?><br>
                    <strong>Ticket Type:</strong> <?= htmlspecialchars($tier['tier_name']) ?><br>
                    <strong>Quantity:</strong> <?= $quantity ?><br>
                    <strong>Unit Price:</strong> GHS <?= number_format($tier['price'], 2) ?>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert error">
                        <?php foreach ($errors as $err) echo "<p>$err</p>"; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?php for ($i = 0; $i < $quantity; $i++): ?>
                        <div class="attendee-card">
                            <h3><i class="fas fa-user"></i> Attendee <?= $i+1 ?></h3>
                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>Full Name *</label>
                                    <input type="text" name="name_<?= $i ?>" required placeholder="e.g., John Mensah" value="<?= isset($_POST['name_'.$i]) ? htmlspecialchars($_POST['name_'.$i]) : '' ?>">
                                </div>
                                <div class="form-group">
                                    <label>Email Address *</label>
                                    <input type="email" name="email_<?= $i ?>" required placeholder="attendee@example.com" value="<?= isset($_POST['email_'.$i]) ? htmlspecialchars($_POST['email_'.$i]) : '' ?>">
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                    <div style="display: flex; gap: 15px; margin-top: 20px;">
                        <button type="submit" class="btn btn-primary">Continue to Payment</button>
                        <a href="booking.php?concert_id=<?= $concert_id ?>&tier_id=<?= $tier_id ?>" class="btn btn-secondary">Back</a>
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