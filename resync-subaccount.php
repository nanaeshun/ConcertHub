<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}
require_once '../includes/db.php';
require_once '../includes/paystack-config.php';

// Accept both GET and POST
$organizer_id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
if (!$organizer_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid organizer ID']);
    exit;
}

// Fetch organizer details
$stmt = $pdo->prepare("
    SELECT u.id, u.fullname, u.email,
           o.business_name, o.bank_name, o.bank_account_number
    FROM users u
    JOIN organizers o ON u.id = o.user_id
    WHERE u.id = ? AND u.role = 'organizer'
");
$stmt->execute([$organizer_id]);
$organizer = $stmt->fetch();

if (!$organizer) {
    echo json_encode(['success' => false, 'error' => 'Organizer not found']);
    exit;
}

// Validate fields
if (empty($organizer['business_name'])) {
    echo json_encode(['success' => false, 'error' => 'Business name missing. Please edit organizer first.']);
    exit;
}
if (empty($organizer['bank_name']) || empty($organizer['bank_account_number'])) {
    echo json_encode(['success' => false, 'error' => 'Bank details incomplete. Please edit organizer first.']);
    exit;
}

// Bank code mapping
$bank_codes = [
    'GTBank' => '058', 'GTBANK' => '058', 'Guaranty Trust Bank' => '058',
    'Zenith' => '057', 'ZENITH' => '057', 'Zenith Bank' => '057',
    'Access' => '044', 'ACCESS' => '044', 'Access Bank' => '044',
    'UBA' => '033', 'UBA Bank' => '033',
    'GCB' => '004', 'GCB Bank' => '004',
    'First Bank' => '214', 'FIRST BANK' => '214',
    'Stanbic' => '068', 'STANBIC' => '068',
    'Ecobank' => '050', 'ECO Bank' => '050'
];
$bank_name_clean = trim($organizer['bank_name']);
$bank_code = $bank_codes[$bank_name_clean] ?? null;

if (!$bank_code) {
    echo json_encode(['success' => false, 'error' => 'Unsupported bank. Use GTBank, Zenith, Access, UBA, GCB, First Bank, Stanbic, or Ecobank.']);
    exit;
}

$subaccount_data = [
    'business_name' => $organizer['business_name'],
    'settlement_bank' => $bank_code,
    'account_number' => $organizer['bank_account_number'],
    'percentage_charge' => PLATFORM_COMMISSION_PERCENT,
    'primary_contact_email' => $organizer['email'],
    'primary_contact_name' => $organizer['fullname']
];

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.paystack.co/subaccount",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($subaccount_data),
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
        "Content-Type: application/json"
    ]
]);

$response = curl_exec($curl);
$http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($http_code == 200 || $http_code == 201) {
    $result = json_decode($response, true);
    if ($result['status']) {
        $subaccount_code = $result['data']['subaccount_code'];
        $update = $pdo->prepare("UPDATE organizers SET paystack_subaccount_code = ? WHERE user_id = ?");
        $update->execute([$subaccount_code, $organizer_id]);
        echo json_encode(['success' => true, 'message' => 'Subaccount synced successfully']);
        exit;
    } else {
        $msg = $result['message'] ?? 'Unknown Paystack error';
        echo json_encode(['success' => false, 'error' => $msg]);
        exit;
    }
} else {
    $error_body = json_decode($response, true);
    $error_msg = $error_body['message'] ?? $response;
    echo json_encode(['success' => false, 'error' => "HTTP $http_code - " . substr($error_msg, 0, 150)]);
    exit;
}
?>