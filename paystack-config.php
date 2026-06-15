<?php
// Paystack configuration – load from environment ONLY
define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY'));
define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY'));
define('PAYSTACK_CALLBACK_URL', getenv('PAYSTACK_CALLBACK_URL') ?: 'http://localhost/concert-booking/payment-callback.php');
define('PAYSTACK_WEBHOOK_URL', getenv('PAYSTACK_WEBHOOK_URL') ?: 'http://localhost/concert-booking/webhook.php');

// Commission percentage (10%)
define('PLATFORM_COMMISSION_PERCENT', 10);
?>