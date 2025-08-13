<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'email_config.php';

// Test email settings
echo "<h2>Email Configuration Test</h2>";
echo "<pre>";

// Display current settings
echo "SMTP Settings:\n";
echo "Server: " . SMTP_SERVER . "\n";
echo "Port: " . SMTP_PORT . "\n";
echo "Username: " . SMTP_USERNAME . "\n";
echo "Debug Level: " . SMTP_DEBUG . "\n\n";

// Test PHPMailer installation
$phpmailer_dir = __DIR__ . '/phpmailer';
echo "PHPMailer Directory: " . $phpmailer_dir . "\n";
echo "PHPMailer Files Present:\n";
$files = ['Exception.php', 'PHPMailer.php', 'SMTP.php'];
foreach ($files as $file) {
    echo $file . ": " . (file_exists($phpmailer_dir . '/' . $file) ? "Yes" : "No") . "\n";
}
echo "\n";

// Try to send a test email
try {
    require_once $phpmailer_dir . '/Exception.php';
    require_once $phpmailer_dir . '/PHPMailer.php';
    require_once $phpmailer_dir . '/SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    // Server settings
    $mail->SMTPDebug = SMTP_DEBUG;
    $mail->isSMTP();
    $mail->Host = SMTP_SERVER;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    $mail->Timeout = SMTP_TIMEOUT;
    $mail->SMTPKeepAlive = SMTP_KEEPALIVE;

    // SSL Options
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => SMTP_VERIFY_PEER,
            'verify_peer_name' => SMTP_VERIFY_PEER_NAME,
            'allow_self_signed' => SMTP_ALLOW_SELF_SIGNED
        )
    );

    // Recipients
    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
    $mail->addAddress(SMTP_USERNAME); // Send to self for testing

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Test Email from HR System';
    $mail->Body = 'This is a test email to verify SMTP configuration.';

    echo "Attempting to send test email...\n";
    
    if ($mail->send()) {
        echo "Test email sent successfully!\n";
    } else {
        echo "Failed to send test email.\n";
        echo "Error: " . $mail->ErrorInfo . "\n";
    }
} catch (Exception $e) {
    echo "Exception occurred:\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "</pre>";
?> 