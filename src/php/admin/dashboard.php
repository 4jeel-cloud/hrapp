<?php
// Include email configuration
require_once '../email_config.php';
require_once '../config.php';

// Check if user is logged in and is an admin
checkAdminPrivileges();

// Use email configuration constants
defineIfNotDefined('ADMIN_EMAIL', SMTP_FROM_EMAIL);
defineIfNotDefined('ADMIN_NAME', SMTP_FROM_NAME);

// Get total counts for dashboard
try {
    // Count candidates (excluding admin users)
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT u.id) 
        FROM users u 
        WHERE u.is_admin = 0
    ");
    $stmt->execute();
    $candidateCount = $stmt->fetchColumn();
    
    // Count job postings
    $stmt = $conn->prepare("SELECT COUNT(*) FROM job_postings");
    $stmt->execute();
    $jobCount = $stmt->fetchColumn();
    
    // Count applications
    $stmt = $conn->prepare("SELECT COUNT(*) FROM job_applications");
    $stmt->execute();
    $applicationCount = $stmt->fetchColumn();
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - HR Management System</title>
    <link rel="stylesheet" href="../../css/fonts.css">
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/grainee-theme.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>
<body class="dashboard-body grainee-theme">
    <!-- SVG Filter for Noise Effect -->
    <svg style="position: absolute; width: 0; height: 0;">
        <filter id='noiseFilter'>
            <feTurbulence 
                type='fractalNoise' 
                baseFrequency='0.6' 
                stitchTiles='stitch'/>
            <feColorMatrix in="colorNoise" type="matrix" values="1 0 0 0 0 0 1 0 0 0 0 0 1 0 0 0 0 0 1 0" />
            <feComposite operator="in" in2="SourceGraphic" result="monoNoise"/>
            <feBlend in="SourceGraphic" in2="monoNoise" mode="screen" />
        </filter>
    </svg>
    
    <div class="container dashboard">
        <nav class="main-navbar">
            <div class="navbar-logo">hrflow</div>
            <div class="navbar-menu">
                <ul>
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="manage_candidates.php">Candidates</a></li>
                    <li><a href="manage_jobs.php">Jobs</a></li>
                    <li><a href="manage_applications.php">Applications</a></li>
                    <li><a href="feedback.php">Feedback</a></li>
                </ul>
            </div>
            <div class="navbar-actions">
                <div class="welcome-message">Welcome, <?php echo $_SESSION['username']; ?></div>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </nav>
        
        <div class="dashboard-content">
            <h1 class="page-title">Admin Dashboard</h1>
            
            <div class="dashboard-stats">
                <div class="stat-card">
                    <h3>Candidates</h3>
                    <p class="stat-number"><?php echo $candidateCount; ?></p>
                    <a href="manage_candidates.php" class="view-more">View All</a>
                </div>
                
                <div class="stat-card">
                    <h3>Job Postings</h3>
                    <p class="stat-number"><?php echo $jobCount; ?></p>
                    <a href="manage_jobs.php" class="view-more">View All</a>
                </div>
                
                <div class="stat-card">
                    <h3>Applications</h3>
                    <p class="stat-number"><?php echo $applicationCount; ?></p>
                    <a href="manage_applications.php" class="view-more">View All</a>
                </div>
            </div>
            
            <div class="card">
                <h2 class="card-title">Recent Job Postings</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Department</th>
                            <th>Posted Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        try {
                            $stmt = $conn->prepare("SELECT * FROM job_postings ORDER BY created_at DESC LIMIT 5");
                            $stmt->execute();
                            $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (count($jobs) > 0) {
                                foreach ($jobs as $job) {
                                    echo "<tr>";
                                    echo "<td>" . $job['title'] . "</td>";
                                    echo "<td>" . $job['department'] . "</td>";
                                    echo "<td>" . date('M d, Y', strtotime($job['created_at'])) . "</td>";
                                    echo "<td>" . $job['status'] . "</td>";
                                    echo "<td>
                                            <a href='manage_jobs.php' class='action-btn'>View All Jobs</a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5'>No job postings found</td></tr>";
                            }
                        } catch(PDOException $e) {
                            echo "<tr><td colspan='5'>Error: " . $e->getMessage() . "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card">
                <h2 class="card-title">Recent Applications</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Job Title</th>
                            <th>Applied Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        try {
                            $stmt = $conn->prepare("
                                SELECT a.id, u.fullname, j.title as job_title, a.created_at, a.status 
                                FROM job_applications a
                                JOIN users u ON a.applicant_id = u.id
                                JOIN job_postings j ON a.job_id = j.id
                                ORDER BY a.created_at DESC LIMIT 5
                            ");
                            $stmt->execute();
                            $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (count($applications) > 0) {
                                foreach ($applications as $app) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($app['fullname']) . "</td>";
                                    echo "<td>" . htmlspecialchars($app['job_title']) . "</td>";
                                    echo "<td>" . date('M d, Y', strtotime($app['created_at'])) . "</td>";
                                    echo "<td>" . htmlspecialchars($app['status']) . "</td>";
                                    echo "<td>
                                            <a href='manage_applications.php?application_id=" . $app['id'] . "' class='action-btn'>View</a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5'>No applications found</td></tr>";
                            }
                        } catch(PDOException $e) {
                            echo "<tr><td colspan='5'>Error: " . $e->getMessage() . "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php include_once('../includes/admin_footer.php'); ?>
    <script src="../../js/main.js"></script>
</body>
</html> 