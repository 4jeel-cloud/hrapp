<?php
// Public configuration for demo version - no authentication required
// This file handles database connections with graceful fallbacks for GitHub hosting

// Database Configuration
$host = "localhost";
$dbname = "hr_management";
$username = "root";
$password = "";

// Global variables for database and fallback state
$conn = null;
$use_sample_data = false;

// Try to connect to database, fall back to sample data if unavailable
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Test the connection with a simple query
    $test_stmt = $conn->prepare("SELECT 1");
    $test_stmt->execute();
    
} catch(PDOException $e) {
    // Database unavailable - will use sample data
    $conn = null;
    $use_sample_data = true;
    error_log("Database connection failed, using sample data: " . $e->getMessage());
}

// Function to check if database is available
function isDatabaseAvailable() {
    global $conn;
    return $conn !== null;
}

// Function to get database connection
function getConnection() {
    global $conn;
    return $conn;
}

// Function to check if we should use sample data
function useSampleData() {
    global $use_sample_data;
    return $use_sample_data;
}

// Utility function for safe HTML output
function sanitizeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Function to format dates consistently
function formatDate($date) {
    if (empty($date)) return 'N/A';
    return date('M d, Y', strtotime($date));
}
?>