<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/oauth-config.php';

if (!isset($_GET['code'])) {
    $auth_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'email profile',
        'access_type' => 'online'
    ]);
    header('Location: ' . $auth_url);
    exit;
}

$token_url = 'https://oauth2.googleapis.com/token';
$post_data = [
    'code' => $_GET['code'],
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $token_url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response === false) {
    die('cURL error: ' . curl_error($ch));
}

$token_data = json_decode($response, true);
if ($http_code !== 200 || !isset($token_data['access_token'])) {
    die('Google token error: ' . ($token_data['error_description'] ?? $response));
}

$user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . $token_data['access_token'];
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $user_info_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
$user_response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code !== 200) {
    die('User info failed: ' . $user_response);
}

$user_info = json_decode($user_response, true);
if (!isset($user_info['email'])) {
    die('No email from Google: ' . $user_response);
}

// Check if user exists by google_id or email
$stmt = $pdo->prepare("SELECT * FROM users WHERE google_id = ? OR email = ?");
$stmt->execute([$user_info['id'], $user_info['email']]);
$user = $stmt->fetch();

if ($user) {
    // Existing user – update google_id if missing, and ensure is_verified = 1
    if (empty($user['google_id'])) {
        $stmt = $pdo->prepare("UPDATE users SET google_id = ?, avatar = ?, is_verified = 1 WHERE id = ?");
        $stmt->execute([$user_info['id'], $user_info['picture'], $user['id']]);
    } else {
        // Mark verified (in case they registered via email before but didn't verify)
        $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
        $stmt->execute([$user['id']]);
    }
    
    // Fetch fresh user data after update
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $user = $stmt->fetch();
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['fullname'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_email'] = $user['email'];
} else {
    // New user – set is_verified = 1 immediately
    $fullname = $user_info['name'];
    $email = $user_info['email'];
    $avatar = $user_info['picture'];
    $referral_code = strtoupper(substr(md5(uniqid()), 0, 8));
    
    $stmt = $pdo->prepare("INSERT INTO users (fullname, email, google_id, avatar, referral_code, role, is_verified) VALUES (?, ?, ?, ?, ?, 'user', 1)");
    $stmt->execute([$fullname, $email, $user_info['id'], $avatar, $referral_code]);
    
    $_SESSION['user_id'] = $pdo->lastInsertId();
    $_SESSION['user_name'] = $fullname;
    $_SESSION['user_role'] = 'user';
    $_SESSION['user_email'] = $email;
}

header('Location: index.php');
exit;
?>