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

// Check if application_id is provided
if (!isset($_GET['application_id'])) {
    header('Location: my_applications.php');
    exit();
}

$application_id = $_GET['application_id'];

try {
    // Get application and test details
    $stmt = $conn->prepare("
        SELECT ja.*, j.title, j.department, j.id as job_id, u.email
        FROM job_applications ja
        JOIN job_postings j ON ja.job_id = j.id
        JOIN users u ON ja.applicant_id = u.id
        WHERE ja.id = :application_id AND ja.applicant_id = :user_id
    ");
    $stmt->execute([
        'application_id' => $application_id,
        'user_id' => $_SESSION['user_id']
    ]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application || $application['aptitude_test_score'] === null) {
        header('Location: my_applications.php');
        exit();
    }

    // Get test questions and answers
    $question_type = ($application['department'] == 'IT') ? 'technical' : 'non_technical';
    $stmt = $conn->prepare("
        SELECT * FROM aptitude_questions 
        WHERE question_type = :question_type 
        ORDER BY RAND() 
        LIMIT 20
    ");
    $stmt->execute(['question_type' => $question_type]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate pass/fail
    $passed = $application['aptitude_test_score'] >= 70;
    $score = $application['aptitude_test_score'];

    // Send email notification
    if ($passed) {
        $subject = "Congratulations! You've Passed the Aptitude Test";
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
                        <h1>Congratulations!</h1>
                    </div>
                    <div class='content'>
                        <p>Dear Applicant,</p>
                        <p>We are pleased to inform you that you have successfully passed the aptitude test for the position of {$application['title']} with a score of " . number_format($score, 1) . "%. This is an excellent achievement!</p>
                        <p>Your strong performance demonstrates your potential to excel in this role. Your application has been moved to the interview stage, and our HR team will contact you within 2-3 business days to schedule an interview.</p>
                        <p>In preparation for the interview, we recommend reviewing the job description and preparing examples of your relevant experience and skills.</p>
                        <p>Best regards,<br>HR Team</p>
                    </div>
                    <div class='footer'>
                        <p>This is an automated message. Please do not reply to this email.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
    } else {
        $subject = "Aptitude Test Results";
        $message = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: #ff4757; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background: #f9f9f9; }
                    .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>Test Results</h1>
                    </div>
                    <div class='content'>
                        <p>Dear Applicant,</p>
                        <p>Thank you for taking the aptitude test for the position of {$application['title']}. Your score was " . number_format($score, 1) . "%.</p>
                        <p>While you didn't pass this time, we encourage you to view this as a learning opportunity. We recommend:</p>
                        <ul>
                            <li>Reviewing the test material and identifying areas for improvement</li>
                            <li>Practicing similar aptitude questions to enhance your skills</li>
                            <li>Exploring other positions that might better match your current skill set</li>
                        </ul>
                        <p>We appreciate your interest in our company and encourage you to apply for future opportunities that align with your skills and experience.</p>
                        <p>Best regards,<br>HR Team</p>
                    </div>
                    <div class='footer'>
                        <p>This is an automated message. Please do not reply to this email.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
    }

    // Send email
    require_once '../email_config.php';
    require_once '../send_email.php';
    
    // Send email using PHPMailer
    $email_sent = send_email(
        $application['email'],
        $subject,
        $message,
        strip_tags($message) // Plain text version
    );
    
    if (!$email_sent) {
        error_log("Failed to send test results email to: " . $application['email']);
    }

} catch(PDOException $e) {
    error_log("Error: " . $e->getMessage());
    header('Location: my_applications.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Results - HR Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #000000;
            color: #fff;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        .results-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: #1a1a1a;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .results-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #333;
        }

        .results-header h1 {
            color: #ffcc4d;
            margin-bottom: 1rem;
        }

        .test-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .info-card {
            background: #333;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
        }

        .info-card .label {
            color: #ffcc4d;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .info-card .value {
            font-size: 1.2rem;
            font-weight: 500;
        }

        .score-display {
            text-align: center;
            margin: 2rem 0;
            padding: 2rem;
            background: #333;
            border-radius: 12px;
        }

        .score-display .score {
            font-size: 3rem;
            font-weight: 700;
            color: #ffcc4d;
            margin-bottom: 1rem;
        }

        .score-display .status {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .message-box {
            padding: 2rem;
            margin: 2rem 0;
            border-radius: 12px;
            text-align: center;
        }

        .message-box.passed {
            background: rgba(46, 213, 115, 0.1);
            border: 1px solid #2ed573;
        }

        .message-box.failed {
            background: rgba(255, 71, 87, 0.1);
            border: 1px solid #ff4757;
        }

        .message-box h2 {
            margin-bottom: 1rem;
            color: #ffcc4d;
        }

        .message-box p {
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #ffcc4d;
            color: #000;
        }

        .btn-secondary {
            background: #333;
            color: #fff;
            border: 1px solid #444;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body>
    <div class="results-container">
        <div class="results-header">
            <h1>Test Results</h1>
        </div>

        <div class="test-info">
            <div class="info-card">
                <div class="label">Job Title</div>
                <div class="value"><?php echo htmlspecialchars($application['title']); ?></div>
            </div>
            <div class="info-card">
                <div class="label">Department</div>
                <div class="value"><?php echo htmlspecialchars($application['department']); ?></div>
            </div>
            <div class="info-card">
                <div class="label">Test Type</div>
                <div class="value"><?php echo ucfirst($question_type); ?></div>
            </div>
        </div>

        <div class="score-display">
            <div class="score"><?php echo number_format($score, 1); ?>%</div>
            <div class="status"><?php echo $passed ? 'Passed' : 'Not Passed'; ?></div>
        </div>

        <div class="message-box <?php echo $passed ? 'passed' : 'failed'; ?>">
            <h2><?php echo $passed ? 'Congratulations!' : 'Keep Going!'; ?></h2>
            <?php if ($passed): ?>
                <p>You've successfully passed the aptitude test! Your score of <?php echo number_format($score, 1); ?>% demonstrates your strong understanding of the required skills.</p>
                <p>We'll be in touch shortly to discuss the next steps in the interview process.</p>
            <?php else: ?>
                <p>While you didn't pass this time, don't be discouraged. Your score of <?php echo number_format($score, 1); ?>% shows you're on the right track.</p>
                <p>We encourage you to review the material and try again in the future. Every attempt is a learning opportunity.</p>
            <?php endif; ?>
        </div>

        <div class="action-buttons">
            <a href="my_applications.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Applications
            </a>
            <?php if (!$passed): ?>
                <a href="browse_jobs.php" class="btn btn-secondary">
                    <i class="fas fa-search"></i> Browse Other Jobs
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 