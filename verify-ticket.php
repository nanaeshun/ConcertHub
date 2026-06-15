<?php
session_start();
require_once 'includes/db.php';

$ticket_code = isset($_GET['code']) ? trim($_GET['code']) : '';
if (empty($ticket_code)) {
    die("Invalid ticket code.");
}

// Fetch ticket and related data
$stmt = $pdo->prepare("
    SELECT t.*, b.concert_id, b.fullname, b.user_email, 
           c.title, c.concert_date, c.start_time, c.venue, c.organizer_id
    FROM tickets t
    JOIN bookings b ON t.booking_id = b.id
    JOIN concerts c ON b.concert_id = c.id
    WHERE t.ticket_code = ?
");
$stmt->execute([$ticket_code]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket not found.");
}

$message = '';
$is_organizer = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'organizer');

// ✅ ADD OWNERSHIP CHECK – only the event's organizer can check in
$is_authorized_organizer = false;
if ($is_organizer) {
    $check_stmt = $pdo->prepare("SELECT id FROM concerts WHERE id = ? AND organizer_id = ?");
    $check_stmt->execute([$ticket['concert_id'], $_SESSION['user_id']]);
    if ($check_stmt->fetch()) {
        $is_authorized_organizer = true;
    }
}

// Handle check-in (only for authorized organizer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_in']) && $is_authorized_organizer) {
    if ($ticket['is_used'] == 1) {
        $message = "❌ Ticket already used at: " . $ticket['used_at'];
    } else {
        $update = $pdo->prepare("UPDATE tickets SET is_used = 1, used_at = NOW() WHERE id = ?");
        $update->execute([$ticket['id']]);
        $message = "✅ Check-in successful! Ticket marked as used.";
        $ticket['is_used'] = 1; // refresh local status
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Verification | ConcertHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            max-width: 550px;
            width: 100%;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(12px);
            border-radius: 32px;
            padding: 30px;
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
        }
        h2 { margin-bottom: 20px; }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .status {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 40px;
            font-weight: bold;
        }
        .status-valid { background: #2ecc71; color: #000; }
        .status-used { background: #e74c3c; color: white; }
        button {
            background: #6c63ff;
            border: none;
            padding: 14px 24px;
            border-radius: 40px;
            color: white;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
        }
        .message {
            background: rgba(0,0,0,0.5);
            border-radius: 16px;
            padding: 12px;
            margin-top: 20px;
            text-align: center;
        }
        .footer-note {
            margin-top: 20px;
            font-size: 12px;
            text-align: center;
            opacity: 0.7;
        }
    </style>
</head>
<body>
<div class="card">
    <h2>🎟️ Ticket Verification</h2>
    <div class="detail-row"><strong>Ticket Code:</strong> <?= htmlspecialchars($ticket['ticket_code']) ?></div>
    <div class="detail-row"><strong>Concert:</strong> <?= htmlspecialchars($ticket['title']) ?></div>
    <div class="detail-row"><strong>Date & Time:</strong> <?= date('d M Y', strtotime($ticket['concert_date'])) ?> at <?= date('h:i A', strtotime($ticket['start_time'])) ?></div>
    <div class="detail-row"><strong>Venue:</strong> <?= htmlspecialchars($ticket['venue']) ?></div>
    <div class="detail-row"><strong>Attendee:</strong> <?= htmlspecialchars($ticket['fullname']) ?></div>
    <div class="detail-row"><strong>Email:</strong> <?= htmlspecialchars($ticket['user_email']) ?></div>
    <div class="detail-row">
        <strong>Status:</strong> 
        <?php if ($ticket['is_used']): ?>
            <span class="status status-used">⚠️ Already Used</span>
        <?php else: ?>
            <span class="status status-valid">✅ Valid / Not Used</span>
        <?php endif; ?>
    </div>

    <!-- ✅ CORRECTED BUTTON LOGIC with ownership check -->
    <?php if ($is_authorized_organizer && !$ticket['is_used']): ?>
        <form method="POST">
            <button type="submit" name="check_in">✔️ Mark as Used (Check-In)</button>
        </form>
    <?php elseif ($is_authorized_organizer && $ticket['is_used']): ?>
        <button disabled style="background: gray;">Already Checked In</button>
    <?php elseif ($is_organizer && !$is_authorized_organizer): ?>
        <div class="message">⛔ You are not the organizer for this event. You cannot check in this ticket.</div>
    <?php else: ?>
        <div class="message">This page is for event organizers only. Please show this QR code at the entrance.</div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>
    <div class="footer-note">Scan this QR code at the entrance – organizer will validate your ticket.</div>
</div>
</body>
</html>