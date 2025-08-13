<?php
// Include email configuration
require_once '../email_config.php';
require_once '../config.php';

// Check if user is logged in and is an admin
checkAdminPrivileges();

// Use email configuration constants
defineIfNotDefined('ADMIN_EMAIL', SMTP_FROM_EMAIL);
defineIfNotDefined('ADMIN_NAME', SMTP_FROM_NAME);

// Get all candidates with additional info
try {
    $stmt = $conn->prepare("
        SELECT u.*, 
               COUNT(DISTINCT ja.id) as application_count,
               MAX(ja.created_at) as last_application_date
        FROM users u
        LEFT JOIN job_applications ja ON u.id = ja.applicant_id
        WHERE u.is_admin = 0
        GROUP BY u.id, u.fullname, u.email, u.created_at
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Initialize $candidates as empty array if query fails
if (!isset($candidates)) {
    $candidates = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Candidates - HR Management System</title>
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
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="manage_candidates.php" class="active">Candidates</a></li>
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
            <h1 class="page-title">Candidate Management</h1>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">All Candidates</h2>
                    <div class="card-actions">
                        <input type="text" id="candidateSearch" placeholder="Search candidates..." class="search-input">
                        <select id="candidateFilter" class="filter-select">
                            <option value="all">All Candidates</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                
                <div class="candidates-grid">
                    <?php if(count($candidates) > 0): ?>
                        <?php foreach($candidates as $candidate): ?>
                            <div class="candidate-card">
                                <div class="candidate-avatar">
                                    <?php echo strtoupper(substr($candidate['fullname'], 0, 1)); ?>
                                </div>
                                <div class="candidate-info">
                                    <h3><?php echo $candidate['fullname']; ?></h3>
                                    <p><?php echo $candidate['email']; ?></p>
                                    <div class="candidate-meta">
                                        <span><i class="fas fa-map-marker-alt"></i> <?php echo $candidate['location'] ?? 'Not specified'; ?></span>
                                        <span><i class="fas fa-graduation-cap"></i> <?php echo $candidate['education'] ?? 'Not specified'; ?></span>
                                    </div>
                                </div>
                                <div class="candidate-actions">
                                    <a href="view_candidate.php?id=<?php echo $candidate['id']; ?>" class="view-btn">
                                        <i class="fas fa-eye"></i>
                                        View Profile
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-results">No candidates found</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php include_once('../includes/admin_footer.php'); ?>
</body>
</html> 