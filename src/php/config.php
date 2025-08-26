<?php
// Include email configuration
require_once 'email_config.php';

// Database Configuration
$host = "localhost";
$dbname = "hr_management";
$username = "root";
$password = "";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    // Set the PDO error mode to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    die();
}

// Session start
session_start();

// Use email configuration constants
if (!defined('ADMIN_EMAIL')) {
    define('ADMIN_EMAIL', SMTP_FROM_EMAIL);
}
if (!defined('ADMIN_NAME')) {
    define('ADMIN_NAME', SMTP_FROM_NAME);
}

// Utility Functions
function redirectTo($location) {
    header("Location: $location");
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function checkAdminPrivileges() {
    if (!isLoggedIn()) {
        redirectTo('../../login.html');
    }
    
    if (!isAdmin()) {
        redirectTo('../candidate/dashboard.php');
    }
}

function checkCandidatePrivileges() {
    if (!isLoggedIn()) {
        redirectTo('../../login.html');
    }
    
    if (isAdmin()) {
        redirectTo('../admin/dashboard.php');
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?> 