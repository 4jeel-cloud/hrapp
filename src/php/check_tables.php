<?php
require_once 'config.php';

try {
    $conn = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check user_profiles table structure
    $stmt = $conn->query("DESCRIBE user_profiles");
    echo "user_profiles table structure:\n";
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }

    echo "\n";

    // Check users table structure
    $stmt = $conn->query("DESCRIBE users");
    echo "users table structure:\n";
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 