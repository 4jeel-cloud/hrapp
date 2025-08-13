<?php
require_once 'config.php';

// Debug: Check database connection
error_log("Checking database connection...");
if (!$conn) {
    die("Database connection failed. Please check your config.php file.");
}
error_log("Database connection successful.");

try {
    // Check if table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'job_postings'");
    if ($tableCheck->rowCount() == 0) {
        error_log("Job postings table does not exist. Creating table...");
        
        // Read the SQL file
        $sqlFile = __DIR__ . '/sql/job_postings.sql';
        if (!file_exists($sqlFile)) {
            die("SQL file not found at: " . $sqlFile);
        }
        
        $sql = file_get_contents($sqlFile);
        if ($sql === false) {
            die("Failed to read SQL file");
        }
        
        // Split the SQL file into individual queries
        $queries = explode(';', $sql);
        
        // Execute each query
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                error_log("Executing query: " . substr($query, 0, 50) . "...");
                $result = $conn->exec($query);
                if ($result === false) {
                    $error = $conn->errorInfo();
                    error_log("Error executing query: " . $error[2]);
                }
            }
        }
        
        error_log("Job postings table created successfully!");
    } else {
        error_log("Job postings table already exists.");
    }
    
    // Verify data exists
    $checkData = $conn->query("SELECT COUNT(*) as count FROM job_postings");
    $row = $checkData->fetch(PDO::FETCH_ASSOC);
    error_log("Number of jobs in database: " . $row['count']);
    
    if ($row['count'] == 0) {
        error_log("No jobs found. Inserting sample data...");
        // Insert sample data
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
            error_log("Inserted job: " . $job['title']);
        }
    }
    
    echo "Setup completed successfully!<br>";
    echo "<a href='candidate/browse_jobs.php'>Go to Browse Jobs</a>";
    
} catch(PDOException $e) {
    error_log("Error: " . $e->getMessage());
    error_log("Error code: " . $e->getCode());
    error_log("File: " . $e->getFile());
    error_log("Line: " . $e->getLine());
    die("Error: " . $e->getMessage());
}
?> 