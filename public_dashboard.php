<?php
// Public Dashboard - No authentication required
// This is the main entry point for the GitHub demo version

require_once 'src/php/config_public.php';
require_once 'src/php/sample_data.php';

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$department = isset($_GET['department']) ? trim($_GET['department']) : '';
$location = isset($_GET['location']) ? trim($_GET['location']) : '';
$job_type = isset($_GET['job_type']) ? trim($_GET['job_type']) : '';

// Initialize data arrays
$jobs = [];
$stats = [];
$departments = [];
$locations = [];
$job_types = ['Full-time', 'Part-time', 'Contract', 'Internship'];

try {
    if (isDatabaseAvailable()) {
        // Use database data
        $conn = getConnection();
        
        // Build job query with filters
        $where_conditions = ["status = 'open'"];
        $params = [];
        
        if (!empty($search)) {
            $where_conditions[] = "(title LIKE :search OR description LIKE :search)";
            $params['search'] = '%' . $search . '%';
        }
        
        if (!empty($department)) {
            $where_conditions[] = "department = :department";
            $params['department'] = $department;
        }
        
        if (!empty($location)) {
            $where_conditions[] = "location = :location";
            $params['location'] = $location;
        }
        
        if (!empty($job_type)) {
            $where_conditions[] = "job_type = :job_type";
            $params['job_type'] = $job_type;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        // Get filtered jobs
        $stmt = $conn->prepare("
            SELECT id, title, department, location, description, requirements, 
                   salary_range, job_type, created_at, status
            FROM job_postings 
            WHERE $where_clause
            ORDER BY created_at DESC
        ");
        $stmt->execute($params);
        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get statistics
        $stmt = $conn->prepare("SELECT COUNT(*) FROM job_postings WHERE status = 'open'");
        $stmt->execute();
        $total_jobs = $stmt->fetchColumn();
        
        $stmt = $conn->prepare("SELECT DISTINCT department FROM job_postings WHERE status = 'open' ORDER BY department");
        $stmt->execute();
        $departments = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt = $conn->prepare("SELECT DISTINCT location FROM job_postings WHERE status = 'open' ORDER BY location");
        $stmt->execute();
        $locations = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $stats = [
            'total_jobs' => $total_jobs,
            'departments' => $departments,
            'locations' => $locations,
            'total_departments' => count($departments),
            'total_locations' => count($locations)
        ];
        
    } else {
        // Use sample data
        $jobs = getFilteredSampleJobs($search, $department, $location, $job_type);
        $stats = getSampleStats();
        $departments = $stats['departments'];
        $locations = $stats['locations'];
    }
    
} catch (Exception $e) {
    // Fallback to sample data on any error
    $jobs = getFilteredSampleJobs($search, $department, $location, $job_type);
    $stats = getSampleStats();
    $departments = $stats['departments'];
    $locations = $stats['locations'];
    error_log("Error in public dashboard: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HRFlow - HR Management System Demo</title>
    <meta name="description" content="Professional HR Management System - Portfolio Demo by [Your Name]">
    <meta name="keywords" content="HR Management, Job Portal, Portfolio, Web Development">
    
    <!-- Existing stylesheets -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="src/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Demo-specific styles */
        .demo-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            text-align: center;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .demo-banner h4 {
            margin: 0;
            font-size: 1rem;
            font-weight: 500;
        }
        
        .demo-banner a {
            color: #fff;
            text-decoration: underline;
            font-weight: 600;
        }
        
        .public-dashboard {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem 0;
        }
        
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .dashboard-header {
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }
        
        .dashboard-header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .dashboard-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 2rem;
        }
        
        .login-access {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 0.8rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }
        
        .login-access:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .stats-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            text-align: center;
            padding: 1.5rem;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .search-filters {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 1rem;
            align-items: end;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 0.8rem;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .search-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.8rem 2rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .search-btn:hover {
            transform: translateY(-2px);
        }
        
        .jobs-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .jobs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .job-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 2rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #e1e5e9;
        }
        
        .job-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .job-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .job-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: #666;
        }
        
        .job-meta span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .job-description {
            color: #555;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .job-salary {
            font-weight: 600;
            color: #28a745;
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }
        
        .job-date {
            font-size: 0.8rem;
            color: #999;
            margin-bottom: 1rem;
        }
        
        .apply-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
            width: 100%;
        }
        
        .apply-btn:hover {
            transform: translateY(-2px);
        }
        
        .no-jobs {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .no-jobs i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-header h1 {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
            
            .jobs-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Demo Banner -->
    <div class="demo-banner">
        <h4>🚀 Portfolio Demo - HR Management System | <a href="https://github.com/yourusername/hr-management" target="_blank">View on GitHub</a> | <a href="login.html">Admin Login</a></h4>
    </div>

    <div class="public-dashboard">
        <div class="dashboard-container">
            <!-- Header -->
            <div class="dashboard-header">
                <h1>HRFlow</h1>
                <p>Professional HR Management System</p>
                <a href="login.html" class="login-access">
                    <i class="fas fa-sign-in-alt"></i> Login for Full Access
                </a>
            </div>

            <!-- Statistics -->
            <div class="stats-section">
                <h2 style="text-align: center; margin-bottom: 2rem; color: #333;">Company Overview</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_jobs']; ?></div>
                        <div class="stat-label">Open Positions</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_departments']; ?></div>
                        <div class="stat-label">Departments</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_locations']; ?></div>
                        <div class="stat-label">Locations</div>
                    </div>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="search-filters">
                <h3 style="margin-bottom: 1.5rem; color: #333;">Find Your Perfect Job</h3>
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label for="search">Search Jobs</label>
                            <input type="text" id="search" name="search" placeholder="Job title or keywords..." value="<?php echo sanitizeOutput($search); ?>">
                        </div>
                        <div class="filter-group">
                            <label for="department">Department</label>
                            <select id="department" name="department">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo sanitizeOutput($dept); ?>" <?php echo $department === $dept ? 'selected' : ''; ?>>
                                        <?php echo sanitizeOutput($dept); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="location">Location</label>
                            <select id="location" name="location">
                                <option value="">All Locations</option>
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?php echo sanitizeOutput($loc); ?>" <?php echo $location === $loc ? 'selected' : ''; ?>>
                                        <?php echo sanitizeOutput($loc); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="job_type">Job Type</label>
                            <select id="job_type" name="job_type">
                                <option value="">All Types</option>
                                <?php foreach ($job_types as $type): ?>
                                    <option value="<?php echo sanitizeOutput($type); ?>" <?php echo $job_type === $type ? 'selected' : ''; ?>>
                                        <?php echo sanitizeOutput($type); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>

            <!-- Job Listings -->
            <div class="jobs-section">
                <h3 style="margin-bottom: 2rem; color: #333;">
                    Available Positions 
                    <?php if (!empty($search) || !empty($department) || !empty($location) || !empty($job_type)): ?>
                        <span style="font-size: 0.8em; color: #666;">(<?php echo count($jobs); ?> results)</span>
                    <?php endif; ?>
                </h3>
                
                <?php if (count($jobs) > 0): ?>
                    <div class="jobs-grid">
                        <?php foreach ($jobs as $job): ?>
                            <div class="job-card">
                                <div class="job-title"><?php echo sanitizeOutput($job['title']); ?></div>
                                <div class="job-meta">
                                    <span><i class="fas fa-building"></i> <?php echo sanitizeOutput($job['department']); ?></span>
                                    <span><i class="fas fa-map-marker-alt"></i> <?php echo sanitizeOutput($job['location']); ?></span>
                                    <span><i class="fas fa-clock"></i> <?php echo sanitizeOutput($job['job_type']); ?></span>
                                </div>
                                <div class="job-description">
                                    <?php echo sanitizeOutput(substr($job['description'], 0, 150)) . '...'; ?>
                                </div>
                                <?php if (!empty($job['salary_range'])): ?>
                                    <div class="job-salary">
                                        <i class="fas fa-dollar-sign"></i> <?php echo sanitizeOutput($job['salary_range']); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="job-date">
                                    Posted: <?php echo formatDate($job['created_at']); ?>
                                </div>
                                <button class="apply-btn" onclick="showLoginPrompt()">
                                    <i class="fas fa-paper-plane"></i> Apply Now
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-jobs">
                        <i class="fas fa-search"></i>
                        <h3>No jobs found</h3>
                        <p>Try adjusting your search criteria or browse all available positions.</p>
                        <a href="?" style="color: #667eea; text-decoration: none; font-weight: 600;">
                            <i class="fas fa-refresh"></i> View All Jobs
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function showLoginPrompt() {
            if (confirm('To apply for this position, you need to create an account or login. Would you like to go to the login page?')) {
                window.location.href = 'login.html';
            }
        }
        
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Animate job cards on scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);
            
            // Initially hide job cards
            document.querySelectorAll('.job-card').forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                observer.observe(card);
            });
        });
    </script>
</body>
</html>