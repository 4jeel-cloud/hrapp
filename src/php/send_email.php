<?php
// Include email configuration
require_once 'email_config.php';

// Include PHPMailer files
$phpmailerPath = __DIR__ . '/phpmailer';
if (!file_exists($phpmailerPath)) {
    // Create directory if it doesn't exist
    mkdir($phpmailerPath, 0755, true);
    
    // Download PHPMailer files if they don't exist
    $files = [
        'Exception.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/Exception.php',
        'PHPMailer.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/PHPMailer.php',
        'SMTP.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/SMTP.php'
    ];
    
    foreach ($files as $file => $url) {
        if (!file_exists($phpmailerPath . '/' . $file)) {
            $content = file_get_contents($url);
            if ($content !== false) {
                file_put_contents($phpmailerPath . '/' . $file, $content);
            }
        }
    }
}

require_once $phpmailerPath . '/Exception.php';
require_once $phpmailerPath . '/PHPMailer.php';
require_once $phpmailerPath . '/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Send a welcome email to a new user
 * 
 * @param string $email The recipient's email address
 * @param string $fullname The recipient's full name
 * @param string $username The recipient's username
 * @param bool $is_admin Whether the user is an admin
 * @return bool True if email was sent successfully, false otherwise
 */
function sendWelcomeEmail($email, $fullname, $username, $is_admin) {
    $subject = "Welcome to HRFlow - Your Account Has Been Created";
    
    // Create a professional HTML email
    $htmlMessage = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Welcome to HRFlow</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                line-height: 1.6;
                color: #333;
                max-width: 600px;
                margin: 0 auto;
                padding: 20px;
            }
            .header {
                background-color: #0056b3;
                color: white;
                padding: 20px;
                text-align: center;
                border-radius: 5px 5px 0 0;
            }
            .content {
                padding: 20px;
                background-color: #f9f9f9;
                border: 1px solid #ddd;
                border-radius: 0 0 5px 5px;
            }
            .footer {
                text-align: center;
                margin-top: 20px;
                font-size: 12px;
                color: #777;
            }
            .button {
                display: inline-block;
                background-color: #0056b3;
                color: white;
                padding: 10px 20px;
                text-decoration: none;
                border-radius: 5px;
                margin: 20px 0;
            }
            .highlight {
                color: #0056b3;
                font-weight: bold;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Welcome to HRFlow</h1>
        </div>
        <div class="content">
            <p>Dear <span class="highlight">' . htmlspecialchars($fullname) . '</span>,</p>
            
            <p>Thank you for creating an account with HRFlow! We are excited to have you on board.</p>
            
            <p>Your account has been successfully created with the following details:</p>
            <ul>
                <li><strong>Username:</strong> ' . htmlspecialchars($username) . '</li>
                <li><strong>Email:</strong> ' . htmlspecialchars($email) . '</li>
            </ul>
            
            <p>You can now log in to your account and start exploring our platform.</p>
            
            <div style="text-align: center;">
                <a href="http://localhost/hrapp/index.html" class="button">Log In to Your Account</a>
            </div>
            
            <p>If you have any questions or need assistance, please don\'t hesitate to contact our support team.</p>
            
            <p>Best regards,<br>The HRFlow Team</p>
        </div>
        <div class="footer">
            <p>This is an automated message, please do not reply to this email.</p>
            <p>&copy; ' . date('Y') . ' HRFlow. All rights reserved.</p>
        </div>
    </body>
    </html>';
    
    // Create a plain text version for email clients that don't support HTML
    $textMessage = "
    Welcome to HRFlow!
    
    Dear $fullname,
    
    Thank you for creating an account with HRFlow! We are excited to have you on board.
    
    Your account has been successfully created with the following details:
    - Username: $username
    - Email: $email
    
    You can now log in to your account and start exploring our platform.
    
    If you have any questions or need assistance, please don't hesitate to contact our support team.
    
    Best regards,
    The HRFlow Team
    
    This is an automated message, please do not reply to this email.
    © " . date('Y') . " HRFlow. All rights reserved.";
    
    // Send the email
    return send_email($email, $subject, $htmlMessage, $textMessage);
}

/**
 * Send an email using PHPMailer
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $htmlMessage HTML version of the email
 * @param string $textMessage Plain text version of the email
 * @return bool True if email was sent successfully, false otherwise
 */
function send_email($to, $subject, $htmlMessage, $textMessage = '') {
    // Validate email address
    if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log("Invalid email address: " . $to);
        return false;
    }

    // Log email attempt
    error_log("Attempting to send email to: " . $to);
    error_log("Subject: " . $subject);

    try {
        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->SMTPDebug = SMTP_DEBUG;
        
        // Enable SSL verification if needed
        if (SMTP_VERIFY_PEER) {
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false
                ]
            ];
        }

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlMessage;
        $mail->AltBody = $textMessage;

        // Capture debug output if debug is enabled
        if (SMTP_DEBUG > 0) {
            ob_start();
            $mail->send();
            $debugOutput = ob_get_clean();
            error_log("SMTP Debug Output:\n" . $debugOutput);
        } else {
            $mail->send();
        }

        error_log("Email sent successfully to: " . $to);
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed to " . $to . ": " . $e->getMessage());
        error_log("Full error details: " . $e->getTraceAsString());
        return false;
    }
}
?> 