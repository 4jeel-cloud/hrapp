<?php
require_once '../config.php';

// Check if user is logged in and is an admin
checkAdminPrivileges();

// Get resume path from URL
$resume_path = isset($_GET['path']) ? $_GET['path'] : null;

if (!$resume_path) {
    header("HTTP/1.0 400 Bad Request");
    exit("No resume path provided");
}

// Validate the resume path to prevent directory traversal
$resume_path = basename($resume_path);
$full_path = "../../uploads/resumes/" . $resume_path;

// Check if file exists
if (!file_exists($full_path)) {
    header("HTTP/1.0 404 Not Found");
    exit("Resume not found");
}

// Get file info
$file_info = pathinfo($full_path);
$extension = strtolower($file_info['extension']);

// Only allow PDF files
if ($extension !== 'pdf') {
    header("HTTP/1.0 403 Forbidden");
    exit("Invalid file type");
}

// Set headers for download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $resume_path . '"');
header('Content-Length: ' . filesize($full_path));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Output file
readfile($full_path);
exit; 