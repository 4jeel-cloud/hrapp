<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = sanitizeInput($_POST['fullname']);
    $email = sanitizeInput($_POST['email']);
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    
    // Validate required fields
    if (empty($fullname) || empty($email) || empty($username) || empty($password)) {
        echo "All fields are required!";
        exit;
    }
    
    // Validate passwords match
    if ($password !== $confirm_password) {
        echo "Passwords do not match!";
        exit;
    }
    
    // Validate admin code if admin registration
    if ($is_admin && (!isset($_POST['admin_code']) || $_POST['admin_code'] !== 'ADMIN123')) {
        echo "Invalid admin access code!";
        exit;
    }
    
    try {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if ($stmt->fetchColumn() > 0) {
            echo "Username already exists. Please choose a different one.";
            header("refresh:2;url=../../signup.html");
            exit;
        }
        
        // Check if email already exists
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->fetchColumn() > 0) {
            echo "Email already registered. Please use a different one.";
            header("refresh:2;url=../../signup.html");
            exit;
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
        
        echo "Registration successful! Redirecting to login page...";
        header("refresh:2;url=../../index.html");
        
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
} else {
    // If not a POST request, redirect to signup page
    redirectTo('../../signup.html');
}
?> 