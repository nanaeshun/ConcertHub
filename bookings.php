<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$filter_concert = isset($_GET['concert_id']) ? (int)$_GET['concert_id'] : 0;
$sql = "SELECT b.*, u.fullname as user_name, u.email as user_email, c.title as concert_title, t.tier_name 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        JOIN concerts c ON b.concert_id = c.id 
        JOIN ticket_tiers t ON b.tier_id = t.id";
if ($filter_concert) {
    $sql .= " WHERE b.concert_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$filter_concert]);
} else {
    $stmt = $pdo->query($sql);
}
$bookings = $stmt->fetchAll();
$concerts = $pdo->query("SELECT id, title FROM concerts ORDER BY concert_date DESC")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Bookings - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .admin-table { width: 100%; border-collapse: collapse; background: rgba(255,255,255,0.05); border-radius: 16px; overflow: hidden; }
        .admin-table th, .admin-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); color: white; }
        .admin-table th { background: rgba(108,99,255,0.3); }
        .btn-sm { padding: 4px 8px; border-radius: 6px; text-decoration: none; font-size: 12px; display: inline-block; }
        .btn-primary { background: #6c63ff; color: white; }
        select { padding: 6px 12px; border-radius: 20px; background: rgba(255,255,255,0.1); color: white; border: 1px solid rgba(255,255,255,0.2); }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
        <main class="admin-content">
            <h1>All Bookings</h1>
            <form method="GET" style="margin-bottom:20px;">
                <select name="concert_id" onchange="this.form.submit()">
                    <option value="0">All Concerts</option>
                    <?php foreach ($concerts as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $filter_concert == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr><th>Ref</th><th>User</th><th>Concert</th><th>Tier</th><th>Qty</th><th>Total</th><th>Status</th><th>Booked At</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><?= htmlspecialchars($b['booking_ref']) ?></td>
                            <td><?= htmlspecialchars($b['user_name']) ?><br><small><?= htmlspecialchars($b['user_email']) ?></small></td>
                            <td><?= htmlspecialchars($b['concert_title']) ?></td>
                            <td><?= htmlspecialchars($b['tier_name']) ?></td>
                            <td><?= $b['quantity'] ?></td>
                            <td>GHS <?= number_format($b['total_amount'], 2) ?></td>
                            <td><span class="badge <?= $b['booking_status'] ?>"><?= $b['booking_status'] ?></span></td>
                            <td><?= $b['booking_date'] ?></td>
                            <td><a href="booking-details.php?id=<?= $b['id'] ?>" class="btn-sm btn-primary">View Tickets</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>