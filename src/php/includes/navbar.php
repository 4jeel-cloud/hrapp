<?php
// Define the base URL for the application
$base_url = 'http://localhost/hrapp';
$current_path = $_SERVER['PHP_SELF'];
$is_candidate = strpos($current_path, '/candidate/') !== false;

// Set the appropriate base path
if ($is_candidate) {
    $base_path = $base_url . '/src/php/candidate';
} else {
    $base_path = $base_url . '/src/php';
}
?>
<!-- Modern navbar with logout button -->
<nav>
    <div class="nav-container">
        <div class="nav-left">
            <a href="<?php echo $base_path; ?>/dashboard.php" class="sitename">hrflow</a>
        </div>
        
        <div class="nav-center">
            <a href="<?php echo $base_path; ?>/dashboard.php" class="menu">Dashboard</a>
            <a href="<?php echo $base_path; ?>/browse_jobs.php" class="menu">Browse Jobs</a>
            <a href="<?php echo $base_path; ?>/my_applications.php" class="menu">Applications</a>
            <a href="<?php echo $base_path; ?>/resume_checker.php" class="menu">Resume Checker</a>
            <a href="<?php echo $base_path; ?>/feedback.php" class="menu">Feedback</a>
            <a href="<?php echo $base_path; ?>/profile.php" class="menu">Profile</a>
        </div>
        
        <div class="nav-right">
            <a href="<?php echo $base_url; ?>/src/php/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
</nav> 