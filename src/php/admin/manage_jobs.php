<?php
// Include email configuration
require_once '../email_config.php';
require_once '../config.php';

// Check if user is logged in and is an admin
checkAdminPrivileges();

// Use email configuration constants
defineIfNotDefined('ADMIN_EMAIL', SMTP_FROM_EMAIL);
defineIfNotDefined('ADMIN_NAME', SMTP_FROM_NAME);

// Check if min_ats_score column exists, if not add it
try {
    $checkColumn = $conn->query("SHOW COLUMNS FROM job_postings LIKE 'min_ats_score'");
    if ($checkColumn->rowCount() == 0) {
        $conn->exec("ALTER TABLE job_postings ADD COLUMN min_ats_score INT DEFAULT 60");
    }
} catch(PDOException $e) {
    error_log("Error checking/adding min_ats_score column: " . $e->getMessage());
}

// Handle form submission for new job
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'post_job') {
        try {
            $title = $_POST['title'];
            $department = $_POST['department'];
            $location = $_POST['location'];
            $description = $_POST['description'];
            $requirements = $_POST['requirements'];
            $salary_range = $_POST['salary_range'];
            $status = $_POST['status'];
            $min_ats_score = $_POST['min_ats_score'];
            
            $stmt = $conn->prepare("INSERT INTO job_postings (title, department, location, description, requirements, salary_range, status, min_ats_score, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$title, $department, $location, $description, $requirements, $salary_range, $status, $min_ats_score]);
            
            // Redirect to avoid form resubmission
            header("Location: manage_jobs.php?success=1");
            exit;
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } 
    // Handle edit job form submission
    else if ($_POST['action'] === 'edit_job') {
        try {
            $id = $_POST['job_id'];
            $title = $_POST['title'];
            $department = $_POST['department'];
            $location = $_POST['location'];
            $description = $_POST['description'];
            $requirements = $_POST['requirements'];
            $salary_range = $_POST['salary_range'];
            $status = $_POST['status'];
            $min_ats_score = $_POST['min_ats_score'];
            
            $stmt = $conn->prepare("UPDATE job_postings SET title = ?, department = ?, location = ?, description = ?, requirements = ?, salary_range = ?, status = ?, min_ats_score = ? WHERE id = ?");
            $stmt->execute([$title, $department, $location, $description, $requirements, $salary_range, $status, $min_ats_score, $id]);
            
            // Redirect to avoid form resubmission
            header("Location: manage_jobs.php?success=2");
            exit;
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Handle delete job request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $job_id = $_GET['delete'];
        
        // First check if there are any applications for this job
        $stmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE job_id = ?");
        $stmt->execute([$job_id]);
        $applicationCount = $stmt->fetchColumn();
        
        if ($applicationCount > 0) {
            // If there are applications, we'll just mark the job as closed instead of deleting
            $stmt = $conn->prepare("UPDATE job_postings SET status = 'Closed' WHERE id = ?");
            $stmt->execute([$job_id]);
            header("Location: manage_jobs.php?success=3");
        } else {
            // If no applications, we can safely delete the job
            $stmt = $conn->prepare("DELETE FROM job_postings WHERE id = ?");
            $stmt->execute([$job_id]);
            header("Location: manage_jobs.php?success=4");
        }
        exit;
    } catch(PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get all job postings
try {
    $stmt = $conn->prepare("
        SELECT j.*, COUNT(ja.id) as application_count
        FROM job_postings j
        LEFT JOIN job_applications ja ON j.id = ja.job_id
        GROUP BY j.id
        ORDER BY j.created_at DESC
    ");
    $stmt->execute();
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Jobs - HR Management System</title>
    <link rel="stylesheet" href="../../css/fonts.css">
    <link rel="stylesheet" href="../../css/style.css">
    <link rel="stylesheet" href="../../css/grainee-theme.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        /* Edit form styles */
        .edit-job-form {
            display: none;
            background-color: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 20px;
            margin-top: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            z-index: 1;
        }
        
        .edit-job-form.active {
            display: block;
        }
        
        .edit-job-form .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .edit-job-form .form-group {
            flex: 1;
        }
        
        .edit-job-form .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 15px;
        }
        
        .edit-job-form .btn-cancel {
            background-color: #555;
        }
        
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-overlay.active {
            display: flex;
        }
        
        .modal-content {
            background-color: #1e1e1e;
            border-radius: 8px;
            padding: 20px;
            width: 400px;
            max-width: 90%;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .modal-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #fff;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: #aaa;
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        .modal-body {
            margin-bottom: 20px;
        }
        
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        /* Fix for flickering issue */
        .dashboard-body {
            overflow-x: hidden;
            position: relative;
        }
        
        .dashboard-content {
            position: relative;
            z-index: 1;
        }
        
        .job-card {
            position: relative;
            z-index: 1;
            transform: translateZ(0);
            backface-visibility: hidden;
            perspective: 1000px;
        }
        
        /* Prevent hardware acceleration issues */
        .main-navbar {
            transform: translateZ(0);
            backface-visibility: hidden;
            perspective: 1000px;
        }
        
        /* Fix for SVG filter causing flicker */
        svg[style*="position: absolute; width: 0; height: 0;"] {
            position: fixed !important;
            pointer-events: none;
        }
        
        /* Fix for bottom of page flickering */
        .jobs-list {
            padding-bottom: 50px;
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
                    <li><a href="manage_jobs.php" class="active">Jobs</a></li>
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
            <h1 class="page-title">Job Management</h1>
            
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
                        <?php 
                        $successMessage = "";
                        switch($_GET['success']) {
                            case 1:
                                $successMessage = "Job posted successfully!";
                                break;
                            case 2:
                                $successMessage = "Job updated successfully!";
                                break;
                            case 3:
                                $successMessage = "Job marked as closed (cannot delete jobs with applications).";
                                break;
                            case 4:
                                $successMessage = "Job deleted successfully!";
                                break;
                            default:
                                $successMessage = "Operation completed successfully!";
                        }
                        ?>
                        <span><?php echo $successMessage; ?></span>
                        <span class="close-notification">&times;</span>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <h2 class="card-title">Post a New Job</h2>
                <form action="manage_jobs.php" method="post" class="job-form">
                    <input type="hidden" name="action" value="post_job">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="title">Job Title</label>
                            <input type="text" id="title" name="title" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="department">Department</label>
                            <select id="department" name="department" required>
                                <option value="">Select Department</option>
                                <option value="IT">IT</option>
                                <option value="HR">HR</option>
                                <option value="Finance">Finance</option>
                                <option value="Marketing">Marketing</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="location">Location</label>
                            <input type="text" id="location" name="location" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="salary_range">Salary Range</label>
                            <input type="text" id="salary_range" name="salary_range" placeholder="e.g. $50,000 - $70,000">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="min_ats_score">Minimum ATS Score (%)</label>
                            <input type="number" id="min_ats_score" name="min_ats_score" min="0" max="100" value="60" required>
                            <small class="form-text">Minimum ATS score required for shortlisting (0-100)</small>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Job Description</label>
                        <textarea id="description" name="description" rows="5" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="requirements">Requirements</label>
                        <textarea id="requirements" name="requirements" rows="5" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="Open">Open</option>
                            <option value="Closed">Closed</option>
                            <option value="Draft">Draft</option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn">Post Job</button>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">All Job Listings</h2>
                    <div class="card-actions">
                        <input type="text" id="jobSearch" placeholder="Search jobs..." class="search-input">
                        <select id="jobFilter" class="filter-select">
                            <option value="all">All Jobs</option>
                            <option value="Open">Open</option>
                            <option value="Closed">Closed</option>
                            <option value="Draft">Draft</option>
                        </select>
                    </div>
                </div>
                
                <div class="jobs-list">
                    <?php if(count($jobs) > 0): ?>
                        <?php foreach($jobs as $job): ?>
                            <div class="job-card" data-job-id="<?php echo $job['id']; ?>">
                                <div class="job-header">
                                    <div class="job-title-section">
                                        <h3><?php echo $job['title']; ?></h3>
                                        <span class="job-department"><?php echo $job['department']; ?></span>
                                    </div>
                                    <div class="job-status <?php echo strtolower($job['status']); ?>">
                                        <?php echo $job['status']; ?>
                                    </div>
                                </div>
                                
                                <div class="job-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Location:</span>
                                        <span class="detail-value"><?php echo $job['location']; ?></span>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span class="detail-label">Posted:</span>
                                        <span class="detail-value"><?php echo date('M d, Y', strtotime($job['created_at'])); ?></span>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <span class="detail-label">Applications:</span>
                                        <span class="detail-value"><?php echo $job['application_count']; ?></span>
                                    </div>
                                    
                                    <?php if(!empty($job['salary_range'])): ?>
                                    <div class="detail-item">
                                        <span class="detail-label">Salary:</span>
                                        <span class="detail-value"><?php echo $job['salary_range']; ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="job-description">
                                    <p><?php echo substr($job['description'], 0, 150) . '...'; ?></p>
                                </div>
                                
                                <div class="job-actions">
                                    <button onclick="toggleEditForm(<?php echo $job['id']; ?>)" class="action-btn edit">Edit</button>
                                    <a href="manage_applications.php?job_id=<?php echo $job['id']; ?>" class="action-btn">View Applications</a>
                                    <button onclick="confirmDelete(<?php echo $job['id']; ?>, 'job')" class="action-btn delete">Delete</button>
                                </div>
                                
                                <!-- Edit Job Form (Hidden by default) -->
                                <div id="edit-form-<?php echo $job['id']; ?>" class="edit-job-form">
                                    <form action="manage_jobs.php" method="post" class="job-form">
                                        <input type="hidden" name="action" value="edit_job">
                                        <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="edit-title-<?php echo $job['id']; ?>">Job Title</label>
                                                <input type="text" id="edit-title-<?php echo $job['id']; ?>" name="title" value="<?php echo $job['title']; ?>" required>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label for="edit-department-<?php echo $job['id']; ?>">Department</label>
                                                <select id="edit-department-<?php echo $job['id']; ?>" name="department" required>
                                                    <option value="">Select Department</option>
                                                    <option value="IT" <?php echo ($job['department'] == 'IT') ? 'selected' : ''; ?>>IT</option>
                                                    <option value="HR" <?php echo ($job['department'] == 'HR') ? 'selected' : ''; ?>>HR</option>
                                                    <option value="Finance" <?php echo ($job['department'] == 'Finance') ? 'selected' : ''; ?>>Finance</option>
                                                    <option value="Marketing" <?php echo ($job['department'] == 'Marketing') ? 'selected' : ''; ?>>Marketing</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="edit-location-<?php echo $job['id']; ?>">Location</label>
                                                <input type="text" id="edit-location-<?php echo $job['id']; ?>" name="location" value="<?php echo $job['location']; ?>" required>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label for="edit-salary_range-<?php echo $job['id']; ?>">Salary Range</label>
                                                <input type="text" id="edit-salary_range-<?php echo $job['id']; ?>" name="salary_range" value="<?php echo $job['salary_range']; ?>" placeholder="e.g. $50,000 - $70,000">
                                            </div>
                                        </div>
                                        
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="edit-min_ats_score-<?php echo $job['id']; ?>">Minimum ATS Score (%)</label>
                                                <input type="number" id="edit-min_ats_score-<?php echo $job['id']; ?>" name="min_ats_score" value="<?php echo $job['min_ats_score']; ?>" min="0" max="100" required>
                                                <small class="form-text">Minimum ATS score required for shortlisting (0-100)</small>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="edit-description-<?php echo $job['id']; ?>">Job Description</label>
                                            <textarea id="edit-description-<?php echo $job['id']; ?>" name="description" rows="5" required><?php echo $job['description']; ?></textarea>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="edit-requirements-<?php echo $job['id']; ?>">Requirements</label>
                                            <textarea id="edit-requirements-<?php echo $job['id']; ?>" name="requirements" rows="5" required><?php echo $job['requirements']; ?></textarea>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="edit-status-<?php echo $job['id']; ?>">Status</label>
                                            <select id="edit-status-<?php echo $job['id']; ?>" name="status" required>
                                                <option value="Open" <?php echo ($job['status'] == 'Open') ? 'selected' : ''; ?>>Open</option>
                                                <option value="Closed" <?php echo ($job['status'] == 'Closed') ? 'selected' : ''; ?>>Closed</option>
                                                <option value="Draft" <?php echo ($job['status'] == 'Draft') ? 'selected' : ''; ?>>Draft</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-actions">
                                            <button type="button" class="btn btn-cancel" onclick="toggleEditForm(<?php echo $job['id']; ?>)">Cancel</button>
                                            <button type="submit" class="btn">Update Job</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-results">No jobs found</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirm Delete</h3>
                <button class="modal-close" onclick="closeDeleteModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this job? This action cannot be undone.</p>
                <p id="deleteWarning" style="color: #ff6b6b; margin-top: 10px; display: none;">
                    This job has applications. It will be marked as closed instead of being deleted.
                </p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-cancel" onclick="closeDeleteModal()">Cancel</button>
                <button id="confirmDeleteBtn" class="btn delete">Delete</button>
            </div>
        </div>
    </div>
    
    <script src="../../js/main.js"></script>
    <script>
        // Function to toggle edit form visibility
        function toggleEditForm(jobId) {
            const editForm = document.getElementById(`edit-form-${jobId}`);
            editForm.classList.toggle('active');
            
            // Scroll to the form if it's being shown
            if (editForm.classList.contains('active')) {
                // Use a smoother scroll with requestAnimationFrame
                requestAnimationFrame(() => {
                    editForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }
        }
        
        // Function to confirm delete
        function confirmDelete(jobId, type) {
            const modal = document.getElementById('deleteModal');
            const confirmBtn = document.getElementById('confirmDeleteBtn');
            const warningText = document.getElementById('deleteWarning');
            
            // Set the delete action
            confirmBtn.onclick = function() {
                window.location.href = `manage_jobs.php?delete=${jobId}`;
            };
            
            // Show warning if job has applications
            const jobCard = document.querySelector(`.job-card[data-job-id="${jobId}"]`);
            if (jobCard) {
                const applicationCountElement = jobCard.querySelector('.detail-value:nth-child(3)');
                if (applicationCountElement) {
                    const applicationCount = applicationCountElement.textContent.trim();
                    if (parseInt(applicationCount) > 0) {
                        warningText.style.display = 'block';
                    } else {
                        warningText.style.display = 'none';
                    }
                }
            }
            
            // Show the modal
            modal.classList.add('active');
        }
        
        // Function to close delete modal
        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.classList.remove('active');
        }
        
        // Close modal when clicking outside
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteModal();
            }
        });
        
        // Fix for flickering on scroll
        document.addEventListener('DOMContentLoaded', function() {
            // Apply hardware acceleration to elements that might cause flicker
            const elementsToOptimize = document.querySelectorAll('.job-card, .card, .dashboard-content, .main-navbar');
            elementsToOptimize.forEach(el => {
                el.style.transform = 'translateZ(0)';
                el.style.backfaceVisibility = 'hidden';
                el.style.perspective = '1000px';
            });
            
            // Optimize scroll performance
            let ticking = false;
            window.addEventListener('scroll', function() {
                if (!ticking) {
                    window.requestAnimationFrame(function() {
                        // This will run after the browser has optimized the scroll
                        ticking = false;
                    });
                    ticking = true;
                }
            });
            
            // Fix for SVG filter causing flicker
            const svgFilter = document.querySelector('svg[style*="position: absolute; width: 0; height: 0;"]');
            if (svgFilter) {
                svgFilter.style.position = 'fixed';
                svgFilter.style.pointerEvents = 'none';
            }
            
            // Fix for bottom of page flickering
            const jobsList = document.querySelector('.jobs-list');
            if (jobsList) {
                // Add a small padding to the bottom to prevent flickering
                jobsList.style.paddingBottom = '50px';
            }
        });
    </script>
    
    <?php include_once('../includes/admin_footer.php'); ?>
</body>
</html> 