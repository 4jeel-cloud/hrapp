<?php
require_once '../config.php';

// Check if user is logged in and is not an admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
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
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Initialize data arrays
$applications = [];
$user = [];
$selected_application = null;

// Debug: Check if view_id is set
$debug_view_id = isset($_GET['view_id']) ? $_GET['view_id'] : 'not set';
error_log("Debug: view_id = " . $debug_view_id);

// Get user's data
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user's applications with job details
    $stmt = $conn->prepare("
        SELECT a.*, j.title as job_title, j.department, j.location
        FROM job_applications a
        JOIN job_postings j ON a.job_id = j.id
        WHERE a.applicant_id = :user_id
        ORDER BY a.created_at DESC
    ");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if a specific application is requested
    if (isset($_GET['view_id'])) {
        $view_id = $_GET['view_id'];
        
        // Debug: Log the view_id
        error_log("Debug: Fetching application with ID = " . $view_id);
        
        try {
            // Get detailed application information
            $stmt = $conn->prepare("
                SELECT a.*, j.title as job_title, j.department, j.description as job_description,
                       j.requirements as job_requirements, j.location, j.salary_range,
                       u.email, u.first_name, u.last_name
                FROM job_applications a
                JOIN job_postings j ON a.job_id = j.id
                JOIN users u ON a.applicant_id = u.id
                WHERE a.id = :application_id AND a.applicant_id = :user_id
            ");
            $stmt->execute([
                'application_id' => $view_id,
                'user_id' => $_SESSION['user_id']
            ]);
            $selected_application = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Debug: Log if application was found
            if ($selected_application) {
                error_log("Debug: Application found with title = " . $selected_application['job_title']);
            } else {
                error_log("Debug: Application not found");
                
                // Check if the application exists at all
                $check_stmt = $conn->prepare("SELECT COUNT(*) FROM job_applications WHERE id = :application_id");
                $check_stmt->execute(['application_id' => $view_id]);
                $count = $check_stmt->fetchColumn();
                error_log("Debug: Number of applications with ID " . $view_id . " = " . $count);
            }
        } catch (PDOException $e) {
            error_log("Error fetching application details: " . $e->getMessage());
        }
        
        if (!$selected_application) {
            // If application not found or doesn't belong to user, redirect back
            header('Location: my_applications.php');
            exit();
        }
    }
    
} catch(PDOException $e) {
    error_log("Error: " . $e->getMessage());
    echo "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - HR Management System</title>
    <link rel="stylesheet" href="../../css/candidate-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css?family=Manrope:400,700|Montserrat:600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Applications Section Styles */
        .applications-section {
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            width: 98%;
        }
        
        .applications-header {
            margin-bottom: 2rem;
        }
        
        .applications-header h1 {
            color: var(--primary);
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-weight: 700;
            letter-spacing: -1px;
        }
        
        .applications-header p {
            color: var(--textDim);
            font-size: 1rem;
        }
        
        .applications-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 1.5rem;
        }
        
        .application-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .application-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }
        
        .application-title h3 {
            color: var(--primary);
            margin: 0;
            font-size: 1.3rem;
            font-weight: 600;
        }
        
        .application-department {
            color: var(--textDim);
            font-size: 0.9rem;
            margin-top: 0.3rem;
        }
        
        .application-status {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .application-status.pending {
            background-color: var(--yellow);
            color: #333;
        }
        
        .application-status.reviewed {
            background-color: #6FB1E4;
            color: white;
        }
        
        .application-status.interview {
            background-color: #9A66EB;
            color: white;
        }
        
        .application-status.rejected {
            background-color: var(--red);
            color: white;
        }
        
        .application-status.hired {
            background-color: var(--green);
            color: white;
        }
        
        .application-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .detail-item {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        
        .detail-label {
            color: var(--textDim);
            font-size: 0.8rem;
        }
        
        .detail-value {
            color: var(--text);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .application-actions {
            display: flex;
            gap: 0.8rem;
            margin-top: auto;
        }
        
        .action-btn {
            background-color: var(--primaryBg);
            color: var(--primaryFg);
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.8rem;
            box-shadow: 0px -2px 8px 0px var(--primaryHi) inset;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .action-btn:hover {
            transform: translateY(2px);
        }
        
        .no-applications {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .no-applications h3 {
            color: var(--primary);
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .no-applications p {
            color: var(--textDim);
            margin-bottom: 1.5rem;
        }
        
        .browse-jobs-btn {
            background-color: var(--primary);
            color: #333;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 20px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .browse-jobs-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 213, 115, 0.3);
        }
        
        @media screen and (max-width: 768px) {
            .applications-grid {
                grid-template-columns: 1fr;
            }
            
            .application-details {
                grid-template-columns: 1fr;
            }
            
            .application-actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        .debug-message {
            background-color: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 5px;
            padding: 10px;
            margin-top: 10px;
            color: #fff;
        }
        
        .debug-message p {
            margin: 5px 0;
        }
    </style>
    
    <?php
    // Include navbar styles
    define('INCLUDED', true);
    include_once('../includes/navbar_styles.php');
    ?>
</head>
<body>
    <?php
    // Include navbar
    include_once('../includes/navbar.php');
    ?>

    <!-- Grid background -->
    <div class="grid">
        <svg class="grid-svg" xmlns="http://www.w3.org/2000/svg" width="982" height="786" viewBox="0 0 982 786" fill="none">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M490 401V537H348.5V401H490ZM490 785.5V676H348.5V785.5H347.5V676H206V785.5H205V676H63.5V785.5H62.5V676H0V675H62.5V538H0V537H62.5V401H0V400H62.5V258H0V257H62.5V116H0V115H62.5V0H63.5V115L205 115V0H206V115L347.5 115V0H348.5V115H490V0H491V115L627.5 115V0H628.5V115H765V0H766V115L902.5 115V0H903.5V115H982V116H903.5V257H982V258H903.5V400H982V401H903.5V537H982V538H903.5V675H982V676H903.5V785.5H902.5V676H766V785.5H765V676H628.5V785.5H627.5V676H491V785.5H490ZM902.5 675V538H766V675H902.5ZM902.5 537V401H766V537H902.5ZM902.5 400V258H766V400H902.5ZM902.5 257V116L766 116V257H902.5ZM627.5 675H491V538H627.5V675ZM765 675H628.5V538H765V675ZM348.5 675H490V538H348.5V675ZM347.5 538V675H206V538H347.5ZM205 538V675H63.5V538H205ZM765 537V401H628.5V537H765ZM765 400V258H628.5V400H765ZM765 257V116H628.5V257H765ZM347.5 401V537H206V401H347.5ZM205 401V537H63.5V401H205ZM627.5 401V537H491V401H627.5ZM627.5 116L491 116V257H627.5V116ZM627.5 258H491V400H627.5V258ZM63.5 257V116L205 116V257H63.5ZM63.5 400V258H205V400H63.5ZM206 116V257H347.5V116L206 116ZM348.5 116V257H490V116H348.5ZM206 400V258H347.5V400H206ZM348.5 258V400H490V258H348.5Z" fill="url(#paint0_radial_1_8)" />
            <defs>
                <radialGradient id="paint0_radial_1_8" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(491 392.75) rotate(90) scale(513.25 679.989)">
                    <stop stop-color="white" stop-opacity="0.2" />
                    <stop offset="1" stop-color="#000" stop-opacity="0" />
                </radialGradient>
            </defs>
        </svg>
        <div class="blur"></div>
    </div>

    <!-- Decorative elements -->
    <svg class="top-right" width="219" height="147" viewBox="0 0 219 147" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect opacity="0.18" x="10.4252" y="75.8326" width="7.50168" height="7.50168" transform="rotate(110.283 10.4252 75.8326)" fill="#686868" stroke="white" stroke-width="1.22683" />
        <rect opacity="0.18" x="180.869" y="138.825" width="7.50168" height="7.50168" transform="rotate(110.283 180.869 138.825)" fill="#686868" stroke="white" stroke-width="1.22683" />
        <rect x="69.4713" y="-91.84" width="180.485" height="180.485" transform="rotate(20.2832 69.4713 -91.84)" stroke="white" stroke-opacity="0.1" stroke-width="1.22683" />
    </svg>

    <svg class="bottom-left" width="232" height="191" viewBox="0 0 232 191" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="50.5685" cy="172.432" r="112.068" stroke="white" stroke-opacity="0.09" />
        <g opacity="0.1">
            <path d="M26.4932 5.20547L228.856 172.432" stroke="#D9D9D9" />
            <rect x="22.4384" y="0.5" width="6.15753" height="6.15753" fill="#686868" stroke="white" />
            <rect x="224.801" y="169.027" width="6.15753" height="6.15753" fill="#686868" stroke="white" />
            <circle cx="121.819" cy="83.613" r="1.7774" fill="#323232" stroke="white" />
        </g>
    </svg>

    <div class="main-content">
        <section class="applications-section">
            <div class="applications-header">
                <h1>My Applications</h1>
                <p>Track the status of all your job applications in one place</p>
                
                <?php if (isset($_GET['view_id'])): ?>
                <div class="debug-message">
                    <p>Debug: View ID = <?php echo htmlspecialchars($_GET['view_id']); ?></p>
                    <?php if ($selected_application): ?>
                        <p>Application found: <?php echo htmlspecialchars($selected_application['job_title']); ?></p>
                    <?php else: ?>
                        <p>Application not found</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (count($applications) > 0): ?>
                <div class="applications-grid">
                    <?php foreach ($applications as $app): ?>
                        <div class="application-card">
                            <div class="application-header">
                                <div class="application-title">
                                    <h3><?php echo htmlspecialchars($app['job_title']); ?></h3>
                                    <div class="application-department"><?php echo htmlspecialchars($app['department']); ?></div>
                                </div>
                                <div class="application-status <?php echo strtolower($app['status']); ?>">
                                    <?php 
                                    switch($app['status']) {
                                        case 'pending':
                                            echo 'Under Review';
                                            break;
                                        case 'reviewed':
                                            echo 'Shortlisted';
                                            break;
                                        case 'interview':
                                            echo 'Interview Scheduled';
                                            if ($app['aptitude_test_score'] !== null) {
                                                echo ' (Score: ' . number_format($app['aptitude_test_score'], 1) . '%)';
                                            }
                                            break;
                                        case 'rejected':
                                            echo 'Not Selected';
                                            if ($app['aptitude_test_score'] !== null) {
                                                echo ' (Score: ' . number_format($app['aptitude_test_score'], 1) . '%)';
                                            }
                                            break;
                                        case 'hired':
                                            echo 'Hired';
                                            break;
                                        default:
                                            echo htmlspecialchars($app['status']);
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <div class="application-details">
                                <div class="detail-item">
                                    <span class="detail-label">Location</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($app['location']); ?></span>
                                </div>
                                
                                <div class="detail-item">
                                    <span class="detail-label">Applied On</span>
                                    <span class="detail-value"><?php echo date('M d, Y', strtotime($app['created_at'])); ?></span>
                                </div>
                                
                                <div class="detail-item">
                                    <span class="detail-label">Last Updated</span>
                                    <span class="detail-value"><?php echo date('M d, Y', strtotime($app['updated_at'])); ?></span>
                                </div>
                            </div>
                            
                            <?php if (!empty($app['admin_notes'])): ?>
                            <div class="admin-notes">
                                <span class="detail-label">Notes from HR</span>
                                <p><?php echo nl2br(htmlspecialchars($app['admin_notes'])); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <div class="application-actions">
                                <a href="browse_jobs.php?job_id=<?php echo $app['job_id']; ?>" class="action-btn">
                                    <i class="fas fa-eye"></i> View Job
                                </a>
                                <?php if ($app['status'] == 'reviewed'): ?>
                                    <a href="take_aptitude_test.php?application_id=<?php echo $app['id']; ?>" class="action-btn">
                                        <i class="fas fa-pencil-alt"></i> Take Aptitude Test
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-applications">
                    <h3>No Applications Yet</h3>
                    <p>You haven't applied to any jobs yet. Start your job search today!</p>
                    <a href="browse_jobs.php" class="browse-jobs-btn">
                        <i class="fas fa-search"></i> Browse Jobs
                    </a>
                </div>
            <?php endif; ?>
        </section>
    </div>
    
    <?php if ($selected_application): ?>
    <div class="application-details-modal" id="application-modal">
        <div class="details-card">
            <div class="header">
                <h1>Application Details</h1>
                <button class="back-btn" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="job-info">
                <h2><?php echo htmlspecialchars($selected_application['job_title']); ?></h2>
                <p class="department"><?php echo htmlspecialchars($selected_application['department']); ?></p>
                
                <div class="info-grid">
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Location: <?php echo htmlspecialchars($selected_application['location']); ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Salary: <?php echo htmlspecialchars($selected_application['salary_range']); ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Applied: <?php echo date('F j, Y', strtotime($selected_application['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-info-circle"></i>
                        <span>Status: <?php echo htmlspecialchars($selected_application['status']); ?></span>
                    </div>
                </div>
            </div>

            <div class="application-content">
                <h3>Job Description</h3>
                <div class="content-box">
                    <?php echo nl2br(htmlspecialchars($selected_application['job_description'])); ?>
                </div>

                <h3>Job Requirements</h3>
                <div class="content-box">
                    <?php echo nl2br(htmlspecialchars($selected_application['job_requirements'])); ?>
                </div>

                <h3>Your Application</h3>
                <div class="content-box">
                    <p><strong>Cover Letter:</strong></p>
                    <?php echo nl2br(htmlspecialchars($selected_application['cover_letter'])); ?>
                </div>

                <?php if ($selected_application['resume_path']): ?>
                <div class="resume-section">
                    <h3>Resume</h3>
                    <a href="../admin/download_resume.php?path=<?php echo urlencode($selected_application['resume_path']); ?>" class="resume-link">
                        <i class="fas fa-download"></i> Download Resume
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <style>
        /* Add styles for the application details modal */
        .application-details-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            overflow-y: auto;
            padding: 2rem;
        }
        
        .application-details-modal .details-card {
            background: var(--card-bg, #1a1a1a);
            border-radius: 15px;
            padding: 2rem;
            max-width: 900px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }
        
        .application-details-modal .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding-bottom: 1rem;
        }
        
        .application-details-modal .back-btn {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-color);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: background 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .application-details-modal .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .application-details-modal .job-info {
            margin-bottom: 2rem;
        }
        
        .application-details-modal .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .application-details-modal .info-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .application-details-modal .info-item i {
            color: var(--primary-color);
        }
        
        .application-details-modal .content-box {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
            white-space: pre-line;
        }
        
        .application-details-modal .resume-section {
            margin-top: 2rem;
        }
        
        .application-details-modal .resume-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }
        
        .application-details-modal .resume-link:hover {
            background: var(--primary-dark);
        }
    </style>
    
    <script>
        // Add smooth scrolling behavior
        document.addEventListener('DOMContentLoaded', function() {
            const menuItems = document.querySelectorAll('.menu');
            
            menuItems.forEach(item => {
                item.addEventListener('click', function() {
                    const text = this.textContent.toLowerCase();
                    
                    switch(text) {
                        case 'dashboard':
                            window.location.href = 'dashboard.php';
                            break;
                        case 'browse jobs':
                            window.location.href = 'browse_jobs.php';
                            break;
                        case 'applications':
                            window.location.href = 'my_applications.php';
                            break;
                        case 'profile':
                            window.location.href = 'profile.php';
                            break;
                    }
                });
            });
            
            // Check if we have a view_id parameter in the URL
            const urlParams = new URLSearchParams(window.location.search);
            const viewId = urlParams.get('view_id');
            
            if (viewId) {
                // If we have a view_id, show the modal
                const modal = document.getElementById('application-modal');
                if (modal) {
                    modal.style.display = 'flex';
                } else {
                    console.error('Modal element not found');
                }
            }
        });

        function closeModal() {
            const modal = document.getElementById('application-modal');
            if (modal) {
                modal.style.display = 'none';
                // Remove the view_id parameter from the URL without refreshing the page
                const url = new URL(window.location.href);
                url.searchParams.delete('view_id');
                window.history.pushState({}, '', url);
            } else {
                console.error('Modal element not found');
            }
        }
    </script>
</body>
</html> 