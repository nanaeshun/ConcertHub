<?php
// fetch_banks.php
require_once 'config.php'; // Includes your Paystack secret key

$url = "https://api.paystack.co/bank?country=NG&pay_with_bank=true"; // Get Nigerian banks for bank transfers
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    $result = json_decode($response, true);
    if ($result['status']) {
        $banks = $result['data'];
        
        // Connect to your database
        $pdo = new PDO('mysql:host=localhost;dbname=your_database_name', 'your_db_user', 'your_db_password');
        
        $stmt = $pdo->prepare("INSERT INTO banks (name, code, slug, country) VALUES (?, ?, ?, ?)");
        foreach ($banks as $bank) {
            $stmt->execute([$bank['name'], $bank['code'], $bank['slug'], $bank['country']]);
        }
        echo "Successfully fetched and stored " . count($banks) . " banks.";
    } else {
        echo "Failed to fetch banks: " . $result['message'];
    }
} else {
    echo "API request failed with status code: " . $httpCode;
}
?>