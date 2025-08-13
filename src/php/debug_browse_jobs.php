<?php
require_once 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Debug Information for Browse Jobs</h2>";

// 1. Check database connection
echo "<h3>1. Database Connection</h3>";
if ($conn) {
    echo "✅ Database connection successful<br>";
} else {
    echo "❌ Database connection failed<br>";
    die();
}

// 2. Check if job_postings table exists
echo "<h3>2. Table Check</h3>";
try {
    $tableCheck = $conn->query("SHOW TABLES LIKE 'job_postings'");
    if ($tableCheck->rowCount() > 0) {
        echo "✅ job_postings table exists<br>";
    } else {
        echo "❌ job_postings table does not exist<br>";
        // Create table if it doesn't exist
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
        
        $conn->exec($createTable);
        echo "✅ Created job_postings table<br>";
    }
} catch (PDOException $e) {
    echo "❌ Error checking table: " . $e->getMessage() . "<br>";
}

// 3. Check if there are any jobs
echo "<h3>3. Job Data Check</h3>";
try {
    $checkJobs = $conn->query("SELECT COUNT(*) as count FROM job_postings");
    $row = $checkJobs->fetch(PDO::FETCH_ASSOC);
    echo "Number of jobs in database: " . $row['count'] . "<br>";

    if ($row['count'] == 0) {
        echo "⚠️ No jobs found. Inserting sample data...<br>";
        
        // Insert sample jobs
        $sampleJobs = [
            [
                'title' => 'Senior Software Engineer',
                'department' => 'IT',
                'location' => 'Remote',
                'description' => 'Looking for an experienced software engineer to join our team.',
                'requirements' => '5+ years of experience, PHP, MySQL, JavaScript',
                'status' => 'open'
            ],
            [
                'title' => 'HR Manager',
                'department' => 'HR',
                'location' => 'New York',
                'description' => 'Seeking an HR manager to oversee our HR operations.',
                'requirements' => 'Bachelor\'s degree, 3+ years HR experience',
                'status' => 'open'
            ]
        ];
        
        $stmt = $conn->prepare("INSERT INTO job_postings (title, department, location, description, requirements, status) VALUES (:title, :department, :location, :description, :requirements, :status)");
        
        foreach ($sampleJobs as $job) {
            $stmt->execute($job);
            echo "✅ Inserted job: " . $job['title'] . "<br>";
        }
    }
} catch (PDOException $e) {
    echo "❌ Error checking jobs: " . $e->getMessage() . "<br>";
}

// 4. Test the exact query used in browse_jobs.php
echo "<h3>4. Testing Browse Jobs Query</h3>";
try {
    $testQuery = $conn->query("SELECT * FROM job_postings WHERE status = 'open' ORDER BY created_at DESC");
    $testJobs = $testQuery->fetchAll(PDO::FETCH_ASSOC);
    echo "Number of open jobs found: " . count($testJobs) . "<br>";
    
    if (count($testJobs) > 0) {
        echo "<h4>Open Jobs:</h4>";
        foreach ($testJobs as $job) {
            echo "<div style='border:1px solid #ccc; padding:10px; margin:10px;'>";
            echo "<h4>" . htmlspecialchars($job['title']) . "</h4>";
            echo "<p>Department: " . htmlspecialchars($job['department']) . "</p>";
            echo "<p>Status: " . htmlspecialchars($job['status']) . "</p>";
            echo "</div>";
        }
    } else {
        echo "⚠️ No open jobs found in the database.<br>";
    }
} catch (PDOException $e) {
    echo "❌ Error testing query: " . $e->getMessage() . "<br>";
}

// 5. Check session and user authentication
echo "<h3>5. Session and Authentication Check</h3>";
if (isset($_SESSION['user_id'])) {
    echo "✅ User is logged in (User ID: " . $_SESSION['user_id'] . ")<br>";
} else {
    echo "❌ User is not logged in<br>";
}

if (isset($_SESSION['is_admin'])) {
    echo "User is " . ($_SESSION['is_admin'] ? "an admin" : "a candidate") . "<br>";
} else {
    echo "❌ User role not set<br>";
}

// 6. Check file permissions
echo "<h3>6. File Permissions Check</h3>";
$filesToCheck = [
    'src/php/candidate/browse_jobs.php',
    'src/php/config.php',
    'src/php/includes/navbar.php',
    'src/php/includes/footer.php'
];

foreach ($filesToCheck as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
        echo "Permissions: " . substr(sprintf('%o', fileperms($file)), -4) . "<br>";
    } else {
        echo "❌ $file does not exist<br>";
    }
}

// 7. Check CSS file
echo "<h3>7. CSS File Check</h3>";
$cssFile = 'src/css/candidate-style.css';
if (file_exists($cssFile)) {
    echo "✅ $cssFile exists<br>";
} else {
    echo "❌ $cssFile does not exist<br>";
}
?> 