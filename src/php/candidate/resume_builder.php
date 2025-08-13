<?php
// Set the included flag
define('INCLUDED', true);

session_start();
require_once __DIR__ . '/../includes/dbcon.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Check if user is logged in and is a candidate
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'candidate') {
    header("Location: ../../login.php");
    exit();
}

// Get user details
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ? AND user_type = 'candidate'";
$stmt = $connection->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: ../../login.php");
    exit();
}

$user = $result->fetch_assoc();

// Page title
$page_title = "Resume Builder";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GRAINEE - <?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../../css/candidate-style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body>
    <?php require_once __DIR__ . '/../includes/navbar_styles.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="dashboard-content">
            <h1><?php echo $page_title; ?></h1>
            
            <div class="card">
                <h2>Build Your Professional Resume</h2>
                <p>This feature is coming soon! Check back later for our professional resume builder tool.</p>
            </div>
        </div>
    </div>
</body>
</html> 