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
        LIMIT 10
    ");
    $stmt->execute(['question_type' => $question_type]);
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Always show the "not available" message
    $no_questions = true;
    $error_message = "The aptitude test is currently under development. Please check back later.";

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
        
        // Ensure we have questions before calculating score
        if ($total_questions > 0) {
            foreach ($questions as $question) {
                $answer_key = 'answer_' . $question['id'];
                if (isset($_POST[$answer_key]) && $_POST[$answer_key] == $question['correct_answer']) {
                    $score++;
                }
            }
            
            $percentage_score = ($score / $total_questions) * 100;
            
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
        }

        // Redirect to applications page
        header('Location: my_applications.php');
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
    <link rel="stylesheet" href="../../css/candidate-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css?family=Manrope:400,700|Montserrat:600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Grid background */
        .grid {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.1;
        }

        .grid-svg {
            width: 100%;
            height: 100%;
        }

        .blur {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            backdrop-filter: blur(100px);
            -webkit-backdrop-filter: blur(100px);
        }

        /* Decorative elements */
        .top-right {
            position: fixed;
            top: 0;
            right: 0;
            z-index: -1;
            opacity: 0.1;
        }

        .bottom-left {
            position: fixed;
            bottom: 0;
            left: 0;
            z-index: -1;
            opacity: 0.1;
        }

        body {
            background-color: #000000;
            font-family: 'Roboto', sans-serif;
            color: #fff;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        .main-content {
            padding-top: 70px;
            min-height: calc(100vh - 70px);
        }

        .test-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 4px 6px rgba(0,0,0,0.2);
        }

        .test-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .test-header h1 {
            color: #fff;
            font-size: 2rem;
            margin-bottom: 1rem;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
        }

        .test-info {
            display: flex;
            justify-content: space-around;
            background: rgba(255, 255, 255, 0.03);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .info-item {
            text-align: center;
        }

        .info-label {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            font-family: 'Manrope', sans-serif;
        }

        .info-value {
            color: #fff;
            font-weight: 500;
            font-family: 'Manrope', sans-serif;
        }

        .question-card {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .question-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }

        .question-text {
            color: #fff;
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
            font-weight: 500;
            font-family: 'Manrope', sans-serif;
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
            background: rgba(255, 255, 255, 0.02);
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .option-label:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .option-input {
            margin-right: 1rem;
            width: 18px;
            height: 18px;
        }

        .submit-btn {
            background: #ffcc4d;
            color: #333;
            border: none;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-size: 1.1rem;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s;
            margin-top: 2rem;
            font-weight: 600;
            font-family: 'Montserrat', sans-serif;
        }

        .submit-btn:hover {
            background: #ffc230;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255, 204, 77, 0.3);
        }

        .timer {
            position: fixed;
            top: 1rem;
            right: 1rem;
            background: rgba(255, 255, 255, 0.03);
            color: #ffcc4d;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.05);
            font-family: 'Manrope', sans-serif;
        }

        @media (max-width: 768px) {
            .test-container {
                margin: 1rem;
                padding: 1rem;
            }

            .test-info {
                flex-direction: column;
                gap: 1rem;
            }

            .timer {
                position: static;
                margin: 1rem auto;
                display: inline-block;
            }
        }

        .test-rules {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            padding: 2rem;
            margin-top: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .test-rules h2 {
            color: #ffcc4d;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            font-family: 'Montserrat', sans-serif;
        }

        .rules-list {
            list-style: none;
            padding: 0;
            margin-bottom: 2rem;
        }

        .rules-list li {
            color: #fff;
            margin-bottom: 1rem;
            padding-left: 2rem;
            position: relative;
            font-family: 'Manrope', sans-serif;
        }

        .rules-list li i {
            position: absolute;
            left: 0;
            top: 0.2rem;
            color: #ffcc4d;
        }

        .test-notice {
            background: rgba(255, 204, 77, 0.1);
            border: 1px solid rgba(255, 204, 77, 0.2);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .test-notice i {
            color: #ffcc4d;
            font-size: 1.2rem;
        }

        .test-notice p {
            color: #fff;
            margin: 0;
            font-family: 'Manrope', sans-serif;
        }

        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: #ffcc4d;
            color: #333;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            font-family: 'Montserrat', sans-serif;
        }

        .action-btn:hover {
            background: #ffc230;
            transform: translateY(-2px);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .start-test {
            background: #4CAF50;
            color: #fff;
        }

        .start-test:hover {
            background: #45a049;
        }
    </style>
</head>
<body>
    <?php 
    // Include navbar styles
    define('INCLUDED', true);
    include_once('../includes/navbar_styles.php');
    ?>

    <?php include_once('../includes/navbar.php'); ?>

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
        <div class="test-container">
            <div class="test-header">
                <h1>Aptitude Test</h1>
                <div class="test-info">
                    <div class="info-item">
                        <div class="info-label">Job Title</div>
                        <div class="info-value"><?php echo htmlspecialchars($application['title']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Department</div>
                        <div class="info-value"><?php echo htmlspecialchars($application['department']); ?></div>
                    </div>
                </div>
            </div>
            <div class="test-rules">
                <h2>Test Rules and Guidelines</h2>
                <ul class="rules-list">
                    <li><i class="fas fa-clock"></i> You will have 20 minutes to complete the test</li>
                    <li><i class="fas fa-check-circle"></i> Each question has only one correct answer</li>
                    <li><i class="fas fa-lock"></i> The test must be completed in one session - you cannot save and return later</li>
                    <li><i class="fas fa-ban"></i> Switching tabs or windows during the test is not allowed</li>
                    <li><i class="fas fa-calculator"></i> A minimum score of 70% is required to proceed to the next stage</li>
                    <li><i class="fas fa-exclamation-triangle"></i> Any attempt to cheat will result in immediate disqualification</li>
                    <li><i class="fas fa-mobile-alt"></i> Use of mobile phones or other electronic devices is prohibited</li>
                    <li><i class="fas fa-book"></i> No external resources or materials are allowed during the test</li>
                </ul>
                <div class="test-notice">
                    <i class="fas fa-info-circle"></i>
                    <p>Please read all the rules carefully before starting the test. Your test will be automatically submitted when the time runs out.</p>
                </div>
                <div class="action-buttons">
                    <a href="my_applications.php" class="action-btn">
                        <i class="fas fa-arrow-left"></i> Back to Applications
                    </a>
                    <a href="exam.php?application_id=<?php echo $application_id; ?>" class="action-btn start-test">
                        <i class="fas fa-play"></i> Start Test
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Timer functionality
        let timeLeft = 30 * 60; // 30 minutes in seconds
        const timerElement = document.getElementById('timer');
        const testForm = document.getElementById('testForm');

        function updateTimer() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                testForm.submit();
            } else {
                timeLeft--;
                setTimeout(updateTimer, 1000);
            }
        }

        updateTimer();

        // Prevent form submission if not all questions are answered
        testForm.addEventListener('submit', function(e) {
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