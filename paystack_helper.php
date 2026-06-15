<?php
require_once __DIR__ . '/paystack-config.php';

function create_paystack_subaccount($organizer_data) {
    $url = "https://api.paystack.co/subaccount";
    $secret_key = PAYSTACK_SECRET_KEY;

    $body = [
        "business_name"        => $organizer_data['business_name'],
        "bank_code"            => $organizer_data['bank_code'],
        "account_number"       => $organizer_data['account_number'],
        "percentage_charge"    => 10,
        "primary_contact_email"=> $organizer_data['email'],
        "primary_contact_name" => $organizer_data['full_name'],
        "description"          => "ConcertHub: " . $organizer_data['email']
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . $secret_key,
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200 || $http_code === 201) {
        $result = json_decode($response, true);
        if ($result['status']) {
            return [
                'success' => true,
                'subaccount_code' => $result['data']['subaccount_code'],
                'message' => 'Subaccount created'
            ];
        }
    }
    $error = json_decode($response, true);
    return [
        'success' => false,
        'message' => $error['message'] ?? 'Unknown Paystack error'
    ];
}
?>