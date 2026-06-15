<?php
// Admin credentials – use environment variables or database
// DO NOT hardcode passwords
define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: 'admin@example.com');
define('ADMIN_PASSWORD_HASH', getenv('ADMIN_PASSWORD_HASH') ?: ''); // Store hashed password

// Paystack configuration – load from environment
define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY'));
define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY'));
define('PAYSTACK_CALLBACK_URL', getenv('PAYSTACK_CALLBACK_URL') ?: 'http://localhost/concert-booking/payment-callback.php');
define('PAYSTACK_WEBHOOK_URL', getenv('PAYSTACK_WEBHOOK_URL') ?: 'http://localhost/concert-booking/webhook.php');

// Commission percentage (10%)
define('PLATFORM_COMMISSION_PERCENT', 10);
?>