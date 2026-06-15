<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once '../includes/db.php';

$organizer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$amount = isset($_GET['amount']) ? (float)$_GET['amount'] : 0;

if (!$organizer_id) {
    header('Location: manage-organizers.php?error=Invalid+organizer+ID');
    exit;
}

// Ensure wallet row exists
$stmt = $pdo->prepare("INSERT IGNORE INTO organizer_wallet (organizer_id, available_balance, pending_balance, total_earned) VALUES (?, 0, 0, 0)");
$stmt->execute([$organizer_id]);

$stmt = $pdo->prepare("SELECT pending_balance FROM organizer_wallet WHERE organizer_id = ?");
$stmt->execute([$organizer_id]);
$current = $stmt->fetchColumn();

if ($current + $amount < 0) {
    header('Location: manage-organizers.php?error=Cannot+adjust+below+zero+balance');
    exit;
}

$stmt = $pdo->prepare("UPDATE organizer_wallet 
                       SET pending_balance = pending_balance + ?, 
                           total_earned = total_earned + ? 
                       WHERE organizer_id = ?");
$stmt->execute([$amount, $amount, $organizer_id]);

$sign = ($amount >= 0) ? '+' : '';
header('Location: manage-organizers.php?msg=Wallet+adjusted+by+GHS+'.$sign.number_format($amount,2));
exit;
?>