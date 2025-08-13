<?php
// Include email configuration
require_once '../email_config.php';
require_once '../config.php';

// Check if user is logged in and is an admin
checkAdminPrivileges();

// Use email configuration constants
defineIfNotDefined('ADMIN_EMAIL', SMTP_FROM_EMAIL);
defineIfNotDefined('ADMIN_NAME', SMTP_FROM_NAME);

// Get feedback ID from URL
$feedback_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    try {
        $stmt = $conn->prepare("UPDATE feedback SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['status'], $feedback_id]);
        header("Location: feedback.php?updated=1");
        exit;
    } catch(PDOException $e) {
        $error = "Error updating feedback status: " . $e->getMessage();
    }
}

// Get feedback details
try {
    $stmt = $conn->prepare("
        SELECT f.*, u.fullname, u.email 
        FROM feedback f
        LEFT JOIN users u ON f.user_id = u.id
        WHERE f.id = ?
    ");
    $stmt->execute([$feedback_id]);
    $feedback = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$feedback) {
        header("Location: feedback.php?error=not_found");
        exit;
    }
} catch(PDOException $e) {
    $error = "Error retrieving feedback: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Feedback - HR Management System</title>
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
                    <li><a href="manage_candidates.php">Candidates</a></li>
                    <li><a href="manage_jobs.php">Jobs</a></li>
                    <li><a href="manage_applications.php">Applications</a></li>
                    <li><a href="feedback.php" class="active">Feedback</a></li>
                </ul>
            </div>
            <div class="navbar-actions">
                <div class="welcome-message">Welcome, <?php echo $_SESSION['username']; ?></div>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </nav>
        
        <div class="dashboard-content">
            <div class="page-header">
                <h1 class="page-title">View Feedback</h1>
                <a href="feedback.php" class="back-btn">Back to Feedback List</a>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="feedback-details">
                    <div class="detail-row">
                        <label>From:</label>
                        <span><?php echo htmlspecialchars($feedback['fullname'] ?? 'Anonymous'); ?></span>
                    </div>
                    <div class="detail-row">
                        <label>Email:</label>
                        <span><?php echo htmlspecialchars($feedback['email'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="detail-row">
                        <label>Subject:</label>
                        <span><?php echo htmlspecialchars($feedback['subject'] ?? 'No Subject'); ?></span>
                    </div>
                    <div class="detail-row">
                        <label>Date:</label>
                        <span><?php echo date('F j, Y g:i A', strtotime($feedback['created_at'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <label>Status:</label>
                        <span class="status-badge status-<?php echo htmlspecialchars($feedback['status'] ?? 'pending'); ?>">
                            <?php echo ucfirst(htmlspecialchars($feedback['status'] ?? 'pending')); ?>
                        </span>
                    </div>
                    <div class="detail-row full-width">
                        <label>Message:</label>
                        <div class="message-content">
                            <?php echo nl2br(htmlspecialchars($feedback['message'] ?? 'No message content')); ?>
                        </div>
                    </div>
                    
                    <div class="feedback-actions">
                        <a href="feedback.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Feedback List
                        </a>
                    </div>
                </div>
                
                <form method="POST" class="status-update-form">
                    <div class="form-group">
                        <label for="status">Update Status:</label>
                        <select name="status" id="status" required>
                            <option value="pending" <?php echo ($feedback['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="reviewed" <?php echo ($feedback['status'] ?? '') === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                            <option value="resolved" <?php echo ($feedback['status'] ?? '') === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../js/main.js"></script>
</body>
</html> 