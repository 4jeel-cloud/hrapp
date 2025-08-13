<?php
// Include email configuration
require_once 'email_config.php';
require_once 'config.php';
require_once 'send_email.php';

// Use email configuration constants
defineIfNotDefined('ADMIN_EMAIL', SMTP_FROM_EMAIL);
defineIfNotDefined('ADMIN_NAME', SMTP_FROM_NAME);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = sanitizeInput($_POST['fullname']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    $admin_code = isset($_POST['admin_code']) ? $_POST['admin_code'] : '';
    
    // Validate required fields
    if (empty($fullname) || empty($email) || empty($password)) {
        echo "All fields are required!";
        exit;
    }
    
    // Generate a username from email (before @ symbol)
    $username = strtolower(explode('@', $email)[0]);
    
    // Validate admin code if admin registration - case insensitive check
    if ($is_admin) {
        if (strtolower($admin_code) !== strtolower(ADMIN_ACCESS_CODE)) {
            echo "Invalid admin access code!";
            header("refresh:2;url=../../signup.html?error=invalid_admin_code");
            exit;
        }
    }
    
    try {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->fetchColumn() > 0) {
            echo "Email already registered. Please use a different one.";
            header("refresh:2;url=../../signup.html?error=email_exists");
            exit;
        }
        
        // Check if username exists and make it unique if needed
        $baseUsername = $username;
        $counter = 1;
        
        while (true) {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->fetchColumn() == 0) {
                break; // Username is unique
            }
            
            // Username exists, add counter to make it unique
            $username = $baseUsername . $counter;
            $counter++;
        }
        
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Prepare SQL and bind parameters
        $stmt = $conn->prepare("INSERT INTO users (fullname, email, username, password, is_admin, created_at) 
                                VALUES (:fullname, :email, :username, :password, :is_admin, NOW())");
        
        $stmt->bindParam(':fullname', $fullname);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':is_admin', $is_admin);
        
        // Execute the query
        $stmt->execute();
        
        // Get the user ID
        $user_id = $conn->lastInsertId();
        
        // Create user profile
        try {
            // Create user_profiles table if it doesn't exist
            $conn->exec("CREATE TABLE IF NOT EXISTS user_profiles (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                phone VARCHAR(20),
                address TEXT,
                education TEXT,
                resume_path VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )");

            // Create profile for the new user
            $stmt = $conn->prepare("INSERT INTO user_profiles (user_id) VALUES (:user_id)");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
        } catch(PDOException $e) {
            // Log the error but continue with registration
            error_log("Profile creation failed: " . $e->getMessage());
        }
        
        // Try to send welcome email
        $email_sent = false;
        $email_error = '';
        
        try {
            // Start output buffering to prevent any output before redirect
            ob_start();
            
            // Attempt to send welcome email
            $email_sent = sendWelcomeEmail($email, $fullname, $username, $is_admin);
            
            // Clear the output buffer
            ob_end_clean();
        } catch (Exception $e) {
            // Clear the output buffer
            ob_end_clean();
            
            // Log the error but continue with registration
            $email_error = $e->getMessage();
            error_log("Email sending failed: " . $email_error);
        }
        
        // Redirect to signup page with success status
        // Include email status in the redirect
        $redirect_url = "../../signup.html?status=registered";
        if (!$email_sent) {
            $redirect_url .= "&email_failed=1";
        }
        
        header("Location: " . $redirect_url);
        exit;
        
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
        header("refresh:2;url=../../signup.html?error=registration_failed");
        exit;
    }
} else {
    // If not a POST request, redirect to signup page
    redirectTo('../../signup.html');
}
?> 