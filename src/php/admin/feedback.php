<?php
// Include email configuration
require_once '../email_config.php';
require_once '../config.php';

// Check if user is logged in and is an admin
checkAdminPrivileges();

// Use email configuration constants
defineIfNotDefined('ADMIN_EMAIL', SMTP_FROM_EMAIL);
defineIfNotDefined('ADMIN_NAME', SMTP_FROM_NAME);

// Handle status and rating update if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status']) && isset($_POST['feedback_id']) && isset($_POST['new_status'])) {
        $feedback_id = intval($_POST['feedback_id']);
        $new_status = $_POST['new_status'];
        
        // Validate status
        $valid_statuses = ['pending', 'reviewed', 'resolved'];
        if (in_array($new_status, $valid_statuses)) {
            try {
                $update_stmt = $conn->prepare("UPDATE feedback SET status = ? WHERE id = ?");
                $update_stmt->execute([$new_status, $feedback_id]);
                
                // Redirect to refresh the page
                header("Location: feedback.php?status_updated=1");
                exit;
            } catch(PDOException $e) {
                error_log("Error updating feedback status: " . $e->getMessage());
                $status_error = "Failed to update status. Please try again.";
            }
        } else {
            $status_error = "Invalid status value.";
        }
    }
}

// Create feedback table if it doesn't exist
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS feedback (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            subject VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            rating INT DEFAULT 0,
            status ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
} catch(PDOException $e) {
    error_log("Error creating feedback table: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - HR Management System</title>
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
            <h1 class="page-title">User Feedback</h1>
            
            <div class="card">
                <h2 class="card-title">All Feedback</h2>
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Message</th>
                            <th>Rating</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        try {
                            $stmt = $conn->prepare("
                                SELECT f.*, u.fullname 
                                FROM feedback f
                                LEFT JOIN users u ON f.user_id = u.id
                                ORDER BY f.created_at DESC
                            ");
                            $stmt->execute();
                            $feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (count($feedbacks) > 0) {
                                foreach ($feedbacks as $feedback) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($feedback['fullname'] ?? 'Anonymous') . "</td>";
                                    echo "<td>" . htmlspecialchars($feedback['message'] ?? 'No Message') . "</td>";
                                    echo "<td>";
                                    // Display rating as stars
                                    $rating = isset($feedback['rating']) ? intval($feedback['rating']) : 0;
                                    if ($rating > 0) {
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $rating) {
                                                echo "<i class='fas fa-star' style='color: #f1c40f;'></i>";
                                            } else {
                                                echo "<i class='far fa-star' style='color: #f1c40f;'></i>";
                                            }
                                        }
                                    } else {
                                        echo "No Rating";
                                    }
                                    echo "</td>";
                                    echo "<td>" . date('M d, Y', strtotime($feedback['created_at'])) . "</td>";
                                    echo "<td>
                                            <form method='post' action='feedback.php' class='status-form'>
                                                <input type='hidden' name='feedback_id' value='" . $feedback['id'] . "'>
                                                <select name='new_status' class='status-select' onchange='this.form.submit()'>
                                                    <option value='pending'" . ((!isset($feedback['status']) || $feedback['status'] === 'pending') ? ' selected' : '') . ">Pending</option>
                                                    <option value='reviewed'" . (isset($feedback['status']) && $feedback['status'] === 'reviewed' ? ' selected' : '') . ">Reviewed</option>
                                                    <option value='resolved'" . (isset($feedback['status']) && $feedback['status'] === 'resolved' ? ' selected' : '') . ">Resolved</option>
                                                </select>
                                                <input type='hidden' name='update_status' value='1'>
                                            </form>
                                          </td>";
                                    echo "<td>
                                            <a href='view_feedback.php?id=" . $feedback['id'] . "' class='action-btn'>View</a>
                                          </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='6'>No feedback found</td></tr>";
                            }
                        } catch(PDOException $e) {
                            echo "<tr><td colspan='6'>Error: " . $e->getMessage() . "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php include_once('../includes/admin_footer.php'); ?>
    <script src="../../js/main.js"></script>
    <style>
        .status-select, .rating-select {
            padding: 5px;
            border-radius: 4px;
            border: 1px solid #ddd;
            background-color: #fff;
            cursor: pointer;
        }
        .status-form, .rating-form {
            margin: 0;
            padding: 0;
        }
        .status-select option[value="pending"] {
            color: #f39c12;
        }
        .status-select option[value="reviewed"] {
            color: #3498db;
        }
        .status-select option[value="resolved"] {
            color: #2ecc71;
        }
        .rating-select option[value="1"],
        .rating-select option[value="2"],
        .rating-select option[value="3"],
        .rating-select option[value="4"],
        .rating-select option[value="5"] {
            color: #f1c40f;
        }
    </style>
</body>
</html> 