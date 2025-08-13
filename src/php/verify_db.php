<?php
require_once 'config.php';

// Test database connection
echo "<h2>Database Connection Test</h2>";
if (!$conn) {
    die("Database connection failed");
}
echo "Database connection successful<br>";

// Test if table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'job_postings'");
if ($tableCheck->rowCount() == 0) {
    echo "Job postings table does not exist. Creating it...<br>";
    
    // Create table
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
    echo "Table created successfully<br>";
} else {
    echo "Job postings table exists<br>";
}

// Check if there are any jobs
$checkJobs = $conn->query("SELECT COUNT(*) as count FROM job_postings");
$row = $checkJobs->fetch(PDO::FETCH_ASSOC);
echo "Number of jobs in database: " . $row['count'] . "<br>";

if ($row['count'] == 0) {
    echo "No jobs found. Inserting sample data...<br>";
    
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
        ],
        [
            'title' => 'Financial Analyst',
            'department' => 'Finance',
            'location' => 'Chicago',
            'description' => 'Join our finance team as a financial analyst.',
            'requirements' => 'Bachelor\'s in Finance, 2+ years experience',
            'status' => 'open'
        ]
    ];
    
    $stmt = $conn->prepare("INSERT INTO job_postings (title, department, location, description, requirements, status) VALUES (:title, :department, :location, :description, :requirements, :status)");
    
    foreach ($sampleJobs as $job) {
        $stmt->execute($job);
        echo "Inserted job: " . $job['title'] . "<br>";
    }
}

// Display all jobs
echo "<h2>Current Jobs in Database</h2>";
$jobs = $conn->query("SELECT * FROM job_postings");
while ($job = $jobs->fetch(PDO::FETCH_ASSOC)) {
    echo "<div style='border:1px solid #ccc; padding:10px; margin:10px;'>";
    echo "<h3>" . htmlspecialchars($job['title']) . "</h3>";
    echo "<p>Department: " . htmlspecialchars($job['department']) . "</p>";
    echo "<p>Location: " . htmlspecialchars($job['location']) . "</p>";
    echo "<p>Status: " . htmlspecialchars($job['status']) . "</p>";
    echo "</div>";
}

// Test the exact query used in browse_jobs.php
echo "<h2>Testing Browse Jobs Query</h2>";
$testQuery = $conn->query("SELECT * FROM job_postings WHERE status = 'open' ORDER BY created_at DESC");
$testJobs = $testQuery->fetchAll(PDO::FETCH_ASSOC);
echo "Number of open jobs found: " . count($testJobs) . "<br>";

if (count($testJobs) > 0) {
    echo "<h3>Open Jobs:</h3>";
    foreach ($testJobs as $job) {
        echo "<div style='border:1px solid #ccc; padding:10px; margin:10px;'>";
        echo "<h4>" . htmlspecialchars($job['title']) . "</h4>";
        echo "<p>Department: " . htmlspecialchars($job['department']) . "</p>";
        echo "<p>Status: " . htmlspecialchars($job['status']) . "</p>";
        echo "</div>";
    }
} else {
    echo "No open jobs found in the database.";
}
?> 