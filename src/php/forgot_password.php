<?php
require_once 'email_config.php';
require_once 'config.php';

// Set to false to only send codes via email
define('ALWAYS_SHOW_CODE', false);

// Function to send email using PHPMailer
function send_email($to, $subject, $message) {
    try {
        // Log the email attempt with more details
        error_log("Attempting to send email to: $to");
        error_log("SMTP Settings - Server: " . SMTP_HOST . ", Port: " . SMTP_PORT . ", Username: " . SMTP_USERNAME);
        
        // Check if PHPMailer files exist, if not create directory and download them
        $phpmailer_dir = __DIR__ . '/phpmailer';
        if (!file_exists($phpmailer_dir)) {
            mkdir($phpmailer_dir, 0777, true);
        }

        $files = [
            'Exception.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/Exception.php',
            'PHPMailer.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/PHPMailer.php',
            'SMTP.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/SMTP.php'
        ];

        foreach ($files as $file => $url) {
            if (!file_exists($phpmailer_dir . '/' . $file)) {
                file_put_contents($phpmailer_dir . '/' . $file, file_get_contents($url));
            }
        }

        // Include PHPMailer files
        require_once $phpmailer_dir . '/Exception.php';
        require_once $phpmailer_dir . '/PHPMailer.php';
        require_once $phpmailer_dir . '/SMTP.php';

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Server settings
        $mail->SMTPDebug = SMTP_DEBUG;
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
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
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;

        // Send email
        if ($mail->send()) {
            error_log("Email sent successfully to: $to");
            return true;
        } else {
            error_log("Failed to send email. Error: " . $mail->ErrorInfo);
            return false;
        }
    } catch (Exception $e) {
        error_log("Email sending error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return false;
    }
}

// Handle the request for verification code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_code'])) {
    $email = sanitizeInput($_POST['email']);
    
    // Check if email exists in the database
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        // Email exists, generate random 6-digit code
        $verification_code = sprintf("%06d", mt_rand(100000, 999999));
        
        // Store the code in the database with expiration time (1 hour)
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        try {
            // Check if the password_resets table exists, if not create it
            $conn->exec("
                CREATE TABLE IF NOT EXISTS password_resets (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    email VARCHAR(100) NOT NULL,
                    token VARCHAR(100) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    expires_at TIMESTAMP NULL,
                    INDEX (email)
                )
            ");
            
            // Check if a reset entry already exists for this email
            $checkStmt = $conn->prepare("SELECT id FROM password_resets WHERE email = :email");
            $checkStmt->bindParam(':email', $email);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                // Update existing entry
                $updateStmt = $conn->prepare("UPDATE password_resets SET token = :token, expires_at = :expires_at WHERE email = :email");
                $updateStmt->bindParam(':token', $verification_code);
                $updateStmt->bindParam(':expires_at', $expiry);
                $updateStmt->bindParam(':email', $email);
                $updateStmt->execute();
            } else {
                // Create new entry
                $insertStmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (:email, :token, :expires_at)");
                $insertStmt->bindParam(':email', $email);
                $insertStmt->bindParam(':token', $verification_code);
                $insertStmt->bindParam(':expires_at', $expiry);
                $insertStmt->execute();
            }
            
            // Send email with verification code
            $subject = "Password Reset Verification Code";
            $message = "Your password reset verification code is: $verification_code\n\n";
            $message .= "This code will expire in 1 hour.\n\n";
            $message .= "If you did not request a password reset, please ignore this email.";
            
            if (send_email($email, $subject, $message)) {
                // Email sent successfully
                header("Location: ../../forgot_password.html?email=" . urlencode($email) . "&step=reset&status=sent");
                exit;
            } else {
                // Email sending failed
                header("Location: ../../forgot_password.html?error=" . urlencode("Failed to send verification code. Please try again."));
                exit;
            }
        } catch (PDOException $e) {
            // Log the error
            error_log("Database error: " . $e->getMessage());
            header("Location: ../../forgot_password.html?error=" . urlencode("An error occurred. Please try again later."));
            exit;
        }
    } else {
        // Email not found
        header("Location: ../../forgot_password.html?error=" . urlencode("No account found with this email address."));
        exit;
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $email = sanitizeInput($_POST['email']);
    $code = sanitizeInput($_POST['code']);
    // Trim whitespace from the code to ensure no extra spaces
    $code = trim($code);
    $new_password = $_POST['new_password'];
    
    try {
        // Log the verification attempt for debugging
        error_log("Password reset attempt: Email: $email, Code: $code");
        
        // First check if there's any record for this email
        $checkStmt = $conn->prepare("SELECT * FROM password_resets WHERE email = :email");
        $checkStmt->bindParam(':email', $email);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() === 0) {
            // No reset record found for this email
            error_log("No reset record found for email: $email");
            header("Location: ../../forgot_password.html?email=" . urlencode($email) . "&step=reset&error=" . urlencode("No reset request found. Please request a new verification code."));
            exit;
        }
        
        // Get the stored token to compare
        $resetRecord = $checkStmt->fetch(PDO::FETCH_ASSOC);
        $storedToken = $resetRecord['token'];
        $expiryTime = $resetRecord['expires_at'];
        
        error_log("Stored token: $storedToken, Expiry: $expiryTime, Current time: " . date('Y-m-d H:i:s'));
        
        // Check if token matches exactly (no case sensitivity issues since it's numeric)
        if ($code === $storedToken) {
            // Now check if it's expired
            $now = new DateTime();
            $expiry = new DateTime($expiryTime);
            
            if ($now > $expiry) {
                // Token is expired
                error_log("Token expired. Expiry: $expiryTime, Current: " . $now->format('Y-m-d H:i:s'));
                header("Location: ../../forgot_password.html?email=" . urlencode($email) . "&step=reset&error=" . urlencode("Verification code has expired. Please request a new one."));
                exit;
            }
            
            // Code is valid and not expired, update the password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $updateStmt = $conn->prepare("UPDATE users SET password = :password WHERE email = :email");
            $updateStmt->bindParam(':password', $hashed_password);
            $updateStmt->bindParam(':email', $email);
            
            if ($updateStmt->execute()) {
                // Delete the used reset token
                $deleteStmt = $conn->prepare("DELETE FROM password_resets WHERE email = :email");
                $deleteStmt->bindParam(':email', $email);
                $deleteStmt->execute();
                
                // Password updated successfully
                header("Location: ../../index.html?status=reset_success");
                exit;
            } else {
                // Database error
                error_log("Failed to update password for email: $email");
                header("Location: ../../forgot_password.html?email=" . urlencode($email) . "&step=reset&error=" . urlencode("Failed to update password. Please try again."));
                exit;
            }
        } else {
            // Invalid code - log the values for debugging
            error_log("Code mismatch. User entered: '$code', Stored: '$storedToken'");
            header("Location: ../../forgot_password.html?email=" . urlencode($email) . "&step=reset&error=" . urlencode("Invalid verification code. Please check and try again."));
            exit;
        }
    } catch (PDOException $e) {
        // Log the error
        error_log("Database error in password reset: " . $e->getMessage());
        header("Location: ../../forgot_password.html?error=" . urlencode("An error occurred. Please try again later."));
        exit;
    } catch (Exception $e) {
        // Log any other errors
        error_log("General error in password reset: " . $e->getMessage());
        header("Location: ../../forgot_password.html?error=" . urlencode("An error occurred. Please try again later."));
        exit;
    }
}

// Default redirect if accessed directly
header("Location: ../../forgot_password.html");
exit;
?> 