<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Test</h2>";

try {
    // Database configuration
    $host = "localhost";
    $username = "root";
    $password = "";
    $dbname = "hr_management";

    // Test connection
    echo "Testing database connection...<br>";
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database successfully<br>";

    // Test if table exists
    echo "Checking if job_postings table exists...<br>";
    $result = $pdo->query("SHOW TABLES LIKE 'job_postings'");
    if ($result->rowCount() > 0) {
        echo "✅ job_postings table exists<br>";
        
        // Count rows in table
        $count = $pdo->query("SELECT COUNT(*) as count FROM job_postings")->fetch(PDO::FETCH_ASSOC);
        echo "Number of jobs in table: " . $count['count'] . "<br>";
        
        // Show all jobs
        echo "<h3>Current Jobs:</h3>";
        $jobs = $pdo->query("SELECT * FROM job_postings")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($jobs as $job) {
            echo "<div style='border:1px solid #ccc; padding:10px; margin:10px;'>";
            echo "Title: " . htmlspecialchars($job['title']) . "<br>";
            echo "Department: " . htmlspecialchars($job['department']) . "<br>";
            echo "Status: " . htmlspecialchars($job['status']) . "<br>";
            echo "</div>";
        }
    } else {
        echo "❌ job_postings table does not exist<br>";
        
        // Create table
        echo "Creating job_postings table...<br>";
        $createTable = "CREATE TABLE IF NOT EXISTS `job_postings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `title` varchar(255) NOT NULL,
            `department` varchar(100) NOT NULL,
            `location` varchar(255) NOT NULL,
            `description` text NOT NULL,
            `requirements` text NOT NULL,
            `status` enum('open','closed') NOT NULL DEFAULT 'open',
            `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
            `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $pdo->exec($createTable);
        echo "✅ Created job_postings table<br>";
        
        // Insert sample data
        echo "Inserting sample jobs...<br>";
        $sampleJobs = [
            [
                'title' => 'Senior Software Engineer',
                'department' => 'IT',
                'location' => 'Remote',
                'description' => 'Looking for an experienced software engineer.',
                'requirements' => '5+ years experience',
                'status' => 'open'
            ],
            [
                'title' => 'HR Manager',
                'department' => 'HR',
                'location' => 'New York',
                'description' => 'Seeking an HR manager.',
                'requirements' => 'Bachelor\'s degree',
                'status' => 'open'
            ]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO job_postings (title, department, location, description, requirements, status) VALUES (:title, :department, :location, :description, :requirements, :status)");
        
        foreach ($sampleJobs as $job) {
            $stmt->execute($job);
            echo "✅ Inserted: " . $job['title'] . "<br>";
        }
    }
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    
    // Try to create database if it doesn't exist
    if ($e->getCode() == 1049) { // Database doesn't exist
        echo "Database doesn't exist. Creating it...<br>";
        try {
            $pdo = new PDO("mysql:host=$host", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec("CREATE DATABASE `$dbname`");
            echo "✅ Created database successfully<br>";
            echo "<p>Please refresh this page to continue setup.</p>";
        } catch(PDOException $e) {
            echo "❌ Failed to create database: " . $e->getMessage() . "<br>";
        }
    }
}
?> 