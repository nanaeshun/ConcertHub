<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $code = strtoupper(substr(md5(uniqid()), 0, 10));
    $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
    $admin_id = $_SESSION['admin_id'] ?? 1;
    $pdo->prepare("INSERT INTO invitation_codes (code, created_by, expires_at) VALUES (?, ?, ?)")->execute([$code, $admin_id, $expires_at]);
    $message = "New code: <strong>" . $code . "</strong>";
}
$codes = $pdo->query("SELECT * FROM invitation_codes ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Invitation Codes</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="admin-container">
        <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
        <main class="admin-content">
            <h1>Invitation Codes</h1>
            <form method="POST">
                <button type="submit" class="btn btn-primary">Generate New Code</button>
            </form>
            <?php if ($message): ?>
                <div class="alert success" style="margin-top:15px;"><?= $message ?></div>
            <?php endif; ?>
            <div style="overflow-x:auto; margin-top:20px;">
                <table class="admin-table">
                    <thead><tr><th>Code</th><th>Used</th><th>Expires At</th><th>Created At</th></tr></thead>
                    <tbody>
                        <?php foreach ($codes as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['code']) ?></td>
                            <td><?= $c['used'] ? 'Used' : 'Unused' ?></td>
                            <td><?= $c['expires_at'] ?? 'Never' ?></td>
                            <td><?= $c['created_at'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>