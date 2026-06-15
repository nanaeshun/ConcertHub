<?php
require_once __DIR__ . '/../db.php'; // Load your db.php (gives us $pdo)

function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

function checkRateLimit($action, $maxAttempts = 5, $timeWindowMinutes = 60) {
    global $pdo; // Use the PDO connection from db.php
    $ip = getClientIP();
    $cutoffTime = date('Y-m-d H:i:s', strtotime("-$timeWindowMinutes minutes"));
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM rate_limits WHERE ip_address = ? AND action = ? AND attempted_at > ?");
    $stmt->execute([$ip, $action, $cutoffTime]);
    $attemptCount = $stmt->fetchColumn();
    
    return ($attemptCount < $maxAttempts);
}

function logRateLimitAttempt($action) {
    global $pdo;
    $ip = getClientIP();
    
    $stmt = $pdo->prepare("INSERT INTO rate_limits (ip_address, action) VALUES (?, ?)");
    $stmt->execute([$ip, $action]);
}
?>