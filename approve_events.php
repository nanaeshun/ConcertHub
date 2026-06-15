<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

if (isset($_GET['approve'])) {
    $pdo->prepare("UPDATE concerts SET approval_status = 'approved' WHERE id = ?")->execute([$_GET['approve']]);
    header('Location: approve_events.php');
    exit;
}
if (isset($_GET['reject'])) {
    $pdo->prepare("UPDATE concerts SET approval_status = 'rejected' WHERE id = ?")->execute([$_GET['reject']]);
    header('Location: approve_events.php');
    exit;
}
$events = $pdo->query("SELECT c.*, u.fullname as organizer_name FROM concerts c JOIN users u ON c.organizer_id = u.id WHERE c.approval_status = 'pending' ORDER BY c.id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Approve Events</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .admin-table { width: 100%; border-collapse: collapse; background: rgba(255,255,255,0.05); border-radius: 16px; overflow: hidden; }
        .admin-table th, .admin-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); color: white; }
        .admin-table th { background: rgba(108,99,255,0.3); }
        .btn-approve { background: #2ecc71; color: white; padding: 4px 12px; border-radius: 20px; text-decoration: none; display: inline-block; margin-right: 6px; }
        .btn-reject { background: #e74c3c; color: white; padding: 4px 12px; border-radius: 20px; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
        <main class="admin-content">
            <h1>Approve Organizer Events</h1>
            <?php if (empty($events)): ?>
                <p>No pending events.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="admin-table">
                        <thead><tr><th>Title</th><th>Organizer</th><th>Date</th><th>Price</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($events as $e): ?>
                            <tr>
                                <td><?= htmlspecialchars($e['title']) ?></td>
                                <td><?= htmlspecialchars($e['organizer_name']) ?></td>
                                <td><?= date('d M Y', strtotime($e['concert_date'])) ?></td>
                                <td>GHS <?= number_format($e['price'], 2) ?></td>
                                <td>
                                    <a href="?approve=<?= $e['id'] ?>" class="btn-approve">Approve</a>
                                    <a href="?reject=<?= $e['id'] ?>" class="btn-reject">Reject</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>