<?php
define('INCLUDED', true);
require_once('src/php/includes/dbcon.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // First verify that the user exists in the database
    $check_user = "SELECT id FROM users WHERE id = ?";
    $check_stmt = $connection->prepare($check_user);
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows === 0) {
        $_SESSION['error'] = "User account not found. Please log in again.";
        header("Location: login.php");
        exit();
    }
    
    $comment = mysqli_real_escape_string($connection, $_POST['feedback']);
    $rating = mysqli_real_escape_string($connection, $_POST['rating']);
    
    $query = "INSERT INTO feedback (user_id, rating, comment, created_at) VALUES (?, ?, ?, NOW())";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("iis", $user_id, $rating, $comment);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Thank you for your feedback!";
        header("Location: feedback.php");
        exit();
    } else {
        $_SESSION['error'] = "Error submitting feedback. Please try again.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback - HR App</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'src/php/includes/navbar.php'; ?>
    
    <div class="container mt-5">
        <h2>Provide Feedback</h2>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="feedback.php">
            <div class="form-group">
                <label for="rating">Rating (1-5 stars):</label>
                <select name="rating" id="rating" class="form-control" required>
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Very Good</option>
                    <option value="3">3 - Good</option>
                    <option value="2">2 - Fair</option>
                    <option value="1">1 - Poor</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="feedback">Your Feedback:</label>
                <textarea name="feedback" id="feedback" class="form-control" rows="5" required></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">Submit Feedback</button>
        </form>
    </div>
    
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html> 