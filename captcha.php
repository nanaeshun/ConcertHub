<?php
// Google reCAPTCHA v3 verification helper
// Secret key is loaded from environment variable (set in .env or server config)

function verifyRecaptcha($token, $expectedAction = 'submit') {
    // Load secret key from environment – NEVER hardcode it
    $secretKey = getenv('RECAPTCHA_SECRET_KEY') ?: '';
    
    // If no secret key is set, log error and fail verification
    if (empty($secretKey)) {
        error_log('reCAPTCHA: Missing RECAPTCHA_SECRET_KEY environment variable');
        return false;
    }
    
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => $secretKey,
        'response' => $token
    ];
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    if ($result === false) {
        error_log('reCAPTCHA: Failed to connect to verification server');
        return false;
    }
    
    $response = json_decode($result, true);
    
    // Verify success, score >= 0.5, and matching action
    if (isset($response['success']) && $response['success'] === true && 
        isset($response['score']) && $response['score'] >= 0.5 && 
        isset($response['action']) && $response['action'] === $expectedAction) {
        return true;
    }
    
    return false;
}
?>