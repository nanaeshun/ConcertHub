<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$organizer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$organizer_id) {
    header('Location: manage-organizers.php?error=Invalid+organizer+ID');
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.id, u.fullname, u.email,
           o.business_name, o.business_phone, o.bank_name, o.bank_account_number, o.bank_account_name
    FROM users u
    JOIN organizers o ON u.id = o.user_id
    WHERE u.id = ? AND u.role = 'organizer'
");
$stmt->execute([$organizer_id]);
$organizer = $stmt->fetch();

if (!$organizer) {
    header('Location: manage-organizers.php?error=Organizer+not+found');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $business_name = trim($_POST['business_name']);
    $business_phone = trim($_POST['business_phone']);
    $bank_name = trim($_POST['bank_name']);
    $bank_account_number = trim($_POST['bank_account_number']);
    $bank_account_name = trim($_POST['bank_account_name']);
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);

    try {
        $pdo->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?")->execute([$fullname, $email, $organizer_id]);
        $pdo->prepare("UPDATE organizers SET business_name = ?, business_phone = ?, bank_name = ?, bank_account_number = ?, bank_account_name = ? WHERE user_id = ?")->execute([$business_name, $business_phone, $bank_name, $bank_account_number, $bank_account_name, $organizer_id]);
        $pdo->prepare("UPDATE organizers SET paystack_subaccount_code = NULL WHERE user_id = ?")->execute([$organizer_id]);
        $message = "Organizer updated successfully! Please resync subaccount if bank details changed.";
    } catch (Exception $e) {
        $error = "Update failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Organizer</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .admin-container { display: flex; }
        .admin-sidebar { width: 260px; background: #1a1a2e; min-height: 100vh; }
        .admin-content { flex: 1; padding: 30px; max-width: 800px; }
        .glass-card { background: rgba(255,255,255,0.08); backdrop-filter: blur(12px); border-radius: 32px; border: 1px solid rgba(255,255,255,0.15); padding: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #fff; }
        input, select { width: 100%; padding: 12px; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 16px; color: #fff; transition: 0.2s; }
        input:focus { outline: none; border-color: #6c63ff; background: rgba(255,255,255,0.15); }
        .btn-group { margin-top: 30px; display: flex; gap: 15px; }
        .btn-save { background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; padding: 12px 24px; border: none; border-radius: 40px; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(46,204,113,0.4); }
        .btn-cancel { background: linear-gradient(135deg, #95a5a6, #7f8c8d); color: white; padding: 12px 24px; border: none; border-radius: 40px; text-decoration: none; display: inline-block; font-weight: 600; transition: 0.2s; }
        .btn-cancel:hover { transform: translateY(-2px); background: linear-gradient(135deg, #7f8c8d, #6c7a7a); }
        .alert-success { background: rgba(46,204,113,0.2); border-left: 4px solid #2ecc71; color: #a9dfbf; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; }
        .alert-error { background: rgba(231,76,60,0.2); border-left: 4px solid #e74c3c; color: #f5b7b1; padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; }
    </style>
</head>
<body>
<div class="admin-container">
    <aside class="admin-sidebar"><?php include 'sidebar.php'; ?></aside>
    <main class="admin-content">
        <div class="glass-card">
            <h1><i class="fas fa-edit"></i> Edit Organizer</h1>
            <?php if ($message): ?>
                <div class="alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($organizer['fullname']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($organizer['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Business Name</label>
                    <input type="text" name="business_name" value="<?= htmlspecialchars($organizer['business_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Business Phone</label>
                    <input type="text" name="business_phone" value="<?= htmlspecialchars($organizer['business_phone']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Bank Name</label>
                    <input type="text" name="bank_name" value="<?= htmlspecialchars($organizer['bank_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Bank Account Number</label>
                    <input type="text" name="bank_account_number" value="<?= htmlspecialchars($organizer['bank_account_number']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Bank Account Name</label>
                    <input type="text" name="bank_account_name" value="<?= htmlspecialchars($organizer['bank_account_name']) ?>" required>
                </div>
                <div class="btn-group">
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Save Changes</button>
                    <a href="manage-organizers.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>