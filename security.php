<?php
// includes/security/captcha.php
// reCAPTCHA configuration – load from environment variables

// Get reCAPTCHA keys from environment (set in .env or server config)
$siteKey = getenv('RECAPTCHA_SITE_KEY') ?: '';
$secretKey = getenv('RECAPTCHA_SECRET_KEY') ?: '';

/**
 * Verify Google reCAPTCHA response
 * @param string $response The captcha response from the form
 * @return bool True if valid, false otherwise
 */
function verifyCaptcha($response) {
    global $secretKey;
    
    if (empty($secretKey) || empty($response)) {
        // Log missing configuration – but don't expose secret
        error_log('reCAPTCHA: Missing secret key or empty response');
        return false;
    }
    
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => $secretKey,
        'response' => $response,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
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
    
    $json = json_decode($result, true);
    return isset($json['success']) && $json['success'] === true;
}

// If you need to output the site key in HTML forms:
function getCaptchaSiteKey() {
    global $siteKey;
    return $siteKey;
}
?>