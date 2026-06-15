<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "No concert ID specified.";
    header('Location: manage-concerts.php');
    exit;
}

$concert_id = (int)$_GET['id'];

$stmt = $pdo->prepare("SELECT title FROM concerts WHERE id = ?");
$stmt->execute([$concert_id]);
$concert = $stmt->fetch();

if (!$concert) {
    $_SESSION['error'] = "Concert not found.";
    header('Location: manage-concerts.php');
    exit;
}

// If not confirmed via POST, show professional confirmation page
if (!isset($_POST['confirm'])) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Confirm Delete - ConcertHub</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .glass-card {
                background: rgba(255, 255, 255, 0.08);
                backdrop-filter: blur(12px);
                border-radius: 32px;
                border: 1px solid rgba(255, 255, 255, 0.15);
                box-shadow: 0 25px 45px rgba(0, 0, 0, 0.3);
                max-width: 500px;
                width: 100%;
                padding: 35px;
                text-align: center;
                transition: transform 0.2s ease;
            }
            .icon {
                font-size: 56px;
                color: #e74c3c;
                margin-bottom: 20px;
            }
            h2 {
                font-size: 28px;
                font-weight: 700;
                color: #fff;
                margin-bottom: 15px;
            }
            .concert-title {
                font-size: 20px;
                font-weight: 600;
                color: #ff9e8c;
                background: rgba(231,76,60,0.15);
                display: inline-block;
                padding: 4px 16px;
                border-radius: 40px;
                margin: 10px 0;
            }
            .warning-text {
                color: rgba(255,255,255,0.8);
                font-size: 14px;
                margin: 20px 0;
                line-height: 1.5;
            }
            .warning-text i {
                color: #e74c3c;
                margin-right: 8px;
            }
            .btn-group {
                display: flex;
                gap: 15px;
                justify-content: center;
                margin-top: 25px;
            }
            .btn-delete {
                background: linear-gradient(135deg, #e74c3c, #c0392b);
                color: white;
                padding: 12px 28px;
                border: none;
                border-radius: 40px;
                font-weight: 600;
                font-size: 14px;
                cursor: pointer;
                transition: all 0.2s ease;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }
            .btn-delete:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(231,76,60,0.4);
            }
            .btn-cancel {
                background: linear-gradient(135deg, #95a5a6, #7f8c8d);
                color: white;
                padding: 12px 28px;
                border: none;
                border-radius: 40px;
                font-weight: 600;
                font-size: 14px;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                transition: all 0.2s ease;
            }
            .btn-cancel:hover {
                transform: translateY(-2px);
                background: linear-gradient(135deg, #7f8c8d, #6c7a7a);
            }
            hr {
                margin: 20px 0;
                border: none;
                height: 1px;
                background: rgba(255,255,255,0.1);
            }
        </style>
    </head>
    <body>
        <div class="glass-card">
            <div class="icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h2>Confirm Deletion</h2>
            <div class="concert-title"><?= htmlspecialchars($concert['title']) ?></div>
            <div class="warning-text">
                <i class="fas fa-skull-crossbones"></i> 
                This action will permanently delete the concert, all bookings, and all tickets.
                <br><strong>This cannot be undone.</strong>
            </div>
            <hr>
            <form method="POST">
                <input type="hidden" name="confirm" value="yes">
                <input type="hidden" name="concert_id" value="<?= $concert_id ?>">
                <div class="btn-group">
                    <button type="submit" class="btn-delete"><i class="fas fa-trash-alt"></i> Yes, Delete Permanently</button>
                    <a href="manage-concerts.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                </div>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Process deletion
if ($_POST['confirm'] === 'yes' && isset($_POST['concert_id'])) {
    $id = (int)$_POST['concert_id'];
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        $pdo->prepare("DELETE t FROM tickets t INNER JOIN bookings b ON t.booking_id = b.id WHERE b.concert_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM bookings WHERE concert_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM concerts WHERE id = ?")->execute([$id]);
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        $_SESSION['success'] = "Concert deleted successfully.";
    } catch (Exception $e) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        $_SESSION['error'] = "Delete failed: " . $e->getMessage();
    }
    header('Location: manage-concerts.php');
    exit;
}
?>