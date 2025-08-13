<?php
// Include email configuration
require_once '../email_config.php';
require_once '../config.php';

// Check if user is logged in and is an admin
checkAdminPrivileges();

// Get candidate ID from URL
$candidate_id = isset($_GET['id']) ? $_GET['id'] : null;

if (!$candidate_id) {
    header("Location: manage_candidates.php");
    exit;
}

// Use email configuration constants
defineIfNotDefined('ADMIN_EMAIL', SMTP_FROM_EMAIL);
defineIfNotDefined('ADMIN_NAME', SMTP_FROM_NAME);

// Get candidate details
try {
    $stmt = $conn->prepare("
        SELECT u.*, 
               up.*,
               COUNT(ja.id) as application_count,
               MAX(ja.created_at) as last_application_date
        FROM users u
        LEFT JOIN user_profiles up ON u.id = up.user_id
        LEFT JOIN job_applications ja ON u.id = ja.applicant_id
        WHERE u.id = ? AND u.is_admin = 0
        GROUP BY u.id
    ");
    $stmt->execute([$candidate_id]);
    $candidate = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$candidate) {
        header("Location: manage_candidates.php");
        exit;
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Candidate - HR Management System</title>
    <link rel="stylesheet" href="../../css/fonts.css">
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/grainee-theme.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        .candidate-profile {
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin: 2rem auto;
            width: 90%;
            max-width: 1200px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            background-color: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: 600;
            color: white;
            box-shadow: 0 4px 12px rgba(46, 213, 115, 0.3);
        }
        
        .profile-info h2 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: var(--primary);
        }
        
        .profile-info p {
            color: var(--textDim);
            font-size: 1.1rem;
        }
        
        .profile-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .detail-section {
            background-color: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .detail-section:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }
        
        .detail-section h3 {
            color: var(--primary);
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .detail-section h3 i {
            font-size: 1.1rem;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.2rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .detail-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .detail-label {
            color: var(--text);
            font-size: 0.9rem;
        }
        
        .detail-value {
            color: var(--primary);
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .resume-section {
            margin-top: 2rem;
            background-color: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .resume-section h3 {
            color: var(--primary);
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .resume-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.2rem;
            background-color: rgba(46, 213, 115, 0.1);
            border-radius: 8px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .resume-link:hover {
            background-color: rgba(46, 213, 115, 0.2);
            transform: translateY(-2px);
        }
        
        .back-link {
            display: inline-block;
            margin-top: 2rem;
            color: var(--textDim);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }
        
        .back-link:hover {
            color: var(--primary);
        }
        
        @media screen and (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="dashboard-body grainee-theme">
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
            <h1 class="page-title">Candidate Profile</h1>
            
            <div class="candidate-profile">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($candidate['fullname'], 0, 1)); ?>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo $candidate['fullname']; ?></h2>
                        <p><?php echo $candidate['email']; ?></p>
                    </div>
                </div>
                
                <div class="profile-details">
                    <div class="detail-section">
                        <h3><i class="fas fa-user"></i> Personal Information</h3>
                        <div class="detail-item">
                            <span class="detail-label">Full Name</span>
                            <span class="detail-value"><?php echo $candidate['fullname']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Email</span>
                            <span class="detail-value"><?php echo $candidate['email']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Phone</span>
                            <span class="detail-value"><?php echo $candidate['phone'] ?? 'Not provided'; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Address</span>
                            <span class="detail-value"><?php echo $candidate['address'] ?? 'Not provided'; ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h3><i class="fas fa-graduation-cap"></i> Education</h3>
                        <div class="detail-item">
                            <span class="detail-label">Education</span>
                            <span class="detail-value"><?php echo $candidate['education'] ?? 'Not provided'; ?></span>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h3><i class="fas fa-history"></i> Application History</h3>
                        <div class="detail-item">
                            <span class="detail-label">Total Applications</span>
                            <span class="detail-value"><?php echo $candidate['application_count']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Last Application</span>
                            <span class="detail-value">
                                <?php 
                                echo $candidate['last_application_date'] 
                                    ? date('M d, Y', strtotime($candidate['last_application_date'])) 
                                    : 'Never'; 
                                ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Member Since</span>
                            <span class="detail-value"><?php echo date('M d, Y', strtotime($candidate['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="resume-section">
                    <h3><i class="fas fa-file-pdf"></i> Resume</h3>
                    <?php if(!empty($candidate['resume_path'])): ?>
                        <div class="info-item">
                            <span class="label">Resume:</span>
                            <a href="download_resume.php?path=<?php echo urlencode($candidate['resume_path']); ?>" class="action-btn">
                                <i class="fas fa-download"></i> Download Resume
                            </a>
                        </div>
                    <?php else: ?>
                        <p>No resume uploaded</p>
                    <?php endif; ?>
                </div>
                
                <a href="manage_candidates.php" class="back-link">
                    <i class="fas fa-arrow-left"></i>
                    Back to Candidates
                </a>
            </div>
        </div>
    </div>
    
    <?php include_once('../includes/admin_footer.php'); ?>
    <script src="../../js/main.js"></script>
</body>
</html> 