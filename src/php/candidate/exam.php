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
    // Get application and job details
    $stmt = $conn->prepare("
        SELECT ja.*, j.title, j.department, j.id as job_id
        FROM job_applications ja
        JOIN job_postings j ON ja.job_id = j.id
        WHERE ja.id = :application_id AND ja.applicant_id = :user_id
    ");
    $stmt->execute([
        'application_id' => $application_id,
        'user_id' => $_SESSION['user_id']
    ]);
    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        header('Location: my_applications.php');
        exit();
    }

    // Check if test is already taken
    if ($application['aptitude_test_score'] !== null) {
        header('Location: my_applications.php');
        exit();
    }

    // Get questions based on department
    $question_type = ($application['department'] == 'IT') ? 'technical' : 'non_technical';
    $stmt = $conn->prepare("
        SELECT * FROM aptitude_questions 
        WHERE question_type = :question_type 
        ORDER BY RAND() 
        LIMIT 20
    ");
    $stmt->execute(['question_type' => $question_type]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($questions)) {
        header('Location: my_applications.php');
        exit();
    }

} catch(PDOException $e) {
    error_log("Error: " . $e->getMessage());
    header('Location: my_applications.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $score = 0;
        $total_questions = count($questions);
        
        // Debug log
        error_log("Starting score calculation. Total questions: " . $total_questions);
        
        // Calculate score
        foreach ($questions as $question) {
            $answer_key = 'answer_' . $question['id'];
            $user_answer = isset($_POST[$answer_key]) ? trim($_POST[$answer_key]) : null;
            $correct_answer = trim($question['correct_answer']);
            
            // Debug log
            error_log("Question ID: " . $question['id']);
            error_log("User answer: " . $user_answer);
            error_log("Correct answer: " . $correct_answer);
            
            if ($user_answer !== null && strcasecmp($user_answer, $correct_answer) === 0) {
                $score++;
                error_log("Correct answer for question " . $question['id']);
            } else {
                error_log("Incorrect answer for question " . $question['id']);
            }
        }
        
        $percentage_score = ($score / $total_questions) * 100;
        error_log("Final score: " . $score . "/" . $total_questions . " (" . $percentage_score . "%)");
        
        $passed = $percentage_score >= 70;
        
        // Update application with test score
        $stmt = $conn->prepare("
            UPDATE job_applications 
            SET aptitude_test_score = :score,
                status = CASE 
                    WHEN :score >= 70 THEN 'interview'
                    ELSE 'rejected'
                END
            WHERE id = :application_id
        ");
        $stmt->execute([
            'score' => $percentage_score,
            'application_id' => $application_id
        ]);

        // Get user email
        $stmt = $conn->prepare("SELECT email FROM users WHERE id = :user_id");
        $stmt->execute(['user_id' => $_SESSION['user_id']]);
        $user_email = $stmt->fetchColumn();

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
                            <p>We are pleased to inform you that you have successfully passed the aptitude test for the position of {$application['title']} with a score of " . number_format($percentage_score, 1) . "%. This is an excellent achievement!</p>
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
                            <p>Thank you for taking the aptitude test for the position of {$application['title']}. Your score was " . number_format($percentage_score, 1) . "%.</p>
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
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: HR Management System <noreply@hrsystem.com>" . "\r\n";
        
        mail($user_email, $subject, $message, $headers);

        // Redirect to results page
        header("Location: test_results.php?application_id=" . $application_id);
        exit();

    } catch(PDOException $e) {
        error_log("Error: " . $e->getMessage());
        $_SESSION['error'] = "An error occurred while submitting your test. Please try again.";
        header('Location: my_applications.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aptitude Test - HR Management System</title>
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

        .exam-header {
            background: #1a1a1a;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            border-bottom: 1px solid #333;
        }

        .timer {
            background: rgba(255, 204, 77, 0.1);
            color: #ffcc4d;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            border: 1px solid rgba(255, 204, 77, 0.2);
        }

        .exit-btn {
            background: #ff4757;
            color: #fff;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        .exit-btn:hover {
            background: #ff6b81;
        }

        .exam-content {
            max-width: 800px;
            margin: 80px auto 2rem;
            padding: 2rem;
        }

        .question-container {
            background: #1a1a1a;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid #333;
        }

        .question-text {
            font-size: 1.2rem;
            margin-bottom: 1.5rem;
            color: #fff;
        }

        .options-list {
            list-style: none;
            padding: 0;
        }

        .option-item {
            margin-bottom: 1rem;
        }

        .option-label {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.03);
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid #333;
        }

        .option-label:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: #ffcc4d;
        }

        .option-input {
            margin-right: 1rem;
            width: 18px;
            height: 18px;
        }

        .navigation-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
        }

        .nav-btn {
            background: #ffcc4d;
            color: #333;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .nav-btn:hover {
            background: #ffc230;
            transform: translateY(-2px);
        }

        .nav-btn:disabled {
            background: #666;
            cursor: not-allowed;
            transform: none;
        }

        .submit-btn {
            background: #4CAF50;
            color: #fff;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .submit-btn:hover {
            background: #45a049;
            transform: translateY(-2px);
        }

        /* Exit confirmation overlay */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            z-index: 2000;
        }

        .confirmation-box {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #1a1a1a;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #333;
        }

        .confirmation-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1.5rem;
        }

        .confirm-btn {
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
        }

        .confirm-yes {
            background: #ff4757;
            color: #fff;
        }

        .confirm-no {
            background: #ffcc4d;
            color: #333;
        }

        .confirm-btn:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="exam-header">
        <div class="timer" id="timer">20:00</div>
        <button class="exit-btn" id="exitBtn">
            <i class="fas fa-times"></i> Exit Test
        </button>
    </div>

    <div class="exam-content">
        <form method="POST" action="" id="examForm">
            <?php foreach ($questions as $index => $question): ?>
                <div class="question-container" id="question_<?php echo $index; ?>" style="display: <?php echo $index === 0 ? 'block' : 'none'; ?>">
                    <div class="question-text">
                        <?php echo ($index + 1) . '. ' . htmlspecialchars($question['question']); ?>
                    </div>
                    <ul class="options-list">
                        <?php 
                        $options = json_decode($question['options'], true);
                        foreach ($options as $key => $option): 
                        ?>
                            <li class="option-item">
                                <label class="option-label">
                                    <input type="radio" 
                                           name="answer_<?php echo $question['id']; ?>" 
                                           value="<?php echo $key; ?>"
                                           class="option-input"
                                           required>
                                    <?php echo htmlspecialchars($option); ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>

            <div class="navigation-buttons">
                <button type="button" class="nav-btn" id="prevBtn" disabled>
                    <i class="fas fa-arrow-left"></i> Previous
                </button>
                <button type="button" class="nav-btn" id="nextBtn">
                    Next <i class="fas fa-arrow-right"></i>
                </button>
                <button type="submit" class="submit-btn" id="submitBtn" style="display: none;">
                    Submit Test
                </button>
            </div>
        </form>
    </div>

    <!-- Exit confirmation overlay -->
    <div class="overlay" id="exitOverlay">
        <div class="confirmation-box">
            <h2>Exit Test</h2>
            <p>Are you sure you want to exit the test? Your progress will be lost.</p>
            <div class="confirmation-buttons">
                <button class="confirm-btn confirm-yes" id="confirmExit">Yes, Exit</button>
                <button class="confirm-btn confirm-no" id="cancelExit">No, Continue</button>
            </div>
        </div>
    </div>

    <script>
        // Timer functionality
        let timeLeft = 20 * 60; // 20 minutes in seconds
        const timerElement = document.getElementById('timer');
        const examForm = document.getElementById('examForm');

        function updateTimer() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                examForm.submit();
            } else {
                timeLeft--;
                setTimeout(updateTimer, 1000);
            }
        }

        updateTimer();

        // Question navigation
        const questions = document.querySelectorAll('.question-container');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const submitBtn = document.getElementById('submitBtn');
        let currentQuestion = 0;

        function updateNavigation() {
            prevBtn.disabled = currentQuestion === 0;
            nextBtn.style.display = currentQuestion === questions.length - 1 ? 'none' : 'block';
            submitBtn.style.display = currentQuestion === questions.length - 1 ? 'block' : 'none';
        }

        prevBtn.addEventListener('click', () => {
            if (currentQuestion > 0) {
                questions[currentQuestion].style.display = 'none';
                currentQuestion--;
                questions[currentQuestion].style.display = 'block';
                updateNavigation();
            }
        });

        nextBtn.addEventListener('click', () => {
            if (currentQuestion < questions.length - 1) {
                questions[currentQuestion].style.display = 'none';
                currentQuestion++;
                questions[currentQuestion].style.display = 'block';
                updateNavigation();
            }
        });

        // Exit confirmation
        const exitBtn = document.getElementById('exitBtn');
        const exitOverlay = document.getElementById('exitOverlay');
        const confirmExit = document.getElementById('confirmExit');
        const cancelExit = document.getElementById('cancelExit');

        exitBtn.addEventListener('click', () => {
            exitOverlay.style.display = 'block';
        });

        confirmExit.addEventListener('click', () => {
            window.location.href = 'my_applications.php';
        });

        cancelExit.addEventListener('click', () => {
            exitOverlay.style.display = 'none';
        });

        // Prevent form submission if not all questions are answered
        examForm.addEventListener('submit', function(e) {
            const radioButtons = document.querySelectorAll('input[type="radio"]');
            const answeredQuestions = new Set();
            
            radioButtons.forEach(radio => {
                if (radio.checked) {
                    answeredQuestions.add(radio.name);
                }
            });

            if (answeredQuestions.size !== <?php echo count($questions); ?>) {
                e.preventDefault();
                alert('Please answer all questions before submitting.');
            }
        });
    </script>
</body>
</html> 