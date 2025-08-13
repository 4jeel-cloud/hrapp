<?php
// Enable error reporting and display
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Start output buffering
ob_start();

// Include config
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
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all open jobs
    $stmt = $pdo->query("SELECT * FROM job_postings WHERE status = 'open' ORDER BY created_at DESC");
    $availableJobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    error_log($error);
}

// Include navbar before any HTML output
include_once('../includes/navbar.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Jobs - HR Management System</title>
    <link rel="stylesheet" href="../../css/candidate-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css?family=Manrope:400,700|Montserrat:600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <?php
    // Include navbar styles
    define('INCLUDED', true);
    include_once('../includes/navbar_styles.php');
    ?>
    
    <style>
        /* Jobs Section Styles */
        .jobs-section {
            padding: 2rem;
            max-width: 1600px;
            margin: 0 auto;
            width: 98%;
        }

        .jobs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 2.5rem;
            margin-top: 2rem;
        }

        .job-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 1.8rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
        }

        .job-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .job-card h3 {
            color: var(--primary);
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .job-details {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
            margin-top: 0.6rem;
        }

        .job-detail {
            display: flex;
            align-items: center;
            color: var(--text);
            font-size: 1rem;
        }

        .job-detail i {
            margin-right: 0.8rem;
            color: var(--primary);
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        .job-description {
            color: var(--text);
            font-size: 1rem;
            line-height: 1.5;
            margin: 0.8rem 0;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .job-requirements {
            margin-top: 0.8rem;
        }

        .job-requirements h4 {
            color: var(--primary);
            font-size: 1.1rem;
            margin-bottom: 0.6rem;
            font-weight: 600;
        }

        .requirements-list {
            list-style-type: none;
            padding-left: 0;
            margin: 0;
        }

        .requirements-list li {
            font-size: 0.95rem;
            color: var(--text);
            margin-bottom: 0.4rem;
            padding-left: 1.5rem;
            position: relative;
            line-height: 1.4;
        }

        .requirements-list li:before {
            content: "•";
            color: var(--primary);
            position: absolute;
            left: 0;
            font-size: 1.2rem;
        }

        .job-actions {
            margin-top: auto;
            display: flex;
            gap: 1rem;
            padding-top: 1rem;
        }

        .job-actions a {
            flex: 1;
            text-align: center;
            padding: 0.8rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-weight: 500;
            font-size: 1rem;
        }

        .apply-btn {
            background: #2EE59D;
            color: #000;
        }

        .apply-btn:hover {
            background: #25c487;
            transform: translateY(-2px);
        }

        .search-filter {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .search-box {
            flex: 1;
            min-width: 300px;
        }

        .search-box input {
            width: 100%;
            padding: 0.8rem;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: var(--text);
        }

        .filter-dropdown {
            min-width: 200px;
        }

        .filter-dropdown select {
            width: 100%;
            padding: 0.8rem;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.5);
            color: var(--text);
            cursor: pointer;
        }

        .filter-dropdown select option {
            background: rgba(0, 0, 0, 0.9);
            color: var(--text);
            padding: 0.5rem;
        }

        .filter-dropdown select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .error-message {
            color: #ff4444;
            padding: 1rem;
            margin: 1rem 0;
            border: 1px solid #ff4444;
            border-radius: 8px;
            background: rgba(255, 68, 68, 0.1);
        }

        .no-jobs {
            grid-column: 1 / -1;
            text-align: center;
            padding: 2rem;
            color: var(--textDim);
            font-style: italic;
        }

        @media screen and (max-width: 768px) {
            .jobs-section {
                padding: 1rem;
                width: 100%;
            }

            .jobs-grid {
                grid-template-columns: 1fr;
            }

            .job-card {
                padding: 1.5rem;
            }
            
            .search-filter {
                flex-direction: column;
            }
            
            .search-box, .filter-dropdown {
                min-width: 100%;
            }
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            overflow-y: auto;
        }

        .modal-content {
            background: rgba(18, 18, 18, 0.95);
            margin: 2rem auto;
            padding: 2rem;
            border-radius: 15px;
            max-width: 800px;
            position: relative;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .close-modal {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            color: var(--text);
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .close-modal:hover {
            color: var(--primary);
        }

        .job-details-modal {
            color: var(--text);
        }

        .job-details-modal h2 {
            color: var(--primary);
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }

        .job-details-modal .detail-group {
            margin-bottom: 1.5rem;
        }

        .job-details-modal .detail-group h3 {
            color: var(--primary);
            margin-bottom: 0.5rem;
            font-size: 1.2rem;
        }

        .job-details-modal .detail-group p {
            color: var(--text);
            line-height: 1.6;
        }

        .job-details-modal .requirements-list {
            list-style-type: none;
            padding-left: 0;
        }

        .job-details-modal .requirements-list li {
            margin-bottom: 0.5rem;
            padding-left: 1.5rem;
            position: relative;
        }

        .job-details-modal .requirements-list li:before {
            content: "•";
            color: var(--primary);
            position: absolute;
            left: 0;
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .modal-actions .apply-btn {
            flex: 1;
            text-align: center;
            padding: 0.8rem;
            border-radius: 8px;
            background: #2EE59D;
            color: #000;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }

        .modal-actions .apply-btn:hover {
            background: #25c487;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <section class="jobs-section">
            <h1>Browse Jobs</h1>
            
            <?php if (isset($error)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="search-filter">
                <div class="search-box">
                    <input type="text" placeholder="Search jobs..." id="jobSearch">
                </div>
                <div class="filter-dropdown">
                    <select id="departmentFilter">
                        <option value="">All Departments</option>
                        <option value="IT">IT</option>
                        <option value="HR">HR</option>
                        <option value="Finance">Finance</option>
                        <option value="Marketing">Marketing</option>
                    </select>
                </div>
            </div>

            <div class="jobs-grid" id="jobsGrid">
                <?php if (isset($availableJobs) && count($availableJobs) > 0): ?>
                    <?php foreach ($availableJobs as $job): ?>
                        <div class="job-card" data-department="<?php echo htmlspecialchars($job['department']); ?>">
                            <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                            
                            <div class="job-details">
                                <div class="job-detail">
                                    <i class="fas fa-building"></i>
                                    <?php echo htmlspecialchars($job['department']); ?>
                                </div>
                                <div class="job-detail">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($job['location']); ?>
                                </div>
                                <div class="job-detail">
                                    <i class="fas fa-clock"></i>
                                    Posted <?php echo date('M d, Y', strtotime($job['created_at'])); ?>
                                </div>
                            </div>

                            <?php if (!empty($job['description'])): ?>
                                <div class="job-description">
                                    <?php echo htmlspecialchars($job['description']); ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($job['requirements'])): ?>
                                <div class="job-requirements">
                                    <h4>Requirements:</h4>
                                    <ul class="requirements-list">
                                        <?php 
                                        $requirements = explode("\n", $job['requirements']);
                                        foreach ($requirements as $req): 
                                            if (trim($req) !== ''):
                                        ?>
                                            <li><?php echo htmlspecialchars(trim($req)); ?></li>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <div class="job-actions">
                                <a href="apply_job.php?id=<?php echo $job['id']; ?>" class="apply-btn">Apply Now</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-jobs">No job openings available at the moment</div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <script>
        // Job search and filter functionality
        const jobSearch = document.getElementById('jobSearch');
        const departmentFilter = document.getElementById('departmentFilter');
        const jobsGrid = document.getElementById('jobsGrid');
        const jobCards = document.querySelectorAll('.job-card');

        function filterJobs() {
            const searchTerm = jobSearch.value.toLowerCase();
            const department = departmentFilter.value;

            jobCards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const description = card.querySelector('.job-description')?.textContent.toLowerCase() || '';
                const cardDepartment = card.dataset.department;

                const matchesSearch = title.includes(searchTerm) || description.includes(searchTerm);
                const matchesDepartment = !department || cardDepartment === department;

                if (matchesSearch && matchesDepartment) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        jobSearch.addEventListener('input', filterJobs);
        departmentFilter.addEventListener('change', filterJobs);
    </script>

    <?php
    // Include footer
    include_once(__DIR__ . '/../includes/footer.php');
    ?>
</body>
</html> 