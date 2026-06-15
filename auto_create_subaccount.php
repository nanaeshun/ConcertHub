<?php
// auto_create_subaccount.php
session_start();
require_once 'config.php';
require_once 'db_connection.php'; // Your database connection file

// Check if the form was submitted and the organizer is logged in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    
    // --- Get and sanitize input from the form ---
    $organizer_id = $_SESSION['organizer_id']; // Ensure you store this on login
    $business_name = trim($_POST['business_name']);
    $bank_code = trim($_POST['bank_code']);
    $account_number = trim($_POST['account_number']);
    
    // Basic validation
    if (empty($business_name) || empty($bank_code) || empty($account_number)) {
        $_SESSION['error_message'] = "All fields are required.";
        header("Location: organizer_dashboard.php");
        exit();
    }
    
    if (!preg_match('/^\d{10}$/', $account_number)) {
        $_SESSION['error_message'] = "Please enter a valid 10-digit account number.";
        header("Location: organizer_dashboard.php");
        exit();
    }
    
    // --- Step 1: Resolve/Verify the Account Number ---
    $resolveUrl = "https://api.paystack.co/bank/resolve?account_number=" . urlencode($account_number) . "&bank_code=" . urlencode($bank_code);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $resolveUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // Important for production
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        $_SESSION['error_message'] = "Could not verify the account. Please try again later.";
        header("Location: organizer_dashboard.php");
        exit();
    }
    
    $result = json_decode($response, true);
    if (!$result['status']) {
        $_SESSION['error_message'] = "Account verification failed: " . $result['message'];
        header("Location: organizer_dashboard.php");
        exit();
    }
    
    $account_name = $result['data']['account_name']; // Retrieved for confirmation, but not used in creation
    
    // --- Step 2: Create the Subaccount with 90% split to organizer ---
    $subaccountData = [
        'business_name' => $business_name,
        'settlement_bank' => $bank_code,
        'account_number' => $account_number,
        'percentage_charge' => 90 // 90% goes to the organizer, 10% to your platform
    ];
    
    $subaccountUrl = "https://api.paystack.co/subaccount";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $subaccountUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($subaccountData));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    
    $subaccountResponse = curl_exec($ch);
    $subaccountHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($subaccountHttpCode !== 200) {
        $_SESSION['error_message'] = "Could not create subaccount. Please try again later.";
        header("Location: organizer_dashboard.php");
        exit();
    }
    
    $subaccountResult = json_decode($subaccountResponse, true);
    if (!$subaccountResult['status']) {
        $_SESSION['error_message'] = "Subaccount creation failed: " . $subaccountResult['message'];
        header("Location: organizer_dashboard.php");
        exit();
    }
    
    // Success! Get the subaccount code
    $subaccount_code = $subaccountResult['data']['subaccount_code'];
    
    // --- Step 3: Save the subaccount_code to your database ---
    try {
        $stmt = $pdo->prepare("UPDATE organizers SET paystack_subaccount_code = ? WHERE id = ?");
        $stmt->execute([$subaccount_code, $organizer_id]);
        
        $_SESSION['success_message'] = "Subaccount created successfully! Your subaccount code is: " . $subaccount_code;
        header("Location: organizer_dashboard.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Failed to save subaccount code. Please contact support.";
        header("Location: organizer_dashboard.php");
        exit();
    }
    
} else {
    // If someone tries to access this file directly, redirect them
    header("Location: organizer_dashboard.php");
    exit();
}
?>