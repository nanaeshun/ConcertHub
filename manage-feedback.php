<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
// Adjust admin authentication as needed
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
            $result = $stmt->execute([
                ':reply' => $reply_text,
                ':id' => $feedback_id
            ]);
            
            if ($result && $stmt->rowCount() > 0) {
                $message = "✅ Reply saved successfully! (Updated {$stmt->rowCount()} row(s))";
            } elseif ($result && $stmt->rowCount() == 0) {
                $error = "⚠️ No rows updated. Feedback ID $feedback_id may not exist.";
            } else {
                $error = "❌ Database error: could not update reply.";
            }
        } catch (PDOException $e) {
            $error = "PDO Exception: " . $e->getMessage();
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM feedback WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: manage_feedback.php");
    exit;
}

// Fetch all feedback
$stmt = $pdo->query("SELECT * FROM feedback ORDER BY created_at DESC");
$feedbacks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Feedback | Admin</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: auto; }
        .card { background: white; border-radius: 8px; margin-bottom: 20px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .feedback-header { display: flex; justify-content: space-between; border-bottom: 1px solid #ddd; padding-bottom: 10px; margin-bottom: 15px; }
        .status { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #dc3545; color: white; }
        .status-reviewed { background: #ffc107; color: #333; }
        .status-implemented { background: #28a745; color: white; }
        .reply-form textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; margin: 10px 0; }
        .btn-save { background: #28a745; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer; }
        .btn-delete { background: #dc3545; color: white; border: none; padding: 5px 12px; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; font-size: 12px; }
        .alert-success { background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .alert-error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .existing-reply { background: #e9ecef; padding: 12px; border-radius: 5px; margin-top: 10px; }
    </style>
</head>
<body>
<div class="container">
    <h1>📬 User Feedback</h1>

    <?php if ($message): ?>
        <div class="alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($feedbacks)): ?>
        <div class="card">No feedback yet.</div>
    <?php else: ?>
        <?php foreach ($feedbacks as $fb): ?>
        <div class="card">
            <div class="feedback-header">
                <strong><?= htmlspecialchars($fb['user_email']) ?></strong>
                <span>
                    <span class="status status-<?= $fb['status'] ?>"><?= ucfirst($fb['status']) ?></span>
                    <small><?= date('d M Y H:i', strtotime($fb['created_at'])) ?></small>
                </span>
            </div>
            <div><strong>Category:</strong> <?= htmlspecialchars($fb['category']) ?></div>
            <div><strong>Subject:</strong> <?= htmlspecialchars($fb['subject']) ?></div>
            <div><strong>Message:</strong><br><?= nl2br(htmlspecialchars($fb['message'])) ?></div>

            <?php if (!empty($fb['admin_reply'])): ?>
                <div class="existing-reply">
                    <strong>Your reply:</strong><br><?= nl2br(htmlspecialchars($fb['admin_reply'])) ?>
                </div>
            <?php endif; ?>

            <div class="reply-form">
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