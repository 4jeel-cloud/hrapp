<?php
require_once 'config.php';

try {
    // Create connection using PDO
    $conn = new PDO("mysql:host=localhost;dbname=hr_management", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // SQL to remove columns
    $sql = "ALTER TABLE user_profiles 
            DROP COLUMN IF EXISTS skills,
            DROP COLUMN IF EXISTS date_of_birth,
            DROP COLUMN IF EXISTS experience";

    // Execute query
    $conn->exec($sql);
    echo "Columns (skills, date_of_birth, experience) successfully removed from user_profiles table";

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?> 