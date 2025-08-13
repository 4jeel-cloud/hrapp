<?php
// Set the included flag
define('INCLUDED', true);

session_start();
require_once __DIR__ . '/../includes/dbcon.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug session data
    error_log("Session data: " . print_r($_SESSION, true));
    
    if (!isset($_SESSION['user_id'])) {
        $error_message = "Please log in to submit feedback.";
    } else {
        $user_id = $_SESSION['user_id'];
        $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
        $comment = filter_input(INPUT_POST, 'comment', FILTER_SANITIZE_STRING);
        
        if (!$rating || $rating < 1 || $rating > 5) {
            $error_message = "Please select a valid rating.";
        } else {
            try {
                // Debug user ID
                error_log("Attempting to submit feedback for user_id: " . $user_id);
                
                // Insert the feedback directly (skip user check since we know the ID from session)
                $sql = "INSERT INTO feedback (user_id, rating, message) VALUES (?, ?, ?)";
                $stmt = $connection->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $connection->error);
                }
                
                $stmt->bind_param("iis", $user_id, $rating, $comment);
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }
                
                $success_message = "Thank you for your feedback!";
                
            } catch (Exception $e) {
                error_log("Feedback submission error for user $user_id: " . $e->getMessage());
                $error_message = "An error occurred while submitting your feedback. Please try again. Error: " . $e->getMessage();
            }
        }
    }
}

// Debug current session state
error_log("Current session state: " . print_r($_SESSION, true));

// For debugging purposes - remove in production
if (isset($error_message)) {
    error_log("Feedback Error: " . $error_message);
}

// Page title
$page_title = "Feedback";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GRAINEE - <?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../../css/candidate-style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .feedback-container {
            max-width: 800px;
            margin: 3rem auto;
            padding: 2.5rem;
            background: var(--card-bg, rgba(255, 255, 255, 0.08));
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-sizing: border-box;
        }

        .feedback-container h1 {
            color: var(--primary);
            font-size: 2.5rem;
            margin-bottom: 1rem;
            text-align: center;
        }

        .feedback-container p {
            color: var(--text-secondary, #a0a0a0);
            text-align: center;
            font-size: 1.1rem;
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: center;
            gap: 1rem;
            margin: 2.5rem 0;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            cursor: pointer;
            font-size: 2.5rem;
            color: rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: var(--primary);
            transform: scale(1.1);
        }

        .feedback-form {
            display: flex;
            flex-direction: column;
            gap: 2rem;
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
        }

        .feedback-form textarea {
            width: 100%;
            min-height: 180px;
            padding: 1.2rem;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: var(--text);
            font-size: 1rem;
            line-height: 1.6;
            resize: vertical;
            transition: all 0.3s ease;
            box-sizing: border-box;
            margin-bottom: 20px;
        }

        .feedback-form textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.1);
        }

        .feedback-form textarea::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }

        .submit-btn {
            background: var(--primary);
            color: var(--background);
            border: none;
            padding: 12px 0;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            width: 150px;
            height: 45px;
            display: block;
            margin: 0 auto;
            text-align: center;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(var(--primary-rgb), 0.3);
            background: var(--primary-dark, var(--primary));
        }

        .submit-btn:active {
            transform: translateY(0);
            box-shadow: 0 4px 10px rgba(var(--primary-rgb), 0.2);
        }

        .message {
            text-align: center;
            padding: 1.2rem;
            margin: 1.5rem 0;
            border-radius: 12px;
            font-weight: 500;
            animation: fadeIn 0.5s ease;
        }

        .success {
            background: rgba(46, 213, 115, 0.15);
            color: #2ed573;
            border: 1px solid rgba(46, 213, 115, 0.3);
        }

        .error {
            background: rgba(255, 71, 87, 0.15);
            color: #ff4757;
            border: 1px solid rgba(255, 71, 87, 0.3);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .rating-text {
            text-align: center;
            margin-top: -1rem;
            margin-bottom: 1rem;
            color: var(--text-secondary);
            font-size: 1.1rem;
            min-height: 1.5rem;
        }
    </style>
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar_styles.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="feedback-container">
            <h1>Share Your Feedback</h1>
            <p>Your feedback helps us improve our services and provide a better experience for everyone.</p>
            
            <?php if (isset($success_message)): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            
            <form class="feedback-form" method="POST" action="">
                <div class="star-rating">
                    <input type="radio" id="star5" name="rating" value="5" required>
                    <label for="star5" title="Excellent"><i class="fas fa-star"></i></label>
                    <input type="radio" id="star4" name="rating" value="4">
                    <label for="star4" title="Very Good"><i class="fas fa-star"></i></label>
                    <input type="radio" id="star3" name="rating" value="3">
                    <label for="star3" title="Good"><i class="fas fa-star"></i></label>
                    <input type="radio" id="star2" name="rating" value="2">
                    <label for="star2" title="Fair"><i class="fas fa-star"></i></label>
                    <input type="radio" id="star1" name="rating" value="1">
                    <label for="star1" title="Poor"><i class="fas fa-star"></i></label>
                </div>
                <div class="rating-text" id="ratingText"></div>
                
                <textarea 
                    name="comment" 
                    placeholder="Tell us about your experience... What did you like? What could be improved?"
                    maxlength="1000"
                    required
                ></textarea>
                
                <button type="submit" class="submit-btn">Submit</button>
            </form>
        </div>
    </div>

    <script>
        // Add interactive rating text
        const ratingInputs = document.querySelectorAll('input[name="rating"]');
        const ratingText = document.getElementById('ratingText');
        const ratingDescriptions = {
            5: 'Excellent! We\'re thrilled you had a great experience!',
            4: 'Very Good! Thanks for the positive feedback!',
            3: 'Good! Thank you for your feedback!',
            2: 'Fair. We\'ll work on improving!',
            1: 'We\'re sorry you had a poor experience.'
        };

        ratingInputs.forEach(input => {
            input.addEventListener('change', (e) => {
                ratingText.textContent = ratingDescriptions[e.target.value];
                ratingText.style.opacity = '1';
            });
        });

        // Form validation
        document.querySelector('.feedback-form').addEventListener('submit', function(e) {
            const rating = document.querySelector('input[name="rating"]:checked');
            const comment = document.querySelector('textarea[name="comment"]');
            
            if (!rating) {
                e.preventDefault();
                alert('Please select a rating');
                return false;
            }
            
            if (!comment.value.trim()) {
                e.preventDefault();
                alert('Please provide your feedback');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html> 