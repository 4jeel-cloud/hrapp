<?php
require_once '../config.php';
// Define INCLUDED constant to allow inclusion of dbcon.php
define('INCLUDED', true);
require_once '../includes/email_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirectTo('../../index.html');
}

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header('Location: ../admin/dashboard.php');
    exit();
}

// Database configuration
$host = "localhost";
$username = "root";
$password = "";
$dbname = "hr_management";

try {
    // Connect to database
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Clear any cached table information
    $conn->exec("FLUSH TABLES");
    
    // Verify table structure
    $tableInfo = $conn->query("DESCRIBE job_applications")->fetchAll(PDO::FETCH_ASSOC);
    $requiredColumns = ['id', 'job_id', 'applicant_id', 'resume_path', 'status', 'application_score'];
    $missingColumns = [];
    
    foreach ($requiredColumns as $column) {
        $found = false;
        foreach ($tableInfo as $col) {
            if ($col['Field'] === $column) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $missingColumns[] = $column;
        }
    }
    
    if (!empty($missingColumns)) {
        throw new Exception("Missing required columns: " . implode(', ', $missingColumns));
    }
    
    // Clear any cached query plans
    $conn->exec("FLUSH QUERY CACHE");
    
} catch(PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Connection failed: " . $e->getMessage());
} catch(Exception $e) {
    error_log("Table structure error: " . $e->getMessage());
    die("Database configuration error: " . $e->getMessage());
}

// Clear any session variables that might be causing issues
if (isset($_SESSION['last_application_error'])) {
    unset($_SESSION['last_application_error']);
}

// Initialize variables
$error = '';
$success = '';
$job = null;
$user_profile = null;

// Get job details
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    try {
        $stmt = $conn->prepare("
            SELECT j.* 
            FROM job_postings j 
            WHERE j.id = ? AND j.status = 'open'
        ");
        $stmt->execute([$_GET['id']]);
        $job = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$job) {
            header('Location: browse_jobs.php');
            exit();
        }
        
        // Get user's profile and name
        $stmt = $conn->prepare("
            SELECT p.*, u.fullname, u.email 
            FROM users u 
            LEFT JOIN user_profiles p ON p.user_id = u.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $user_profile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If no profile exists yet, create one
        if (!$user_profile) {
            try {
                // Create profile for user
                $stmt = $conn->prepare("
                    INSERT INTO user_profiles (user_id) 
                    VALUES (?)
                ");
                $stmt->execute([$_SESSION['user_id']]);
                
                // Fetch the newly created profile with user's name
                $stmt = $conn->prepare("
                    SELECT p.*, u.fullname, u.email 
                    FROM users u 
                    LEFT JOIN user_profiles p ON p.user_id = u.id 
                    WHERE u.id = ?
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $user_profile = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch(PDOException $e) {
                $error = "Error creating profile: " . $e->getMessage();
            }
        }
        
    } catch(PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
} else {
    header('Location: browse_jobs.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Check if profile is complete
        if (!$user_profile || empty($user_profile['resume_path'])) {
            $error = "Please complete your profile and upload your resume before applying.";
        } else {
            // Check if already applied
            $stmt = $conn->prepare("SELECT id FROM job_applications WHERE job_id = ? AND applicant_id = ?");
            $stmt->execute([$job['id'], $_SESSION['user_id']]);
            if ($stmt->rowCount() > 0) {
                $error = "You have already applied for this job.";
            } else {
                // Process resume for ATS scoring
                $application_score = calculateATSScore($user_profile['resume_path'], $job);
                
                // Log the calculated score
                error_log("Calculated ATS Score: " . $application_score);
                
                // Determine application status based on score
                $status = ($application_score >= $job['min_ats_score']) ? 'reviewed' : 'pending';
                
                try {
                    // First, let's verify the data we're trying to insert
                    error_log("=== Application Submission Debug Info ===");
                    error_log("Job ID: " . print_r($job['id'], true));
                    error_log("User ID: " . print_r($_SESSION['user_id'], true));
                    error_log("Resume Path: " . print_r($user_profile['resume_path'], true));
                    error_log("Status: " . print_r($status, true));
                    error_log("Application Score: " . print_r($application_score, true));
                    
                    // Simple test insert first
                    $testStmt = $conn->prepare("
                        INSERT INTO job_applications 
                        (job_id, applicant_id, resume_path, status, application_score) 
                        VALUES 
                        (?, ?, ?, ?, ?)
                    ");
                    
                    $testParams = [
                        (int)$job['id'],
                        (int)$_SESSION['user_id'],
                        (string)$user_profile['resume_path'],
                        (string)$status,
                        (float)$application_score
                    ];
                    
                    error_log("Test Insert Parameters: " . print_r($testParams, true));
                    
                    // Try the insert
                    $testStmt->execute($testParams);
                    
                    if ($testStmt->rowCount() > 0) {
                        $application_id = $conn->lastInsertId();
                        error_log("Test Insert Successful. Application ID: " . $application_id);
                        
                        // Send immediate application confirmation email
                        sendApplicationConfirmationEmail($_SESSION['email'], $job['title']);
                        
                        // Send ATS result email immediately
                        $passed = $application_score >= $job['min_ats_score'];
                        sendATSResultEmail($_SESSION['email'], $job['title'], $application_score, $job['min_ats_score'], $passed);
                        
                        $success = "Your application has been submitted successfully!";
                        header("Location: my_applications.php");
                        exit();
                    } else {
                        throw new Exception("No rows were inserted");
                    }
                    
                } catch (PDOException $e) {
                    error_log("=== Detailed Error Information ===");
                    error_log("Error Code: " . $e->getCode());
                    error_log("Error Message: " . $e->getMessage());
                    error_log("SQL State: " . $e->errorInfo[0]);
                    error_log("Driver Error Code: " . $e->errorInfo[1]);
                    error_log("Driver Error Message: " . $e->errorInfo[2]);
                    
                    if (isset($testStmt)) {
                        error_log("SQL Query: " . $testStmt->queryString);
                        error_log("Parameters: " . print_r($testParams, true));
                    }
                    
                    $_SESSION['last_application_error'] = $e->getMessage();
                    $error = "An error occurred while submitting your application. Please try again. If the problem persists, please contact support.";
                } catch (Exception $e) {
                    error_log("General Error: " . $e->getMessage());
                    $_SESSION['last_application_error'] = $e->getMessage();
                    $error = "An error occurred while processing your application. Please try again.";
                }
            }
        }
    } catch(PDOException $e) {
        error_log("Application submission error: " . $e->getMessage());
        $_SESSION['last_application_error'] = $e->getMessage();
        $error = "An error occurred while processing your application. Please try again.";
    }
}

// Function to calculate ATS score
function calculateATSScore($resume_path, $job) {
    // This is a simplified ATS scoring function
    // In a real implementation, you would use a proper ATS scoring algorithm
    
    $score = 0;
    
    // Get the full path to the resume file
    $full_resume_path = __DIR__ . '/../../uploads/resumes/' . basename($resume_path);
    
    // Check if file exists
    if (!file_exists($full_resume_path)) {
        error_log("Resume file not found: " . $full_resume_path);
        return 0;
    }
    
    try {
        // Read resume content
        $resume_content = file_get_contents($full_resume_path);
        if ($resume_content === false) {
            error_log("Failed to read resume file: " . $full_resume_path);
            return 0;
        }
        
        // Log the resume content for debugging
        error_log("Resume content length: " . strlen($resume_content));
        
        // Check for keywords from job description and requirements
        $keywords = array_merge(
            explode(' ', strtolower($job['description'])),
            explode(' ', strtolower($job['requirements']))
        );
        
        // Remove empty strings and duplicates
        $keywords = array_filter(array_unique($keywords));
        
        // Log the keywords for debugging
        error_log("Keywords to match: " . print_r($keywords, true));
        
        // Count keyword matches
        $matches = 0;
        $resume_content_lower = strtolower($resume_content);
        
        foreach ($keywords as $keyword) {
            if (strlen($keyword) > 3) { // Only count words longer than 3 characters
                $count = substr_count($resume_content_lower, $keyword);
                if ($count > 0) {
                    error_log("Found keyword '$keyword' $count times");
                    $matches += $count;
                }
            }
        }
        
        // Log the matches for debugging
        error_log("Total keyword matches: " . $matches);
        
        // Calculate score based on matches
        // Each match is worth 5 points, capped at 100
        $score = min(100, ($matches * 5));
        
        // Log the final score for debugging
        error_log("Final ATS Score for job {$job['id']}: $score");
        
        return $score;
    } catch (Exception $e) {
        error_log("Error calculating ATS score: " . $e->getMessage());
        return 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for <?php echo htmlspecialchars($job['title']); ?> - HR Management System</title>
    <link rel="stylesheet" href="../../css/candidate-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css?family=Manrope:400,700|Montserrat:600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <?php
    // Include navbar styles
    include_once('../includes/navbar_styles.php');
    ?>
    
    <style>
        .main-content {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .application-form {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }
        
        .form-header {
            margin-bottom: 2.5rem;
            text-align: center;
        }
        
        .form-header h1 {
            color: var(--primary);
            font-size: 2.2rem;
            margin-bottom: 0.8rem;
            font-weight: 700;
        }
        
        .form-header p {
            color: var(--textDim);
            font-size: 1.1rem;
        }
        
        .job-summary, .candidate-info {
            background: transparent;
            padding: 1.5rem 0;
            border-radius: 15px;
            margin-bottom: 2rem;
            border: none;
        }
        
        .job-summary h2, .candidate-info h2 {
            color: var(--primary);
            font-size: 1.4rem;
            margin-bottom: 0.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .job-summary h2 i, .candidate-info h2 i {
            font-size: 1.2rem;
        }
        
        .job-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
            padding: 0.4rem;
            background: transparent;
            border-radius: 8px;
        }
        
        .detail-label {
            color: var(--textDim);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .detail-value {
            color: var(--text);
            font-size: 1rem;
            font-weight: 500;
        }
        
        .error-message {
            background: rgba(255, 71, 87, 0.1);
            color: #ff4757;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            border: 1px solid rgba(255, 71, 87, 0.2);
        }
        
        .success-message {
            background: rgba(46, 213, 115, 0.1);
            color: #2ed573;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            border: 1px solid rgba(46, 213, 115, 0.2);
        }
        
        .profile-warning {
            background: rgba(255, 168, 1, 0.1);
            color: #ffa801;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            border: 1px solid rgba(255, 168, 1, 0.2);
        }
        
        .profile-warning i {
            font-size: 1.5rem;
            margin-top: 0.2rem;
        }
        
        .profile-warning strong {
            color: #ffa801;
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .profile-warning p {
            margin: 0;
            color: #ffa801;
            opacity: 0.9;
        }
        
        .profile-warning .btn {
            margin-top: 1rem;
            background: rgba(255, 168, 1, 0.2);
            color: #ffa801;
            border: 1px solid rgba(255, 168, 1, 0.3);
        }
        
        .profile-warning .btn:hover {
            background: rgba(255, 168, 1, 0.3);
        }
        
        .mt-2 {
            margin-top: 1rem;
        }
        
        .action-buttons {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 1rem;
            margin-top: 2rem;
            width: 100%;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 500;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-width: 160px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: var(--text);
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text);
            border: 1px solid rgba(255, 255, 255, 0.1);
            align-self: center;
            margin-top: 1rem;
        }
        
        .btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            background: rgba(255, 255, 255, 0.1);
            transform: none;
            box-shadow: none;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--textDim);
            text-decoration: none;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            transition: color 0.2s ease;
        }

        .back-link:hover {
            color: var(--text);
        }
        
        .job-description {
            background: transparent;
            padding: 0.5rem 0;
            margin-top: 0.5rem;
            white-space: pre-line;
            line-height: 1.4;
        }
        
        .description-content {
            color: var(--text);
            font-size: 0.95rem;
        }
        
        .description-content br {
            display: block;
            margin: 0.5rem 0;
            content: "";
        }
        
        .description-content br + • {
            margin-top: 1rem;
        }
        
        .job-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .mt-4 {
            margin-top: 1.5rem;
        }
        
        .fa-spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media screen and (max-width: 768px) {
            .action-buttons {
                align-items: stretch;
            }
            
            .btn {
                width: 100%;
            }
            
            .btn-secondary {
                margin-top: 0.5rem;
            }
            
            .profile-warning {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .profile-warning i {
                margin-top: 0;
                margin-bottom: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include_once('../includes/navbar.php'); ?>
    
    <div class="main-content">
        <a href="browse_jobs.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Jobs
        </a>

        <div class="application-form">
            <div class="form-header">
                <h1>Apply for <?php echo htmlspecialchars($job['title']); ?></h1>
                <p>Please review your application details before submitting</p>
            </div>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <!-- Job Summary Section -->
            <div class="job-summary">
                <h2><i class="fas fa-briefcase"></i> Job Details</h2>
                <div class="job-details mt-2">
                    <div class="detail-item">
                        <span class="detail-label">Department</span>
                        <span class="detail-value"><?php echo htmlspecialchars($job['department']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Location</span>
                        <span class="detail-value"><?php echo htmlspecialchars($job['location']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Job Type</span>
                        <span class="detail-value"><?php echo htmlspecialchars($job['job_type'] ?? 'Full-time'); ?></span>
                    </div>
                    <?php if (!empty($job['salary_range'])): ?>
                    <div class="detail-item">
                        <span class="detail-label">Salary Range</span>
                        <span class="detail-value"><?php echo htmlspecialchars($job['salary_range']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="job-description">
                    <?php 
                    // Combine description and requirements
                    $fullDescription = $job['description'] . "\n\nRequirements:\n" . $job['requirements'];
                    
                    // Convert to HTML safely
                    $fullDescription = htmlspecialchars($fullDescription);
                    
                    // Replace bullet points and dashes at the start of lines
                    $fullDescription = preg_replace('/^[\s•-]*|[\n][\s•-]*/m', "\n", $fullDescription);
                    
                    // Add bullet points to each line that's not empty
                    $lines = explode("\n", $fullDescription);
                    $formattedLines = array_map(function($line) {
                        $line = trim($line);
                        return !empty($line) ? "• " . $line : $line;
                    }, $lines);
                    
                    echo '<div class="description-content">' . implode("\n", $formattedLines) . '</div>';
                    ?>
                </div>
            </div>
            
            <!-- Candidate Information Section -->
            <div class="candidate-info">
                <h2><i class="fas fa-user"></i> Your Information</h2>
                
                <?php 
                // Check if profile is complete
                $profile_complete = true;
                $missing_fields = [];
                
                if (empty($user_profile['phone'])) $missing_fields[] = 'Phone';
                if (empty($user_profile['address'])) $missing_fields[] = 'Address';
                if (empty($user_profile['education'])) $missing_fields[] = 'Education';
                if (empty($user_profile['resume_path'])) $missing_fields[] = 'Resume';
                
                if (count($missing_fields) > 0) {
                    $profile_complete = false;
                }
                
                if (!$profile_complete): 
                ?>
                <div class="profile-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Incomplete Profile</strong>
                        <p>Please complete your profile before applying. Missing information: <?php echo implode(', ', $missing_fields); ?></p>
                        <div class="profile-actions mt-2">
                            <a href="profile.php" class="btn btn-secondary">
                                <i class="fas fa-edit"></i> Complete Profile
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($user_profile): ?>
                <div class="job-details mt-2">
                    <div class="detail-item">
                        <span class="detail-label">Full Name</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user_profile['fullname']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user_profile['email']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Phone</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user_profile['phone'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Address</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user_profile['address'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Education</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user_profile['education'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Resume</span>
                        <span class="detail-value">
                            <?php if (!empty($user_profile['resume_path'])): ?>
                                <i class="fas fa-file-pdf"></i> Resume uploaded
                            <?php else: ?>
                                <span class="text-warning">No resume uploaded</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                <?php else: ?>
                <div class="profile-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Profile Not Found</strong>
                        <p>Please complete your profile before applying.</p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="profile-actions">
                    <a href="profile.php" class="btn btn-secondary">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                </div>
            </div>
            
            <!-- Application Form -->
            <form method="POST" action="">
                <input type="hidden" name="job_id" value="<?php echo htmlspecialchars($job['id']); ?>">
                <div class="action-buttons">
                    <button type="submit" class="btn btn-primary" <?php echo (!$profile_complete) ? 'disabled' : ''; ?>>
                        <i class="fas fa-paper-plane"></i> Submit
                    </button>
                    <a href="browse_jobs.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html> 