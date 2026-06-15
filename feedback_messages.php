<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
// Adjust admin authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once '../includes/db.php';

$message = '';
$error = '';

// Handle reply submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_reply'])) {
    $feedback_id = intval($_POST['feedback_id']);
    $reply_text = trim($_POST['admin_reply']);
    
    if (empty($reply_text)) {
        $error = "Reply cannot be empty.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE feedback SET admin_reply = :reply, status = 'reviewed' WHERE id = :id");
            $stmt->execute([':reply' => $reply_text, ':id' => $feedback_id]);
            if ($stmt->rowCount() > 0) {
                $message = "✅ Reply saved successfully!";
            } else {
                $error = "No changes made. The feedback ID may not exist.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM feedback WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: feedback_messages.php");
    exit;
}

// Fetch feedback from the CORRECT table: 'feedback'
$stmt = $pdo->query("SELECT * FROM feedback ORDER BY created_at DESC");
$feedbacks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Messages | Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
            display: flex;
        }
        .sidebar {
            width: 260px;
            background: #1a1a2e;
            color: white;
            min-height: 100vh;
            padding: 20px;
        }
        .sidebar h3 {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .sidebar a {
            display: block;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 10px 15px;
            margin: 5px 0;
            border-radius: 8px;
            transition: 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(108,99,255,0.3);
            color: white;
        }
        .main-content {
            flex: 1;
            padding: 30px;
        }
        h1 {
            margin-bottom: 25px;
            color: #1a1a2e;
        }
        .card {
            background: white;
            border-radius: 16px;
            margin-bottom: 20px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .feedback-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e9ecef;
        }
        .status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending { background: #dc3545; color: white; }
        .status-reviewed { background: #0d6efd; color: white; }
        .status-implemented { background: #28a745; color: white; }
        .feedback-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 12px;
            margin: 12px 0;
        }
        .reply-section {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
        }
        .reply-section textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ced4da;
            border-radius: 8px;
            font-family: inherit;
            margin-bottom: 10px;
        }
        .btn-save {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.75rem;
            text-decoration: none;
            display: inline-block;
            margin-left: 8px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .existing-reply {
            background: #e9ecef;
            padding: 12px;
            border-radius: 8px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
<div class="sidebar">
    <h3>Navigation</h3>
    <a href="dashboard.php">Dashboard</a>
    <a href="concerts.php">Concerts</a>
    <a href="organizers.php">Organizers</a>
    <a href="bookings.php">Bookings</a>
    <a href="check-in.php">Check-in</a>
    <a href="feedback_messages.php" class="active">Contact Messages</a>
    <a href="logout.php">Logout</a>
</div>
<div class="main-content">
    <h1>📬 Contact Messages</h1>

    <?php if ($message): ?>
        <div class="alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($feedbacks)): ?>
        <div class="card" style="text-align: center;">No messages found.</div>
    <?php else: ?>
        <?php foreach ($feedbacks as $fb): ?>
        <div class="card">
            <div class="feedback-header">
                <strong><?= htmlspecialchars($fb['user_email']) ?></strong>
                <span>
                    <span class="status status-<?= $fb['status'] ?>"><?= ucfirst($fb['status']) ?></span>
                    <small style="margin-left: 10px;"><?= date('d M Y H:i', strtotime($fb['created_at'])) ?></small>
                </span>
            </div>
            <div><strong>Category:</strong> <?= htmlspecialchars($fb['category']) ?></div>
            <div><strong>Subject:</strong> <?= htmlspecialchars($fb['subject']) ?></div>
            <div class="feedback-details">
                <strong>Message:</strong><br>
                <?= nl2br(htmlspecialchars($fb['message'])) ?>
            </div>

            <?php if (!empty($fb['admin_reply'])): ?>
                <div class="existing-reply">
                    <strong>Your reply:</strong><br>
                    <?= nl2br(htmlspecialchars($fb['admin_reply'])) ?>
                </div>
            <?php endif; ?>

            <div class="reply-section">
                <form method="POST">
                    <input type="hidden" name="feedback_id" value="<?= $fb['id'] ?>">
                    <textarea name="admin_reply" rows="3" placeholder="Write your reply here..."><?= htmlspecialchars($fb['admin_reply'] ?? '') ?></textarea>
                    <button type="submit" name="save_reply" class="btn-save">💾 Save Reply</button>
                    <a href="?delete=<?= $fb['id'] ?>" class="btn-delete" onclick="return confirm('Delete this feedback?')">🗑 Delete</a>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>