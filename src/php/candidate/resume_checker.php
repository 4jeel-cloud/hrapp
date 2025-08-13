<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Debug information
echo "<!-- Session ID: " . session_id() . " -->\n";
echo "<!-- User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'not set') . " -->\n";
echo "<!-- User Type: " . (isset($_SESSION['user_type']) ? $_SESSION['user_type'] : 'not set') . " -->\n";

// Check if required files exist
$config_file = __DIR__ . '/../config.php';
$auth_file = __DIR__ . '/../includes/auth_check.php';

if (!file_exists($config_file)) {
    die("Error: config.php not found at " . $config_file);
}
if (!file_exists($auth_file)) {
    die("Error: auth_check.php not found at " . $auth_file);
}

// Include config first to start session
require_once $config_file;

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /hrapp/src/php/login.php");
    exit();
}

// Include auth check after session is started
require_once $auth_file;

// Fetch user type from database if not set in session
if (!isset($_SESSION['user_type'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            if (isset($user['role'])) {
                $_SESSION['user_type'] = $user['role'];
            } elseif (isset($user['type'])) {
                $_SESSION['user_type'] = $user['type'];
            } else {
                $_SESSION['user_type'] = 'candidate';
            }
        }
    } catch(PDOException $e) {
        // Log error but continue
        error_log("Error fetching user data: " . $e->getMessage());
    }
}

// Check if user is logged in and is not an admin
checkCandidatePrivileges();

// Initialize variables
$error = '';
$success = '';
$results = null;
$score = 0;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['resume'])) {
    try {
        // Validate file
        $file = $_FILES['resume'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Error uploading file. Please try again.');
        }

        // Check file type
        $allowed_types = ['application/pdf'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Only PDF files are allowed.');
        }

        // Check file size (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('File size should not exceed 5MB.');
        }

        // Get job keywords if provided
        $job_keywords = isset($_POST['job_keywords']) ? 
            array_filter(explode(',', $_POST['job_keywords'])) : null;

        // For testing, just read the file content
        $text = file_get_contents($file['tmp_name']);
        
        // Calculate ATS score
        $results = parse_resume($text, $job_keywords);
        $score = $results['score'];
        $success = 'Resume analyzed successfully!';

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Function to parse resume and calculate ATS score
function parse_resume($text, $job_keywords = null) {
    // Default keywords with weights, synonyms, and minimum occurrences
    $default_keywords = [
        "experience" => [
            "weight" => 25,
            "synonyms" => ["work", "job", "role", "employment", "position", "career"],
            "min_occurrences" => 2,
            "context_words" => ["years", "months", "responsibilities", "achievements", "led", "managed", "developed"]
        ],
        "education" => [
            "weight" => 20,
            "synonyms" => ["degree", "university", "college", "qualification", "academic", "bachelor", "master", "phd"],
            "min_occurrences" => 1,
            "context_words" => ["graduated", "major", "minor", "gpa", "honors", "thesis", "research"]
        ],
        "skills" => [
            "weight" => 20,
            "synonyms" => ["ability", "expertise", "proficiency", "knowledge", "competency", "proficient", "experienced"],
            "min_occurrences" => 3,
            "context_words" => ["advanced", "intermediate", "expert", "certified", "trained", "specialized"]
        ],
        "projects" => [
            "weight" => 15,
            "synonyms" => ["project", "initiative", "task", "assignment", "undertaking", "implementation"],
            "min_occurrences" => 1,
            "context_words" => ["delivered", "launched", "implemented", "developed", "created", "led", "managed"]
        ],
        "achievements" => [
            "weight" => 10,
            "synonyms" => ["achievement", "award", "recognition", "accomplishment", "success", "honor"],
            "min_occurrences" => 1,
            "context_words" => ["received", "awarded", "recognized", "achieved", "improved", "increased", "decreased"]
        ],
        "leadership" => [
            "weight" => 10,
            "synonyms" => ["lead", "manage", "supervise", "direct", "oversee", "coordinate"],
            "min_occurrences" => 1,
            "context_words" => ["team", "group", "department", "members", "staff", "employees", "direct reports"]
        ]
    ];

    // Combine with job-specific keywords
    $keywords = $default_keywords;
    if ($job_keywords) {
        foreach ($job_keywords as $keyword) {
            $keyword = trim($keyword);
            if (!empty($keyword) && !isset($keywords[$keyword])) {
                $keywords[$keyword] = [
                    "weight" => 15,
                    "synonyms" => [],
                    "min_occurrences" => 1,
                    "context_words" => []
                ];
            }
        }
    }

    // Calculate base score
    $score = 0;
    $found_keywords = [];
    $keyword_details = [];
    $max_possible_score = 0;

    foreach ($keywords as $keyword => $details) {
        $weight = $details["weight"];
        $max_possible_score += $weight;
        
        // Check for keyword and synonyms
        $all_terms = array_merge([$keyword], $details["synonyms"]);
        $pattern = '/\b(' . implode('|', $all_terms) . ')\b/i';
        $matches = [];
        preg_match_all($pattern, $text, $matches);
        $count = count($matches[0]);

        // Check for context words
        $context_score = 0;
        if (!empty($details["context_words"])) {
            $context_pattern = '/\b(' . implode('|', $details["context_words"]) . ')\b/i';
            $context_matches = [];
            preg_match_all($context_pattern, $text, $context_matches);
            $context_count = count($context_matches[0]);
            $context_score = min($context_count / (count($details["context_words"]) * 0.5), 1) * 0.5;
        }

        // Calculate keyword score based on minimum occurrences and context
        if ($count > 0) {
            $occurrence_ratio = min($count / $details["min_occurrences"], 1);
            $keyword_score = $weight * ($occurrence_ratio * 0.8 + $context_score * 0.2);
            $score += $keyword_score;
            $found_keywords[] = $keyword;
            $keyword_details[$keyword] = [
                "count" => $count,
                "score" => $keyword_score,
                "max_score" => $weight,
                "context_score" => $context_score * $weight,
                "occurrence_ratio" => $occurrence_ratio
            ];
        }
    }

    // Additional scoring factors with reduced penalties
    $length_penalty = 0;
    $word_count = str_word_count($text);
    if ($word_count < 200) {
        $length_penalty = 0.2;
    } elseif ($word_count < 400) {
        $length_penalty = 0.1;
    }

    // Check for formatting consistency
    $formatting_score = 0;
    if (preg_match('/\b(january|february|march|april|may|june|july|august|september|october|november|december)\s+\d{4}\b/i', $text)) {
        $formatting_score += 0.08;
    }
    if (preg_match('/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i', $text)) {
        $formatting_score += 0.07;
    }

    // Apply penalties and bonuses
    $score = $score * (1 - $length_penalty) * (1 + $formatting_score);

    // Normalize score to 100, with a higher base potential
    $normalized_score = ($score / $max_possible_score) * 95;
    $final_score = min(round($normalized_score + ($formatting_score * 5)), 100);

    return [
        "score" => $final_score,
        "found_keywords" => $found_keywords,
        "keyword_details" => $keyword_details,
        "stats" => [
            "word_count" => $word_count,
            "length_penalty" => $length_penalty,
            "formatting_score" => $formatting_score,
            "base_score" => $score,
            "max_possible" => $max_possible_score
        ]
    ];
}

// Define INCLUDED constant before including any files
define('INCLUDED', true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resume Checker - HR Management System</title>
    <link rel="stylesheet" href="/hrapp/src/css/candidate-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css?family=Manrope:400,700|Montserrat:600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <?php
    // Include navbar styles
    include_once(__DIR__ . '/../includes/navbar_styles.php');
    ?>
    
    <style>
        /* Grid background */
        .grid {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .grid-svg {
            width: 100%;
            height: 100%;
            opacity: 0.1;
        }

        .blur {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            backdrop-filter: blur(100px);
            z-index: -1;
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

        /* Main content */
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem;
            position: relative;
            z-index: 1;
            margin-top: 2rem; /* Reduced from 80px */
        }

        .resume-checker {
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin: 1rem auto;
            max-width: 800px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }

        .resume-checker h1 {
            color: var(--primary);
            font-size: 2.5rem;
            margin-bottom: 2rem;
            font-weight: 700;
            letter-spacing: -1px;
            text-align: center;
        }

        .upload-form {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            margin-bottom: 2rem;
            width: 100%;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            align-items: center;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            width: 100%;
        }

        .form-group label {
            color: var(--text);
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 0.25rem;
        }

        .form-group input[type="file"] {
            padding: 1.5rem;
            border: 2px dashed rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.05);
            color: var(--text);
            font-size: 1rem;
            transition: all 0.3s ease;
            width: 100%;
            box-sizing: border-box;
            cursor: pointer;
            text-align: center;
        }

        .form-group input[type="file"]:hover {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.08);
        }

        .form-group input[type="text"] {
            padding: 1rem 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            color: var(--text);
            font-size: 1rem;
            transition: all 0.3s ease;
            width: 100%;
            box-sizing: border-box;
        }

        .form-group input[type="text"]::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        .form-group input[type="text"]:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(var(--primaryRGB), 0.2);
        }

        .submit-btn {
            background: #2ed573;
            color: #fff;
            border: none;
            border-radius: 25px;
            padding: 0.8rem 2.5rem;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(46, 213, 115, 0.3);
            margin: 2rem auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-width: 160px;
            position: relative;
            font-family: 'Manrope', sans-serif;
            letter-spacing: 0.5px;
            backdrop-filter: blur(5px);
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 213, 115, 0.4);
            background: #33d679;
        }

        .submit-btn:active {
            transform: translateY(0);
            box-shadow: 0 4px 12px rgba(46, 213, 115, 0.2);
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                120deg,
                transparent,
                rgba(255, 255, 255, 0.2),
                transparent
            );
            transition: 0.5s;
        }

        .submit-btn:hover::before {
            left: 100%;
        }

        .results {
            margin-top: 3rem;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 2.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            width: 100%;
            box-sizing: border-box;
        }

        .score-display {
            text-align: center;
            font-size: 3.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 2.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            line-height: 1;
        }

        .keyword-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
            width: 100%;
        }

        .keyword-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 1.5rem;
            border-radius: 12px;
            color: var(--text);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            width: 100%;
            box-sizing: border-box;
        }

        .keyword-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.08);
        }

        .keyword-item strong {
            color: var(--primary);
            font-size: 1.2rem;
            display: block;
            margin-bottom: 0.5rem;
        }

        .keyword-item div {
            margin-top: 0.5rem;
            color: var(--textDim);
        }

        .error {
            color: #ff4444;
            margin-bottom: 1.5rem;
            padding: 1.2rem;
            background: rgba(255, 68, 68, 0.1);
            border-radius: 12px;
            border: 1px solid rgba(255, 68, 68, 0.2);
            font-weight: 500;
            text-align: center;
        }

        .success {
            color: #2ed573;
            margin-bottom: 1.5rem;
            padding: 1.2rem;
            background: rgba(46, 213, 115, 0.1);
            border-radius: 12px;
            border: 1px solid rgba(46, 213, 115, 0.2);
            font-weight: 500;
            text-align: center;
        }

        .button-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .back-btn {
            background: transparent;
            color: #fff;
            border: 2px solid #2ed573;
            border-radius: 25px;
            padding: 0.8rem 2.5rem;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            min-width: 160px;
            font-family: 'Manrope', sans-serif;
            letter-spacing: 0.5px;
            text-decoration: none;
        }

        .back-btn:hover {
            background: rgba(46, 213, 115, 0.1);
            transform: translateY(-2px);
        }

        .back-btn:active {
            transform: translateY(0);
        }

        @media screen and (max-width: 768px) {
            .main-content {
                margin-top: 1rem;
            }

            .resume-checker {
                margin: 0.5rem;
                padding: 1.5rem;
            }

            .button-group {
                flex-direction: column;
                align-items: center;
            }

            .back-btn, .submit-btn {
                width: 100%;
                max-width: 200px;
            }
        }

        .stats-summary {
            margin-top: 2rem;
            padding: 1.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .stats-summary h3 {
            color: var(--primary);
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }

        .stats-summary ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .stats-summary li {
            color: var(--text);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
    <?php 
    // Include navbar
    include_once(__DIR__ . '/../includes/navbar.php'); 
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
        <div class="resume-checker">
            <h1>Resume Checker</h1>
            
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($results): ?>
                <div class="results">
                    <div class="score-display">
                        ATS Score: <?php echo $score; ?>%
                    </div>

                    <h2>Analysis Details</h2>
                    <div class="keyword-list">
                        <?php foreach ($results['keyword_details'] as $keyword => $details): ?>
                            <div class="keyword-item">
                                <strong><?php echo htmlspecialchars($keyword); ?></strong>
                                <div>Occurrences: <?php echo $details['count']; ?></div>
                                <div>Score: <?php echo round($details['score'], 1); ?>/<?php echo $details['max_score']; ?></div>
                                <?php if (isset($details['context_score'])): ?>
                                    <div>Context Relevance: <?php echo round(($details['context_score'] / $details['max_score']) * 100); ?>%</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="stats-summary">
                        <h3>Resume Statistics</h3>
                        <ul>
                            <li>Word Count: <?php echo $results['stats']['word_count']; ?></li>
                            <?php if ($results['stats']['length_penalty'] > 0): ?>
                                <li>Length Penalty: -<?php echo $results['stats']['length_penalty'] * 100; ?>%</li>
                            <?php endif; ?>
                            <?php if ($results['stats']['formatting_score'] > 0): ?>
                                <li>Formatting Bonus: +<?php echo $results['stats']['formatting_score'] * 100; ?>%</li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <div class="button-group">
                        <a href="resume_checker.php" class="back-btn">Check Another Resume</a>
                    </div>
                </div>
            <?php else: ?>
                <form class="upload-form" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="resume">Upload Resume (PDF only)</label>
                        <input type="file" id="resume" name="resume" accept=".pdf" required>
                    </div>

                    <div class="form-group">
                        <label for="job_keywords">Job Keywords (comma-separated)</label>
                        <input type="text" id="job_keywords" name="job_keywords" 
                               placeholder="e.g. python, javascript, project management">
                    </div>

                    <button type="submit" class="submit-btn">Analyze Resume</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add any necessary JavaScript here
    </script>
</body>
</html> 