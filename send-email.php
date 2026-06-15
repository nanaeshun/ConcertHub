<?php
// Simple SMTP email sender using PHPMailer (download PHPMailer first)
// Or for quick test, use this simple SMTP via native PHP (not recommended for large scale)

function sendVerificationEmail($to, $name, $link) {
    $subject = "Verify Your Email - ConcertHub";
    $message = "Hello $name,\n\nPlease verify your email by clicking:\n$link\n\nThis link expires in 24 hours.\n\nThank you!";
    $headers = "From: noreply@concerthub.com\r\n";
    
    // Try mail() first
    if (mail($to, $subject, $message, $headers)) {
        return true;
    }
    
    // If mail() fails, log error (you'll see in error log)
    error_log("Failed to send email to $to");
    return false;
}
?>