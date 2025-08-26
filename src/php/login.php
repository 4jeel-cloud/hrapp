<?php
session_start();
// Include email configuration
require_once 'email_config.php';
require_once 'config.php';

// Use email configuration constants
define('ADMIN_EMAIL', SMTP_FROM_EMAIL);
define('ADMIN_NAME', SMTP_FROM_NAME);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $user_type = sanitizeInput($_POST['user_type']); // Get the selected user type
    
    if (empty($email) || empty($password)) {
        // Redirect with error about missing fields
        header("Location: ../../login.html?error=" . urlencode("Email and password are required"));
        exit;
    }
    
    try {
        // Prepare a statement
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        // Get the user
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            // Check if the user type matches
            $is_admin = $user['is_admin'] == 1;
            $requested_admin = ($user_type == 'admin');
            
            // If user selected admin but account is not admin, or vice versa
            if ($is_admin != $requested_admin) {
                header("Location: ../../login.html?error=" . urlencode("Invalid login for selected account type"));
                exit;
            }
            
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['is_admin'] = $is_admin;
            
            // Redirect based on user role
            if ($_SESSION['is_admin']) {
                redirectTo('admin/dashboard.php');
            } else {
                redirectTo('candidate/dashboard.php');
            }
        } else {
            // Login failed - redirect with error message
            header("Location: ../../login.html?error=" . urlencode("Invalid email or password"));
            exit;
        }
    } catch(PDOException $e) {
        // Database error - redirect with generic error message
        error_log("Login error: " . $e->getMessage());
        header("Location: ../../login.html?error=" . urlencode("An error occurred. Please try again."));
        exit;
    }
} else {
    // If not a POST request, redirect to login page
    redirectTo('../../login.html');
}
?> 