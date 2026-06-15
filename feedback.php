<?php
session_start();
require_once 'includes/db.php';

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $user_email = trim($_POST['user_email']);
    $category = trim($_POST['category']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    
    // Validation
    if (empty($user_email) || empty($category) || empty($subject) || empty($message)) {
        $error = "All fields are required.";
    } elseif (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO feedback (user_id, user_email, category, subject, message, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        if ($stmt->execute([$user_id, $user_email, $category, $subject, $message])) {
            $success = "Thank you for your feedback! We'll review it shortly.";
            // Clear form
            $_POST = [];
        } else {
            $error = "Failed to submit feedback. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Feedback</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .feedback-container {
            max-width: 600px;
            width: 100%;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(12px);
            border-radius: 32px;
            padding: 30px;
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
        }
        h2 {
            margin-bottom: 20px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px 16px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 16px;
            color: white;
            font-family: inherit;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #6c63ff;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #6c63ff;
            border: none;
            border-radius: 40px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        button:hover {
            background: #5a54e6;
            transform: translateY(-2px);
        }
        .alert-success {
            background: rgba(46,204,113,0.2);
            border-left: 4px solid #2ecc71;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: rgba(231,76,60,0.2);
            border-left: 4px solid #e74c3c;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        select option {
            background: #302b63;
        }
    </style>
</head>
<body>
<div class="feedback-container">
    <h2>📢 We Value Your Feedback</h2>
    <?php if ($success): ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Your Email *</label>
            <input type="email" name="user_email" value="<?= htmlspecialchars($_POST['user_email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Category *</label>
            <select name="category" required>
                <option value="">-- Select Category --</option>
                <option value="idea" <?= isset($_POST['category']) && $_POST['category'] == 'idea' ? 'selected' : '' ?>>💡 Idea / Suggestion</option>
                <option value="bug" <?= isset($_POST['category']) && $_POST['category'] == 'bug' ? 'selected' : '' ?>>🐛 Bug Report</option>
                <option value="comment" <?= isset($_POST['category']) && $_POST['category'] == 'comment' ? 'selected' : '' ?>>💬 General Comment</option>
                <option value="improvement" <?= isset($_POST['category']) && $_POST['category'] == 'improvement' ? 'selected' : '' ?>>📈 Improvement Request</option>
            </select>
        </div>
        <div class="form-group">
            <label>Subject *</label>
            <input type="text" name="subject" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Message *</label>
            <textarea name="message" rows="5" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
        </div>
        <button type="submit" name="submit_feedback">Submit Feedback</button>
    </form>
</div>
</body>
</html>