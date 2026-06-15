<?php
// includes/rating.php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating']);
    $review = trim($_POST['review'] ?? '');
    $user_id = $_SESSION['user_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'];

    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Invalid rating']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO site_ratings (user_id, rating, review, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $rating, $review, $ip]);

    $_SESSION['has_rated'] = true;
    echo json_encode(['success' => true, 'message' => 'Thank you for your rating!']);
    exit;
}
?>