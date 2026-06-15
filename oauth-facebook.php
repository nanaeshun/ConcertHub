<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/oauth-config.php';

if (!isset($_GET['code'])) {
    // Redirect to Facebook authorization URL
    $auth_url = 'https://www.facebook.com/v18.0/dialog/oauth?' . http_build_query([
        'client_id' => FACEBOOK_APP_ID,
        'redirect_uri' => FACEBOOK_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'email,public_profile'
    ]);
    header('Location: ' . $auth_url);
    exit;
}

// Exchange code for access token
$token_url = 'https://graph.facebook.com/v18.0/oauth/access_token?' . http_build_query([
    'client_id' => FACEBOOK_APP_ID,
    'redirect_uri' => FACEBOOK_REDIRECT_URI,
    'client_secret' => FACEBOOK_APP_SECRET,
    'code' => $_GET['code']
]);
$token_data = json_decode(file_get_contents($token_url), true);

if (!isset($token_data['access_token'])) {
    die('Facebook authentication failed.');
}

// Get user info
$user_info_url = 'https://graph.facebook.com/me?fields=id,name,email,picture&access_token=' . $token_data['access_token'];
$user_info = json_decode(file_get_contents($user_info_url), true);

if (!$user_info || !isset($user_info['email'])) {
    die('Could not retrieve user info. Make sure email permission is granted.');
}

$avatar = $user_info['picture']['data']['url'] ?? '';

// Check if user exists by facebook_id or email
$stmt = $pdo->prepare("SELECT * FROM users WHERE facebook_id = ? OR email = ?");
$stmt->execute([$user_info['id'], $user_info['email']]);
$user = $stmt->fetch();

if ($user) {
    if (empty($user['facebook_id'])) {
        $stmt = $pdo->prepare("UPDATE users SET facebook_id = ?, avatar = ? WHERE id = ?");
        $stmt->execute([$user_info['id'], $avatar, $user['id']]);
    }
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_email'] = $user['email'];
} else {
    $fullname = $user_info['name'];
    $email = $user_info['email'];
    $referral_code = strtoupper(substr(md5(uniqid()), 0, 8));
    
    $stmt = $pdo->prepare("INSERT INTO users (fullname, email, facebook_id, avatar, referral_code, role) VALUES (?, ?, ?, ?, ?, 'user')");
    $stmt->execute([$fullname, $email, $user_info['id'], $avatar, $referral_code]);
    
    $_SESSION['user_id'] = $pdo->lastInsertId();
    $_SESSION['user_name'] = $fullname;
    $_SESSION['user_role'] = 'user';
    $_SESSION['user_email'] = $email;
}

header('Location: index.php');
exit;