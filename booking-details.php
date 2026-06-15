<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
$stmt->execute([$id]);
$booking = $stmt->fetch();
if (!$booking) {
    header('Location: bookings.php');
    exit;
}
$tickets = $pdo->prepare("SELECT * FROM tickets WHERE booking_id = ?");
$tickets->execute([$id]);
$tickets = $tickets->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Booking Details</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
        <main class="admin-content">
            <h1>Tickets for Booking <?= htmlspecialchars($booking['booking_ref']) ?></h1>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead><tr><th>Ticket Code</th><th>Attendee</th><th>Email</th><th>Used</th><th>Used At</th></tr></thead>
                    <tbody>
                        <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td><?= htmlspecialchars($t['ticket_code']) ?></td>
                            <td><?= htmlspecialchars($t['attendee_name']) ?></td>
                            <td><?= htmlspecialchars($t['attendee_email']) ?></td>
                            <td><?= $t['is_used'] ? 'Yes' : 'No' ?></td>
                            <td><?= $t['used_at'] ?: '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <a href="bookings.php" class="btn btn-primary" style="display:inline-block; margin-top:20px;">Back to Bookings</a>
        </main>
    </div>
</body>
</html>