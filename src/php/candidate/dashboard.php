<?php
require_once '../config.php';

// Check if user is logged in and is not an admin
checkCandidatePrivileges();

// Initialize statistics variables to prevent undefined variable warnings
$totalApplications = 0;
$shortlisted = 0;
$aptitudeTestTaken = 0;
$aptitudePassed = 0;
$aptitudeFailed = 0;

// Initialize data arrays
$applications = [];
$availableJobs = [];
$user = [];

// Get user's data
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get user's applications
    $stmt = $conn->prepare("
        SELECT a.*, j.title as job_title, j.department 
        FROM job_applications a
        JOIN job_postings j ON a.job_id = j.id
        WHERE a.applicant_id = :user_id
        ORDER BY a.created_at DESC
    ");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    
    // For debugging, let's print the query and session info
    // Comment out these lines once the issue is fixed
    echo "<!-- Debug info: user_id = " . $_SESSION['user_id'] . " -->";
    
    // Execute with error catching to better identify the problem
    try {
        $stmt->execute();
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "<!-- Application query error: " . $e->getMessage() . " -->";
        $applications = [];
        
        // Try with a simplified query to verify table structure
        try {
            $debugStmt = $conn->prepare("DESCRIBE job_applications");
            $debugStmt->execute();
            $columns = $debugStmt->fetchAll(PDO::FETCH_ASSOC);
            echo "<!-- Table columns: ";
            foreach ($columns as $col) {
                echo $col['Field'] . ", ";
            }
            echo " -->";
        } catch (PDOException $e2) {
            echo "<!-- Debug query error: " . $e2->getMessage() . " -->";
        }
    }
    
    // Get available jobs
    $stmt = $conn->prepare("
        SELECT * FROM job_postings 
        WHERE status = 'open' 
        ORDER BY created_at DESC 
        LIMIT 2
    ");
    $stmt->execute();
    $availableJobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get application statistics for dashboard
    $totalApplications = count($applications);
    
    // Count applications by status
    foreach ($applications as $app) {
        if ($app['status'] == 'reviewed' || $app['status'] == 'interviewed' || $app['status'] == 'offered') {
            $shortlisted++;
        }
        if ($app['aptitude_test_score'] !== null) {
            $aptitudeTestTaken++;
            if ($app['aptitude_test_score'] >= 70) {
                $aptitudePassed++;
            } else {
                $aptitudeFailed++;
            }
        }
    }
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Dashboard - HR Management System</title>
    <link rel="stylesheet" href="../../css/candidate-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css?family=Manrope:400,700|Montserrat:600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js for circular diagrams -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Styles for statistics dashboard */
        .stats-dashboard {
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin: 4rem auto;
            width: 80%;
            max-width: 1200px;
        }
        
        .stats-dashboard h2 {
            color: var(--primary);
            font-size: 1.8rem;
            margin-bottom: 2rem;
            font-weight: 700;
            letter-spacing: -1px;
        }
        
        .stats-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .stats-charts {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            justify-content: center;
        }
        
        .chart-container {
            position: relative;
            width: 200px;
            height: 200px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .chart-label {
            margin-top: 1rem;
            text-align: center;
            font-size: 0.9rem;
            color: var(--textDim);
        }
        
        .stats-info {
            background-color: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .stats-info h3 {
            color: var(--primary);
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }
        
        .stat-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.2rem;
            padding-bottom: 0.8rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .stat-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .stat-label {
            color: var(--text);
            font-size: 0.9rem;
        }
        
        .stat-value {
            color: var(--primary);
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .stats-message {
            grid-column: 1 / -1;
            text-align: center;
            margin-top: 1rem;
            color: var(--textDim);
            font-size: 0.9rem;
            font-style: italic;
        }
        
        @media screen and (max-width: 900px) {
            .stats-content {
                grid-template-columns: 1fr;
            }
            
            .stats-charts {
                order: 2;
            }
            
            .stats-info {
                order: 1;
            }
        }
        
        /* Footer styles */
        :root {
            --m: 3rem;
        }

        footer {
            margin-top: 4rem;
            width: 100%;
            min-height: 30vh;
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: flex-start;
            padding: 3rem 10%;
            position: relative;
            font-family: inherit;
            color: #d5d5d5;
            gap: 2rem;
            background: linear-gradient(
                rgba(0, 0, 0, 0.95) 0%,
                rgb(0, 0, 0) 100%
            );
        }

        .footer-col {
            flex-direction: column;
            align-items: flex-start;
            justify-content: flex-start;
            padding: 1.5rem;
            width: 28%;
            background-color: rgba(18, 18, 18, 0.5);
            border-radius: 15px;
        }

        .footer-col:first-child {
            background-color: transparent;
        }

        .footer-col h3 {
            font-weight: 500;
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: #2EE59D;
        }

        .footer-col p {
            color: #d5d5d5;
            font-size: 0.9rem;
            margin: 0.5rem 0;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .footer-col p:hover {
            color: #2EE59D;
        }

        .footer-copyright {
            color: #808080;
            font-size: 0.8rem;
            margin-top: 1.5rem;
        }

        @media screen and (max-width: 768px) {
            footer {
                flex-direction: column;
                padding: 2rem 1.5rem;
                gap: 1rem;
            }
            .footer-col {
                width: 100%;
            }
        }

        /* Animation Container Styles */
        .animation-container {
            width: 100%;
            height: 100vh;
            background: transparent;
            overflow: hidden;
            margin: 2rem 0;
            position: relative;
        }

        .animation-container svg {
            width: 100%;
            height: 100%;
        }

        .animation-container text {
            font-family: "Montserrat", sans-serif;
            font-weight: 900;
            font-style: normal;
            filter: drop-shadow(0 0 10px rgba(255, 255, 255, 0.3));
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
        <!-- Welcome section -->
        <section class="welcome-section">
            <div class="title">
                <p>Welcome</p>
                <p><?php echo $user['fullname']; ?></p>
                <p>to hrflow</p>
            </div>

            <!-- Action buttons -->
            <a href="browse_jobs.php" class="button first">
                <button>Browse Jobs</button>
                <span></span>
            </a>

            <a href="my_applications.php" class="button sec">
                <button>My Applications</button>
                <span></span>
            </a>

            <a href="profile.php" class="button third">
                <button>Update Profile</button>
                <span></span>
            </a>
            
            <!-- Scroll indicator -->
            <div class="scroll-indicator">
                <div>Scroll down for more</div>
                <i class="fas fa-chevron-down"></i>
            </div>
        </section>
    </div>

    <!-- Application Statistics Dashboard -->
    <section class="stats-dashboard">
        <h2>Your Application Statistics</h2>
        
        <div class="stats-content">
            <div class="stats-charts">
                <?php if ($totalApplications > 0): ?>
                <div class="chart-container">
                    <canvas id="applicationStatusChart"></canvas>
                    <div class="chart-label">Application Status</div>
                </div>
                
                <div class="chart-container">
                    <canvas id="aptitudeTestChart"></canvas>
                    <div class="chart-label">Aptitude Tests</div>
                </div>
                <?php else: ?>
                <div class="stats-message">
                    <p>You haven't applied to any jobs yet. Start applying to see your statistics here!</p>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="stats-info">
                <h3>Application Summary</h3>
                
                <div class="stat-item">
                    <div class="stat-label">Total Applications</div>
                    <div class="stat-value"><?php echo $totalApplications; ?></div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-label">Shortlisted</div>
                    <div class="stat-value"><?php echo $shortlisted; ?></div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-label">Success Rate</div>
                    <div class="stat-value">
                        <?php 
                        echo $totalApplications > 0 
                            ? round(($shortlisted / $totalApplications) * 100) . '%' 
                            : 'N/A'; 
                        ?>
                    </div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-label">Aptitude Tests Taken</div>
                    <div class="stat-value"><?php echo $aptitudeTestTaken; ?></div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-label">Aptitude Tests Passed</div>
                    <div class="stat-value"><?php echo $aptitudePassed; ?></div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-label">Aptitude Tests Failed</div>
                    <div class="stat-value"><?php echo $aptitudeFailed; ?></div>
                </div>
                
                <div class="stat-item">
                    <div class="stat-label">Aptitude Success Rate</div>
                    <div class="stat-value">
                        <?php 
                        echo $aptitudeTestTaken > 0 
                            ? round(($aptitudePassed / $aptitudeTestTaken) * 100) . '%' 
                            : 'N/A'; 
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Dashboard content section -->
    <section class="dashboard-content">
        <h1>Your Dashboard</h1>
        
        <div class="card">
            <h2 class="card-title">Recent Applications</h2>
            <table>
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Department</th>
                        <th>Applied Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (count($applications) > 0) {
                        foreach ($applications as $app) {
                            echo "<tr>";
                            echo "<td>" . $app['job_title'] . "</td>";
                            echo "<td>" . $app['department'] . "</td>";
                            echo "<td>" . date('M d, Y', strtotime($app['created_at'])) . "</td>";
                            echo "<td>" . $app['status'] . "</td>";
                            echo "<td>
                                    <a href='view_application.php?id=" . $app['id'] . "' class='action-btn'>View</a>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5'>You haven't applied to any jobs yet</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <div class="view-all-link">
                <a href="my_applications.php">View All Applications</a>
            </div>
        </div>
        
        <div class="card">
            <h2 class="card-title">Latest Job Openings</h2>
            <table>
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Department</th>
                        <th>Posted Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (count($availableJobs) > 0) {
                        foreach ($availableJobs as $job) {
                            echo "<tr>";
                            echo "<td>" . $job['title'] . "</td>";
                            echo "<td>" . $job['department'] . "</td>";
                            echo "<td>" . date('M d, Y', strtotime($job['created_at'])) . "</td>";
                            echo "<td>
                                    <a href='browse_jobs.php' class='action-btn'>Details</a>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4'>No job openings available at the moment</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <div class="view-all-link">
                <a href="browse_jobs.php">Browse All Jobs</a>
            </div>
        </div>
    </section>

    <!-- Animation Section -->
    <div class="animation-container">
        <svg viewBox="0 0 1280 720">
            <mask id="maskLeft">
                <rect x="-50%" width="100%" height="100%" fill="#fff"/>
            </mask>
            <mask id="maskRight">
                <rect x="50%" width="100%" height="100%" fill="#fff"/>
            </mask>
            <g font-size="150">
                <g mask="url(#maskLeft)" fill="#fff" class="left">
                    <text y="120">STREAMLINE</text>
                    <text y="250">YOUR</text>
                    <text y="380">WORK</text>
                </g>
                <g mask="url(#maskRight)" fill="#aaa" class="right">
                    <text y="120">STREAMLINE</text>
                    <text y="250">YOUR</text>
                    <text y="380">WORK</text>
                </g>
            </g>
        </svg>
    </div>

    <footer>
        <div class="footer-col">
            <h3>HRFlow</h3>
            <p>Made by HRFlow Team</p>
            <p class="footer-copyright">2024 © All Rights Reserved</p>
        </div>
        <div class="footer-col">
            <h3>About</h3>
            <p>Our mission</p>
            <p>Privacy Policy</p>
            <p>Terms of service</p>
            <p>Contact Us</p>
        </div>
        <div class="footer-col">
            <h3>Resources</h3>
            <p>Career Guide</p>
            <p>Interview Tips</p>
            <p>Resume Builder</p>
            <p>Job Search</p>
        </div>
    </footer>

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
            
            // Scroll indicator click handler
            document.querySelector('.scroll-indicator').addEventListener('click', function() {
                document.querySelector('.stats-dashboard').scrollIntoView({
                    behavior: 'smooth'
                });
            });
            
            <?php if ($totalApplications > 0): ?>
            // Initialize charts
            const statusCtx = document.getElementById('applicationStatusChart').getContext('2d');
            const aptitudeCtx = document.getElementById('aptitudeTestChart').getContext('2d');
            
            // Application Status Chart
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'Shortlisted', 'Rejected'],
                    datasets: [{
                        data: [
                            <?php 
                            $pending = $totalApplications - $shortlisted;
                            $rejected = 0;
                            foreach ($applications as $app) {
                                if ($app['status'] == 'rejected') {
                                    $rejected++;
                                    $pending--;
                                }
                            }
                            echo $pending . ', ' . $shortlisted . ', ' . $rejected;
                            ?>
                        ],
                        backgroundColor: [
                            'rgba(255, 206, 86, 0.7)',
                            'rgba(46, 213, 115, 0.7)',
                            'rgba(255, 71, 87, 0.7)'
                        ],
                        borderColor: [
                            'rgba(255, 206, 86, 1)',
                            'rgba(46, 213, 115, 1)',
                            'rgba(255, 71, 87, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: 'rgba(255, 255, 255, 0.7)',
                                font: {
                                    size: 10
                                }
                            }
                        }
                    }
                }
            });
            
            // Aptitude Test Chart
            new Chart(aptitudeCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Not Taken', 'Passed (≥70%)', 'Failed (<70%)'],
                    datasets: [{
                        data: [
                            <?php echo $totalApplications - $aptitudeTestTaken; ?>, 
                            <?php echo $aptitudePassed; ?>, 
                            <?php echo $aptitudeFailed; ?>
                        ],
                        backgroundColor: [
                            'rgba(153, 102, 255, 0.7)',
                            'rgba(46, 213, 115, 0.7)',
                            'rgba(255, 71, 87, 0.7)'
                        ],
                        borderColor: [
                            'rgba(153, 102, 255, 1)',
                            'rgba(46, 213, 115, 1)',
                            'rgba(255, 71, 87, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: 'rgba(255, 255, 255, 0.7)',
                                font: {
                                    size: 10
                                }
                            }
                        }
                    }
                }
            });
            <?php endif; ?>
        });
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script>
        const tl = gsap.timeline({
            defaults: {
                duration: 2,
                yoyo: true,
                ease: 'power2.inOut'
            }
        })
        .fromTo('.left, .right', {
            svgOrigin: '640 500',
            skewY: (i) => [-30, 15][i],
            scaleX: (i) => [0.6, 0.85][i],
            x: 200
        }, {
            skewY: (i) => [-15, 30][i],
            scaleX: (i) => [0.85, 0.6][i],  
            x: -200
        })
        .play(0.5);

        const tl2 = gsap.timeline();

        document.querySelectorAll('.animation-container text').forEach((t, i) => {
            tl2.add(
                gsap.fromTo(t, {
                    xPercent: -100,
                    x: 700
                }, {
                    duration: 1,
                    xPercent: 0,
                    x: 575,
                    ease: 'sine.inOut'
                })
                , i % 3 * 0.2)
        });

        window.onpointermove = (e) => {
            tl.pause();
            tl2.pause();
            gsap.to([tl, tl2], {
                duration: 2,
                ease: 'power4',
                progress: e.x / innerWidth
            });
        };
    </script>
</body>
</html> 