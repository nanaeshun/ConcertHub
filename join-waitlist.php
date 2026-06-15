<?php
session_start();
require_once 'includes/db.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$concert_id = intval($_POST['concert_id']);
$tier_id = intval($_POST['tier_id']);
$user_id = $_SESSION['user_id'];
$email = $_SESSION['user_email'];

// Check if already on waitlist
$stmt = $pdo->prepare("SELECT id FROM waitlist WHERE concert_id = ? AND tier_id = ? AND user_id = ?");
$stmt->execute([$concert_id, $tier_id, $user_id]);
if ($stmt->fetch()) {
    header("Location: concert-detail.php?id=$concert_id&waitlist=already");
    exit;
}

// Insert into waitlist
$stmt = $pdo->prepare("INSERT INTO waitlist (concert_id, tier_id, user_id, email) VALUES (?, ?, ?, ?)");
$stmt->execute([$concert_id, $tier_id, $user_id, $email]);

header("Location: concert-detail.php?id=$concert_id&waitlist=success");
exit;