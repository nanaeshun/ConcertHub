<?php
function sendVerificationEmail($to, $name, $link) {
    // Try PHPMailer if available (recommended)
    if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
        require_once __DIR__ . '/../vendor/autoload.php';
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = getenv('SMTP_USERNAME') ?: '';
            $mail->Password   = getenv('SMTP_PASSWORD') ?: '';
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            
            $mail->setFrom('noreply@concerthub.com', 'ConcertHub');
            $mail->addAddress($to, $name);
            $mail->Subject = 'Verify Your Email - ConcertHub';
            $mail->Body    = "Hello $name,\n\nPlease verify your email by clicking:\n$link\n\nThis link expires in 24 hours.\n\nThank you!";
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("PHPMailer failed: " . $mail->ErrorInfo);
            // Fallback to mail()
        }
    }
    
    // Fallback to mail() function (no secrets)
    $subject = "Verify Your Email - ConcertHub";
    $message = "Hello $name,\n\nPlease verify your email by clicking:\n$link\n\nThis link expires in 24 hours.\n\nThank you!";
    $headers = "From: noreply@concerthub.com\r\n" .
               "Reply-To: noreply@concerthub.com\r\n" .
               "X-Mailer: PHP/" . phpversion();
    
    return mail($to, $subject, $message, $headers);
}
?>