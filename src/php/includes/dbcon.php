<?php
// Prevent direct access
if (!defined('INCLUDED')) {
    die('Direct access not permitted');
}

// Check if session is not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection parameters
$host = "localhost";
$dbname = "hr_management";
$username = "root";
$password = "";

// Create connection using mysqli
$connection = new mysqli($host, $username, $password, $dbname);

// Check connection
if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

// Set charset to ensure proper handling of special characters
$connection->set_charset("utf8mb4");

// Create connection using PDO for files that use PDO
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    // Set the PDO error mode to exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?> 