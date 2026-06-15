<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$concerts = $pdo->query("SELECT * FROM concerts ORDER BY concert_date DESC")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Concerts</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .admin-table { width: 100%; border-collapse: collapse; background: rgba(255,255,255,0.05); border-radius: 16px; overflow: hidden; }
        .admin-table th, .admin-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.1); color: white; }
        .admin-table th { background: rgba(108,99,255,0.3); }
        .btn-sm { padding: 4px 8px; border-radius: 6px; text-decoration: none; font-size: 12px; margin: 2px; display: inline-block; }
        .btn-primary { background: #6c63ff; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .badge-cancelled { background: #dc3545; color: white; padding: 2px 6px; border-radius: 12px; font-size: 10px; margin-left: 6px; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
        <main class="admin-content">
            <h1>Manage Concerts</h1>
            <a href="edit-concert.php" class="btn btn-primary">+ Add New Concert</a>
            <div style="overflow-x:auto; margin-top:20px;">
                <table class="admin-table">
                    <thead><tr><th>ID</th><th>Title</th><th>Date</th><th>Venue</th><th>Seats</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($concerts as $c): ?>
                        <tr>
                            <td><?= $c['id'] ?></td>
                            <td><?= htmlspecialchars($c['title']) ?><?php if($c['is_cancelled']) echo '<span class="badge-cancelled">CANCELLED</span>'; ?></td>
                            <td><?= $c['concert_date'] ?></td>
                            <td><?= htmlspecialchars($c['venue']) ?></td>
                            <td><?= $c['available_seats'] ?>/<?= $c['total_seats'] ?></td>
                            <td>
                                <a href="edit-concert.php?id=<?= $c['id'] ?>" class="btn-sm btn-primary">Edit</a>
                                <?php if (!$c['is_cancelled']): ?>
                                <a href="cancel-event.php?id=<?= $c['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Cancel this event? Refunds will be issued.')">Cancel</a>
                                <?php endif; ?>
                                <a href="delete-concert.php?id=<?= $c['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Delete permanently?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>