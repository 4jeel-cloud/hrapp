<?php
// Auth check file
// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// No need to redeclare checkAdminPrivileges() as it's already defined in config.php
?> 