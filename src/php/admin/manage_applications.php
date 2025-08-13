<?php
// Include email configuration
require_once '../email_config.php';
require_once '../config.php';

// Check if user is logged in and is an admin
checkAdminPrivileges();

// Use email configuration constants
defineIfNotDefined('ADMIN_EMAIL', SMTP_FROM_EMAIL);
defineIfNotDefined('ADMIN_NAME', SMTP_FROM_NAME);

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    try {
        $applicationId = $_POST['application_id'];
        $newStatus = $_POST['status'];
        $notes = $_POST['notes'];
        
        // First get the application details for email
        $stmt = $conn->prepare("
            SELECT ja.*, u.email, u.fullname, j.title as job_title
            FROM job_applications ja
            JOIN users u ON ja.applicant_id = u.id
            JOIN job_postings j ON ja.job_id = j.id
            WHERE ja.id = ?
        ");
        $stmt->execute([$applicationId]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Update the application status
        $stmt = $conn->prepare("UPDATE job_applications SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $notes, $applicationId]);
        
        // Send email notification
        require_once '../send_email.php';
        
        // Prepare email content
        $subject = "Application Status Update - " . $application['job_title'];
        $message = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #2ed573; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background: #f9f9f9; }
                    .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>Application Status Update</h1>
                    </div>
                    <div class='content'>
                        <p>Dear " . htmlspecialchars($application['fullname']) . ",</p>
                        <p>Your application for the position of " . htmlspecialchars($application['job_title']) . " has been updated to: <strong>" . htmlspecialchars($newStatus) . "</strong></p>
                        " . (!empty($notes) ? "<p>Notes from HR: " . nl2br(htmlspecialchars($notes)) . "</p>" : "") . "
                        <p>You can view the updated status in your application dashboard.</p>
                        <p>Best regards,<br>HR Team</p>
                    </div>
                    <div class='footer'>
                        <p>This is an automated message. Please do not reply to this email.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        // Send email using the centralized function
        $email_sent = send_email(
            $application['email'],
            $subject,
            $message,
            strip_tags($message) // Plain text version
        );
        
        if (!$email_sent) {
            error_log("Failed to send status update email to: " . $application['email']);
        }
        
        // Redirect to avoid form resubmission
        header("Location: manage_applications.php?success=1");
        exit;
    } catch(PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get all applications with user and job details
try {
    $stmt = $conn->prepare("
        SELECT ja.*, 
               u.fullname, u.email,
               j.title as job_title, j.department
        FROM job_applications ja
        JOIN users u ON ja.applicant_id = u.id
        JOIN job_postings j ON ja.job_id = j.id
        ORDER BY ja.created_at DESC
    ");
    $stmt->execute();
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Initialize $applications as empty array if query fails
if (!isset($applications)) {
    $applications = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Applications - HR Management System</title>
    <link rel="stylesheet" href="../../css/fonts.css">
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/grainee-theme.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        /* Fix for application section scrolling */
        .applications-list {
            max-height: calc(100vh - 250px);
            overflow-y: auto;
            padding-right: 1rem;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
            scrollbar-color: #888 #f1f1f1;
        }

        .applications-list::-webkit-scrollbar {
            width: 8px;
        }

        .applications-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .applications-list::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .applications-list::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        .application-card {
            margin-bottom: 1.5rem;
            transform: translateZ(0);
            backface-visibility: hidden;
            perspective: 1000px;
        }

        /* Fix for modal scrolling */
        .modal {
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .modal-content {
            margin: 5% auto;
            max-height: 90vh;
            overflow-y: auto;
        }

        /* Responsive fixes */
        @media screen and (max-width: 768px) {
            .applications-list {
                max-height: calc(100vh - 200px);
            }

            .modal-content {
                margin: 10% auto;
                width: 95%;
            }
        }
    </style>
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
                    <li><a href="manage_applications.php" class="active">Applications</a></li>
                    <li><a href="feedback.php">Feedback</a></li>
                </ul>
            </div>
            <div class="navbar-actions">
                <div class="welcome-message">Welcome, <?php echo $_SESSION['username']; ?></div>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </nav>
        
        <div class="dashboard-content">
            <h1 class="page-title">Applications Management</h1>
            
            <?php if(isset($error)): ?>
                <div class="notification error">
                    <div class="notification-content">
                        <span><?php echo $error; ?></span>
                        <span class="close-notification">&times;</span>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['success'])): ?>
                <div class="notification success">
                    <div class="notification-content">
                        <span>Application status updated successfully!</span>
                        <span class="close-notification">&times;</span>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">All Applications</h2>
                    <div class="card-actions">
                        <input type="text" id="applicationSearch" placeholder="Search applications..." class="search-input">
                        <select id="applicationFilter" class="filter-select">
                            <option value="all">All Statuses</option>
                            <option value="Pending">Pending</option>
                            <option value="Reviewed">Reviewed</option>
                            <option value="Interview">Interview</option>
                            <option value="Rejected">Rejected</option>
                            <option value="Hired">Hired</option>
                        </select>
                    </div>
                </div>
                
                <div class="applications-list">
                    <?php if(count($applications) > 0): ?>
                        <?php foreach($applications as $app): ?>
                            <div class="application-card" data-status="<?php echo $app['status']; ?>">
                                <div class="application-header">
                                    <div class="application-title-section">
                                        <h3><?php echo $app['fullname']; ?></h3>
                                        <span class="application-job"><?php echo $app['job_title']; ?> (<?php echo $app['department']; ?>)</span>
                                    </div>
                                    <div class="application-status <?php echo strtolower($app['status']); ?>">
                                        <?php echo $app['status']; ?>
                                    </div>
                                </div>
                                
                                <div class="application-details">
                                    <div class="application-info">
                                        <div class="detail-item">
                                            <span class="detail-label">Email:</span>
                                            <span class="detail-value"><?php echo $app['email']; ?></span>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <span class="detail-label">Applied:</span>
                                            <span class="detail-value"><?php echo date('M d, Y', strtotime($app['created_at'])); ?></span>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <span class="detail-label">Resume:</span>
                                            <span class="detail-value">
                                                <?php if(!empty($app['resume_path'])): ?>
                                                    <a href="download_resume.php?path=<?php echo urlencode($app['resume_path']); ?>" class="action-btn">
                                                        <i class="fas fa-download"></i> Download Resume
                                                    </a>
                                                <?php else: ?>
                                                    Not provided
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="application-notes">
                                        <h4>Cover Letter / Notes</h4>
                                        <p><?php echo !empty($app['cover_letter']) ? $app['cover_letter'] : 'No cover letter provided.'; ?></p>
                                    </div>
                                    
                                    <div class="application-admin-notes">
                                        <h4>Admin Notes</h4>
                                        <p><?php echo !empty($app['admin_notes']) ? $app['admin_notes'] : 'No notes yet.'; ?></p>
                                    </div>
                                </div>
                                
                                <div class="application-actions">
                                    <button class="action-btn" onclick="openStatusModal(<?php echo $app['id']; ?>, '<?php echo $app['status']; ?>', '<?php echo addslashes($app['admin_notes'] ?? ''); ?>')">Update Status</button>
                                    <a href="view_application.php?id=<?php echo $app['id']; ?>" class="action-btn">View Full Details</a>
                                    <a href="mailto:<?php echo $app['email']; ?>" class="action-btn">Contact Candidate</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-results">No applications found</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>Update Application Status</h2>
            <form id="statusForm" action="manage_applications.php" method="post">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" id="application_id" name="application_id" value="">
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="pending">Pending</option>
                        <option value="reviewed">Reviewed</option>
                        <option value="interview">Interview</option>
                        <option value="rejected">Rejected</option>
                        <option value="hired">Hired</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="notes">Admin Notes</label>
                    <textarea id="notes" name="notes" rows="4"></textarea>
                </div>
                
                <button type="submit" class="btn">Update Status</button>
            </form>
        </div>
    </div>
    
    <?php include_once('../includes/admin_footer.php'); ?>
    <script>
        // Modal functions
        function openStatusModal(id, status, notes) {
            const modal = document.getElementById('statusModal');
            document.getElementById('application_id').value = id;
            document.getElementById('status').value = status;
            document.getElementById('notes').value = notes;
            modal.style.display = 'block';
        }
        
        // Close modal when clicking the X
        document.querySelector('.close-modal').addEventListener('click', function() {
            document.getElementById('statusModal').style.display = 'none';
        });
        
        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('statusModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });
        
        // Filter applications by status
        document.getElementById('applicationFilter').addEventListener('change', function() {
            const status = this.value;
            const cards = document.querySelectorAll('.application-card');
            
            cards.forEach(card => {
                if (status === 'all' || card.dataset.status === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
        
        // Search applications
        document.getElementById('applicationSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const cards = document.querySelectorAll('.application-card');
            
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
        
        // Check if we have an application_id parameter in the URL
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const applicationId = urlParams.get('application_id');
            
            if (applicationId) {
                // Find the application card with the matching ID
                const applicationCards = document.querySelectorAll('.application-card');
                let targetCard = null;
                
                applicationCards.forEach(card => {
                    // Check if this card contains a link with the application ID
                    const viewLink = card.querySelector(`a[href*="view_application.php?id=${applicationId}"]`);
                    if (viewLink) {
                        targetCard = card;
                        // Highlight the card
                        card.style.border = '2px solid var(--primary-color)';
                        card.style.boxShadow = '0 0 10px rgba(0, 0, 0, 0.2)';
                    }
                });
                
                // If we found the card, scroll to it
                if (targetCard) {
                    setTimeout(() => {
                        targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }, 500);
                }
            }
        });
    </script>
    
    <script src="../../js/main.js"></script>
</body>
</html> 